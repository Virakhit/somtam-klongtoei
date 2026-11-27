<?php

namespace App\Models;

use App\Enums\OrderSource;
use App\Enums\OrderStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['table_session_id', 'placed_by', 'source', 'status', 'total_satang', 'request_id', 'request_hash', 'guest_owner_hash'])]
#[Hidden(['request_id', 'request_hash', 'guest_owner_hash'])]
class Order extends Model
{
    protected function casts(): array
    {
        return [
            'source' => OrderSource::class,
            'status' => OrderStatus::class,
            'total_satang' => 'integer',
            'cancelled_at' => 'immutable_datetime',
        ];
    }

    public function tableSession(): BelongsTo
    {
        return $this->belongsTo(TableSession::class);
    }

    public function placedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'placed_by');
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function isPickup(): bool
    {
        return $this->source === OrderSource::Pickup;
    }

    public function chargedTotalSatang(): int
    {
        if ($this->relationLoaded('items')) {
            return (int) $this->items->sum(fn (OrderItem $item): int => $item->chargedTotalSatang());
        }

        return (int) $this->items()
            ->selectRaw('COALESCE(SUM(line_total_satang - unit_price_satang * cancelled_quantity), 0) AS charged_total')
            ->value('charged_total');
    }

    public function pickupNumber(): string
    {
        return 'GB-'.str_pad((string) $this->id, 5, '0', STR_PAD_LEFT);
    }

    #[Scope]
    protected function billable(Builder $query): void
    {
        $query->where('orders.status', '<>', OrderStatus::Cancelled->value);
    }
}
