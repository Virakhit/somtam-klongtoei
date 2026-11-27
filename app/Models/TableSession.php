<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Hidden(['qr_token', 'qr_token_hash', 'pickup_request_id'])]
class TableSession extends Model
{
    protected function casts(): array
    {
        return [
            'qr_token' => 'encrypted',
            'opened_at' => 'immutable_datetime',
            'closed_at' => 'immutable_datetime',
        ];
    }

    public function table(): BelongsTo
    {
        return $this->belongsTo(Table::class);
    }

    public function payment(): HasOne
    {
        return $this->hasOne(Payment::class);
    }

    public function unpaidClosure(): HasOne
    {
        return $this->hasOne(TableSessionClosure::class);
    }

    public function hasPayment(): bool
    {
        return (bool) ($this->payment_exists ?? $this->payment()->exists());
    }

    public function acceptsOrders(): bool
    {
        return $this->closed_at === null && ! $this->hasPayment();
    }

    public function scopeOpen(Builder $query): Builder
    {
        return $query->whereNull('closed_at');
    }

    public function scopeForTables(Builder $query): Builder
    {
        return $query->whereNotNull('table_id');
    }

    public function scopeForPickup(Builder $query): Builder
    {
        return $query->whereNotNull('pickup_request_id');
    }

    public function isPickup(): bool
    {
        return $this->pickup_request_id !== null;
    }

    public function closedRoundDeadline(): ?CarbonImmutable
    {
        return $this->closed_at?->utc()->addHours(24);
    }

    public function isWithinClosedRoundWindow(): bool
    {
        return $this->closedRoundDeadline()?->isFuture() ?? false;
    }
}
