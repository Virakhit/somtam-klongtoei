<?php

namespace App\Models;

use App\Enums\StockShortageMode;
use Illuminate\Database\Eloquent\Model;

class ShopSetting extends Model
{
    public const PROFILE_ID = 1;

    public $incrementing = false;

    protected function casts(): array
    {
        return ['stock_shortage_mode' => StockShortageMode::class];
    }

    public static function stockShortageMode(): StockShortageMode
    {
        return static::query()->find(self::PROFILE_ID, ['stock_shortage_mode'])?->stock_shortage_mode
            ?? StockShortageMode::CheckManually;
    }

    public function displayName(): string
    {
        return $this->name ?? config('app.name');
    }

    public function phoneUri(): ?string
    {
        return $this->phone ? 'tel:'.preg_replace('/[^0-9+]/', '', $this->phone) : null;
    }
}
