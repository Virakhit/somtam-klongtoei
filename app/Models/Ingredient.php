<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['name', 'base_unit', 'low_stock_at'])]
class Ingredient extends Model
{
    protected function casts(): array
    {
        return ['on_hand' => 'integer', 'low_stock_at' => 'integer', 'stock_version' => 'integer'];
    }
}
