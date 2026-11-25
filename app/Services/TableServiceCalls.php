<?php

namespace App\Services;

use App\Models\TableServiceCall;
use App\Models\User;
use App\Services\Payments\CheckoutRoundLock;
use Illuminate\Support\Facades\DB;

class TableServiceCalls
{
    /** @return array{state: string, after: ?int} */
    public function status(int $roundId): array
    {
        return $this->publicStatus($this->latest($roundId));
    }

    /** @return array{state: string, after: ?int}|null */
    public function request(int $roundId, ?int $after): ?array
    {
        return DB::transaction(function () use ($roundId, $after): ?array {
            $round = CheckoutRoundLock::acquire($roundId);
            if ($round->closed_at !== null || $round->table_id === null) {
                return null;
            }

            $previous = $this->latest($roundId);
            // A retry from before the previous acknowledgement must not start another call.
            if ($previous !== null && ($previous->acknowledged_at === null || $previous->id !== $after)) {
                return $this->publicStatus($previous);
            }

            $call = TableServiceCall::create(['table_session_id' => $roundId, 'requested_at' => now('UTC')]);

            return $this->publicStatus($call);
        }, 5);
    }

    public function acknowledge(TableServiceCall $call, User $actor): bool
    {
        return DB::transaction(function () use ($call, $actor): bool {
            $round = CheckoutRoundLock::acquire($call->table_session_id);
            if ($round->closed_at !== null || $round->table_id === null) {
                return false;
            }

            TableServiceCall::query()->whereKey($call->id)->whereNull('acknowledged_at')->update([
                'acknowledged_at' => now('UTC'),
                'acknowledged_by' => $actor->id,
            ]);

            return true;
        }, 5);
    }

    /** @return list<array{id: int, table: string, requested_at: string, acknowledge_url: string}> */
    public function pending(): array
    {
        return TableServiceCall::query()->whereNull('acknowledged_at')
            ->whereHas('tableSession', fn ($round) => $round->forTables()->open())
            ->with(['tableSession:id,table_id', 'tableSession.table:id,name'])
            ->oldest('id')->get()
            ->map(fn (TableServiceCall $call) => [
                'id' => $call->id,
                'table' => $call->tableSession->table->name,
                'requested_at' => $call->requested_at->utc()->toIso8601String(),
                'acknowledge_url' => route('back-office.front-alerts.acknowledge', $call, absolute: false),
            ])->all();
    }

    private function latest(int $roundId): ?TableServiceCall
    {
        return TableServiceCall::query()->where('table_session_id', $roundId)->latest('id')->first();
    }

    /** @return array{state: string, after: ?int} */
    private function publicStatus(?TableServiceCall $call): array
    {
        return match (true) {
            $call === null => ['state' => 'idle', 'after' => null],
            $call->acknowledged_at === null => ['state' => 'pending', 'after' => null],
            default => ['state' => 'acknowledged', 'after' => $call->id],
        };
    }
}
