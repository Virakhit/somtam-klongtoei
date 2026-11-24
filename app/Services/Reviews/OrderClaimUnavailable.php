<?php

namespace App\Services\Reviews;

use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\HttpException;

final class OrderClaimUnavailable extends HttpException
{
    public function render(Request $request): ?Response
    {
        if ($request->expectsJson()) {
            return null;
        }

        return response()->view('customer.claim-unavailable', [
            'reason' => $this->getMessage(),
        ], $this->getStatusCode());
    }
}
