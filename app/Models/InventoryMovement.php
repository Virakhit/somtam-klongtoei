<?php

namespace App\Models;

use App\Enums\InventoryMovementKind;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable([
    'ingredient_id', 'ingredient_name', 'base_unit', 'kind', 'before', 'delta', 'after',
    'user_id', 'recorded_by', 'reason', 'reference', 'request_id', 'request_hash', 'order_id', 'order_usage',
])]
class InventoryMovement extends Model
{
    public const UPDATED_AT = null;

    protected function casts(): array
    {
        return [
            'kind' => InventoryMovementKind::class,
            'before' => 'integer',
            'delta' => 'integer',
            'after' => 'integer',
            'order_usage' => 'array',
        ];
    }
}
