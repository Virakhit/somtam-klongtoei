<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['menu_item_id', 'menu_item_name', 'quantity', 'base_price_satang', 'options_snapshot', 'unit_price_satang', 'line_total_satang'])]
class OrderItem extends Model
{
    public $timestamps = false;

    protected function casts(): array
    {
        return [
            'quantity' => 'integer',
            'base_price_satang' => 'integer',
            'options_snapshot' => 'array',
            'unit_price_satang' => 'integer',
            'line_total_satang' => 'integer',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }
}
