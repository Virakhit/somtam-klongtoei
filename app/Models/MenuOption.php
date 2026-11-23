<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['type', 'name', 'price_delta_satang', 'position'])]
class MenuOption extends Model
{
    public const ADDON = 'addon';

    public const SPICE = 'spice';

    protected function casts(): array
    {
        return ['price_delta_satang' => 'integer', 'position' => 'integer'];
    }
}
