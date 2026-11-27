<?php

namespace App\Rules;

use App\Models\User;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class UniqueEmail implements ValidationRule
{
    public function __construct(
        private readonly ?int $ignoreUserId = null,
        private readonly ?string $currentEmail = null,
    ) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || trim($value) === '') {
            return;
        }

        // Legacy accounts may already share a spelling. Editing other fields must
        // not make their unchanged email collide with the duplicate.
        if ($this->ignoreUserId !== null
            && User::normalizeEmail($value) === User::normalizeEmail($this->currentEmail)) {
            return;
        }

        if (User::emailInUse($value, $this->ignoreUserId)) {
            $fail('อีเมลนี้มีบัญชีอื่นใช้งานอยู่');
        }
    }
}
