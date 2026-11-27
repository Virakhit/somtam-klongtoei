<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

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
            'cancelled_quantity' => 'integer',
            'preparation_cancelled_quantity' => 'integer',
        ];
    }

    public function review(): HasOne
    {
        return $this->hasOne(Review::class);
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function menuItem(): BelongsTo
    {
        return $this->belongsTo(MenuItem::class)->withTrashed();
    }

    public function chargedQuantity(): int
    {
        return $this->quantity - $this->cancelled_quantity;
    }

    public function preparationQuantity(): int
    {
        return $this->quantity - $this->preparation_cancelled_quantity;
    }

    #[Scope]
    protected function needsPreparation(Builder $query): void
    {
        $query->whereColumn('quantity', '>', 'preparation_cancelled_quantity');
    }

    public function chargedTotalSatang(): int
    {
        return $this->line_total_satang - ($this->unit_price_satang * $this->cancelled_quantity);
    }
}
