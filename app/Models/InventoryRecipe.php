<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['menu_item_id', 'lines', 'user_id'])]
class InventoryRecipe extends Model
{
    public const UPDATED_AT = null;

    protected function casts(): array
    {
        return ['lines' => 'array'];
    }
}
