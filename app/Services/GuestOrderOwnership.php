<?php

namespace App\Services;

use App\Models\TableSession;
use Illuminate\Support\Facades\Session;

final class GuestOrderOwnership
{
    private const SESSION_KEY = 'qr_order_owner_secret';

    public static function forget(): void
    {
        Session::forget(self::SESSION_KEY);
    }

    public static function hashFor(TableSession $round): string
    {
        $secret = Session::remember(self::SESSION_KEY, fn () => bin2hex(random_bytes(32)));

        return hash_hmac('sha256', (string) $round->getKey(), $secret);
    }

    public static function existingHashFor(TableSession $round): ?string
    {
        return Session::has(self::SESSION_KEY) ? self::hashFor($round) : null;
    }
}
