<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\Table;
use App\Models\TableSession;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use LogicException;

class TableSessionService
{
    public function open(Table $table): TableSession
    {
        return DB::transaction(function () use ($table): TableSession {
            if (DB::getDriverName() === 'sqlite') {
                // SQLite serializes writers and does not support SELECT FOR UPDATE.
                DB::table('tables')->where('id', $table->getKey())->update(['id' => DB::raw('id')]);
            }

            $lockedTable = Table::query()->lockForUpdate()->findOrFail($table->getKey());
            $session = $lockedTable->activeSession()->lockForUpdate()->first();

            if ($session !== null) {
                return $session;
            }

            $token = bin2hex(random_bytes(32));
            $session = new TableSession;
            $session->qr_token = $token;
            $session->qr_token_hash = hash('sha256', $token);
            $session->opened_at = now();
            $lockedTable->sessions()->save($session);

            return $session;
        }, 5);
    }

    public function resolveToken(string $token): ?TableSession
    {
        return $this->findByToken($token, openOnly: true);
    }

    public function resolveRoundForReview(string $token): ?TableSession
    {
        return $this->findByToken($token, openOnly: false);
    }

    private function findByToken(string $token, bool $openOnly): ?TableSession
    {
        if (! preg_match('/\A[0-9a-f]{64}\z/', $token)) {
            return null;
        }

        return TableSession::query()->forTables()->when($openOnly, fn ($query) => $query->open())
            ->with('table')
            ->where('qr_token_hash', hash('sha256', $token))
            ->first();
    }

    public function closeAfterPayment(int $tableSessionId, CarbonInterface $confirmedAt): void
    {
        if (DB::transactionLevel() === 0) {
            throw new LogicException('A table session must be closed in the payment transaction.');
        }

        $session = TableSession::query()->lockForUpdate()->findOrFail($tableSessionId);
        abort_if($session->closed_at !== null, 409, 'รอบโต๊ะนี้ปิดแล้ว');

        $session->closed_at = $confirmedAt;
        $session->save();
    }

    /** The caller holds the checkout round lock until the transaction commits. */
    public function closePaidTableWhenFulfilled(TableSession $session, CarbonInterface $at): void
    {
        if ($session->isPickup() || ! $session->hasPayment()) {
            return;
        }

        $hasUnfinishedOrders = Order::query()->whereBelongsTo($session)
            ->whereNotIn('status', [OrderStatus::Served, OrderStatus::Cancelled])
            // Match the kitchen when every unit was removed before preparation.
            ->whereHas('items', fn ($items) => $items->needsPreparation())
            ->exists();

        if (! $hasUnfinishedOrders) {
            $this->closeAfterPayment($session->id, $at);
        }
    }
}
