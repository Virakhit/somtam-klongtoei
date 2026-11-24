<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ShopPaymentSetting extends Model
{
    public const PROFILE_ID = 1;

    public $incrementing = false;

    protected function casts(): array
    {
        return ['overrides_legacy_qr' => 'boolean'];
    }

    public static function current(): self
    {
        return static::query()->findOrFail(self::PROFILE_ID);
    }

    public function hasBankAccount(): bool
    {
        return filled($this->bank_name) && filled($this->account_holder) && filled($this->account_number);
    }
}
