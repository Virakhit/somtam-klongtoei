<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ShopSetting extends Model
{
    public const PROFILE_ID = 1;

    public $incrementing = false;

    public function displayName(): string
    {
        return $this->name ?? config('app.name');
    }

    public function phoneUri(): ?string
    {
        return $this->phone ? 'tel:'.preg_replace('/[^0-9+]/', '', $this->phone) : null;
    }
}
