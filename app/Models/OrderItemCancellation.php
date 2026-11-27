<?php

namespace App\Models;

use App\Enums\OrderItemCancellationReason;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['table_session_id', 'order_item_id', 'request_id', 'quantity', 'before_preparation', 'reason', 'cancelled_by', 'cancelled_by_name'])]
class OrderItemCancellation extends Model
{
    protected function casts(): array
    {
        return [
            'quantity' => 'integer',
            'before_preparation' => 'boolean',
            'reason' => OrderItemCancellationReason::class,
        ];
    }

    public function orderItem(): BelongsTo
    {
        return $this->belongsTo(OrderItem::class);
    }
}
