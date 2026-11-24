<?php

namespace App\Services\BackOffice;

use App\Enums\BackOfficeRole;
use App\Models\User;
use App\Policies\UserPolicy;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class Accounts
{
    public function __construct(private readonly UserPolicy $policy) {}

    /** @param array{username: string, password: string} $credentials */
    public function createEmployee(User $actor, array $credentials): User
    {
        try {
            return DB::transaction(function () use ($actor, $credentials): User {
                $actor = User::query()->lockForUpdate()->find($actor->getKey());
                abort_if($actor === null, 403);
                Gate::forUser($actor)->authorize('createEmployeeAccount', User::class);

                $account = new User([
                    'name' => $credentials['username'],
                    'password' => Hash::make($credentials['password']),
                ]);
                $account->username = $credentials['username'];
                $account->back_office_role = BackOfficeRole::Employee;
                $account->must_change_password = false;
                $account->save();

                return $account;
            }, 3);
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['username' => 'ชื่อผู้ใช้นี้มีบัญชีอื่นใช้งานอยู่']);
        }
    }

    public function update(User $actor, User $account, array $profile): void
    {
        try {
            DB::transaction(function () use ($actor, $account, $profile): void {
                [$actor, $account] = $this->lockForManagement($actor, $account);
                $role = isset($profile['back_office_role'])
                    ? BackOfficeRole::from($profile['back_office_role'])
                    : $account->back_office_role;

                if ($role !== $account->back_office_role) {
                    abort_unless(in_array($role, $this->policy->backOfficeAccountRoles($actor), true), 403);
                    if ($account->username !== null) {
                        throw ValidationException::withMessages(['back_office_role' => 'บัญชีที่เข้าสู่ระบบด้วยชื่อผู้ใช้ใช้สิทธิ์พนักงาน']);
                    }
                    $this->protectAccess($actor, $account, 'back_office_role', 'ไม่สามารถเปลี่ยนสิทธิ์ของบัญชีที่กำลังใช้งาน');
                    $account->back_office_role = $role;
                }

                $account->name = $profile['name'];
                if ($account->username === null) {
                    $account->email = $profile['email'];
                }

                if ($account->isDirty('email')) {
                    $account->email_verified_at = null;
                }

                $account->save();
            }, 3);
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['email' => 'อีเมลนี้มีบัญชีอื่นใช้งานอยู่']);
        }
    }

    public function suspend(User $actor, User $account): void
    {
        DB::transaction(function () use ($actor, $account): void {
            [$actor, $account] = $this->lockForManagement($actor, $account);
            $this->protectAccess($actor, $account, 'suspend', 'ไม่สามารถระงับบัญชีที่กำลังใช้งาน');

            if (! $account->isBackOfficeSuspended()) {
                $account->back_office_suspended_at = now();
                $account->back_office_session_version = Str::random(40);
                $account->setRememberToken(Str::random(60));
                $account->save();
            }

            if (config('session.driver') === 'database') {
                DB::connection(config('session.connection'))->table(config('session.table'))
                    ->where('user_id', $account->getKey())
                    ->delete();
            }
        }, 3);
    }

    public function activateEmployee(User $actor, User $account): void
    {
        DB::transaction(function () use ($actor, $account): void {
            [$actor, $account] = $this->lockForManagement($actor, $account);
            Gate::forUser($actor)->authorize('activateEmployeeAccount', $account);

            if ($account->isBackOfficeSuspended()) {
                $account->back_office_suspended_at = null;
                $account->back_office_session_version ??= Str::random(40);
                $account->setRememberToken(Str::random(60));
                $account->save();
            }
        }, 3);
    }

    /** @return array{User, User} */
    private function lockForManagement(User $actor, User $account): array
    {
        $users = User::query()->whereKey([$actor->getKey(), $account->getKey()])
            ->orderBy('id')->lockForUpdate()->get()->keyBy('id');

        $actor = $users->get($actor->getKey());
        $account = $users->get($account->getKey());
        abort_if($actor === null, 403);
        abort_if($account === null, 404);
        Gate::forUser($actor)->authorize('manageBackOfficeAccount', $account);

        return [$actor, $account];
    }

    private function protectAccess(User $actor, User $account, string $field, string $selfMessage): void
    {
        // Only a locked, active administrator can manage another administrator.
        if (! $actor->is($account)) {
            return;
        }

        if ($account->back_office_role === BackOfficeRole::Admin && ! User::query()
            ->where('back_office_role', BackOfficeRole::Admin->value)
            ->whereNull('back_office_suspended_at')
            ->whereKeyNot($account->getKey())
            ->exists()) {
            throw ValidationException::withMessages([$field => 'ระบบต้องมีผู้ดูแลที่ใช้งานได้อย่างน้อยหนึ่งบัญชี']);
        }

        throw ValidationException::withMessages([$field => $selfMessage]);
    }
}
