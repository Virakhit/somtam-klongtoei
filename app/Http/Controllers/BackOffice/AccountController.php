<?php

namespace App\Http\Controllers\BackOffice;

use App\Enums\BackOfficeRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\CreateEmployeeAccountRequest;
use App\Models\User;
use App\Policies\UserPolicy;
use App\Rules\UniqueEmail;
use App\Services\BackOffice\Accounts;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class AccountController extends Controller
{
    public function index(Request $request, UserPolicy $policy): View
    {
        $roles = $policy->backOfficeAccountRoles($request->user());
        $roleFilter = $request->query('account');
        $selectedRole = is_string($roleFilter) ? BackOfficeRole::tryFrom($roleFilter) : null;
        $selectedRole = in_array($selectedRole, $roles, true) ? $selectedRole : null;
        $status = $request->query('status');
        $status = in_array($status, ['active', 'suspended'], true) ? $status : null;
        $recentOnly = $request->query('created') === 'last-7-days';
        $search = $request->query('q');
        $search = is_string($search) ? Str::limit(trim($search), 150, '') : '';

        $accounts = User::query()->whereIn('back_office_role', array_column($roles, 'value'))
            ->when($selectedRole, fn ($query) => $query->where('back_office_role', $selectedRole->value))
            ->when($status === 'active', fn ($query) => $query->whereNull('back_office_suspended_at'))
            ->when($status === 'suspended', fn ($query) => $query->whereNotNull('back_office_suspended_at'))
            ->when($recentOnly, fn ($query) => $query->createdInLastSevenDays(CarbonImmutable::today('Asia/Bangkok')));

        if ($search !== '') {
            $term = '%'.strtr(Str::lower($search), ['!' => '!!', '%' => '!%', '_' => '!_']).'%';
            $accounts->where(fn ($query) => $query->whereRaw("LOWER(name) LIKE ? ESCAPE '!'", [$term])
                ->orWhereRaw("LOWER(email) LIKE ? ESCAPE '!'", [$term])
                ->orWhereRaw("LOWER(username) LIKE ? ESCAPE '!'", [$term]));
        }

        return view('back-office.accounts.index', [
            'accounts' => $accounts->latest()->orderByDesc('id')->paginate(20)
                ->appends(array_filter([
                    'q' => $search,
                    'account' => $selectedRole?->value,
                    'status' => $status,
                    'created' => $recentOnly ? 'last-7-days' : null,
                ], fn ($value) => $value !== null && $value !== '')),
            'roles' => $roles,
            'selectedRole' => $selectedRole,
            'status' => $status,
            'recentOnly' => $recentOnly,
            'search' => $search,
        ]);
    }

    public function create(): View
    {
        return view('back-office.accounts.create');
    }

    public function store(CreateEmployeeAccountRequest $request, Accounts $accounts): RedirectResponse
    {
        $account = $accounts->createEmployee($request->user(), $request->safe()->only(['username', 'password']));

        return redirect()->route('back-office.accounts.edit', $account)
            ->with('account_status', 'สร้างบัญชีแล้ว พนักงานเข้าสู่ระบบด้วยชื่อผู้ใช้และรหัสผ่านที่ตั้งไว้ได้ทันที');
    }

    public function edit(Request $request, User $account, UserPolicy $policy): View
    {
        return view('back-office.accounts.edit', [
            'account' => $account,
            'roles' => $policy->backOfficeAccountRoles($request->user()),
            'isOwnAccount' => $request->user()->is($account),
        ]);
    }

    public function update(Request $request, User $account, UserPolicy $policy, Accounts $accounts): RedirectResponse
    {
        $profile = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => $account->username === null
                ? ['required', 'string', 'email', 'max:255', new UniqueEmail((int) $account->getKey(), $account->email)]
                : ['missing'],
            'back_office_role' => ['sometimes', 'required', Rule::enum(BackOfficeRole::class)->only($policy->backOfficeAccountRoles($request->user()))],
        ], [
            'name.*' => 'กรอกชื่อบัญชีไม่เกิน 255 ตัวอักษร',
            'email.required' => 'กรอกอีเมลให้ถูกต้อง',
            'email.email' => 'กรอกอีเมลให้ถูกต้อง',
            'email.max' => 'กรอกอีเมลให้ถูกต้อง',
            'email.unique' => 'อีเมลนี้มีบัญชีอื่นใช้งานอยู่',
            'email.missing' => 'บัญชีนี้เข้าสู่ระบบด้วยชื่อผู้ใช้',
            'back_office_role.*' => 'เลือกสิทธิ์ที่คุณจัดการได้',
        ]);

        $accounts->update($request->user(), $account, $profile);

        return redirect()->route('back-office.accounts.edit', $account)->with('account_status', 'บันทึกข้อมูลบัญชีแล้ว');
    }

    public function suspend(Request $request, User $account, Accounts $accounts): RedirectResponse
    {
        $accounts->suspend($request->user(), $account);

        return redirect()->route('back-office.accounts.edit', $account)->with('account_status', 'ระงับบัญชีแล้ว');
    }

    public function activate(Request $request, User $account, Accounts $accounts): RedirectResponse
    {
        $accounts->activateEmployee($request->user(), $account);

        return redirect()->route('back-office.accounts.edit', $account)
            ->with('account_status', 'เปิดใช้งานบัญชีแล้ว พนักงานเข้าสู่ระบบใหม่ได้');
    }
}
