<?php

namespace App\Services\Payments;

use App\Models\TableSession;
use Illuminate\Support\Facades\DB;

final class CheckoutRoundLock
{
    public static function acquire(int $roundId): TableSession
    {
        if (DB::getDriverName() === 'sqlite') {
            // Serialize round updates on SQLite, where row-level write locks are unavailable.
            DB::table('table_sessions')->where('id', $roundId)->update(['id' => DB::raw('id')]);
        }

        return TableSession::query()->lockForUpdate()->findOrFail($roundId);
    }
}
