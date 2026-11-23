<?php

namespace App\Http\Controllers\BackOffice;

use App\Enums\SystemErrorCategory;
use Carbon\CarbonImmutable;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

class SystemErrorAlertController
{
    public function __invoke(Request $request): Response
    {
        $headers = ['Cache-Control' => 'private, no-store', 'Vary' => 'Accept'];

        try {
            $alerts = DB::table('system_error_alerts')->orderByDesc('occurred_at')->orderBy('category')
                ->get(['category', 'occurred_at'])
                ->map(fn ($row) => [
                    'category' => SystemErrorCategory::from($row->category)->label(),
                    'occurred_at' => CarbonImmutable::parse($row->occurred_at, 'UTC')
                        ->tz('Asia/Bangkok')->format('d/m/Y H:i:s'),
                ]);
        } catch (QueryException) {
            $alerts = null;
        }

        $status = $alerts === null ? 503 : 200;

        return $request->expectsJson()
            ? response()->json(['alerts' => $alerts], $status, $headers)
            : response()->view('back-office.system-alerts.index', ['alerts' => $alerts], $status, $headers);
    }
}
