<?php

namespace App\Http\Controllers\Ordering;

use App\Http\Controllers\Controller;
use App\Services\TableSessionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Route;

class TableQrController extends Controller
{
    public function __invoke(string $token, TableSessionService $sessions): RedirectResponse|Response
    {
        $session = $sessions->resolveRoundForReview($token);
        $headers = ['Cache-Control' => 'no-store, private', 'Referrer-Policy' => 'no-referrer'];

        if ($session?->acceptsOrders() === false) {
            return to_route('ordering.orders.thanks', ['token' => $token], headers: $headers);
        }

        if ($session !== null && Route::has('ordering.orders.create')) {
            return to_route('ordering.orders.create', ['token' => $token], headers: $headers);
        }

        return response()->view('ordering.table-context', [
            'tableSession' => $session,
        ], $session === null ? 404 : 200, $headers);
    }
}
