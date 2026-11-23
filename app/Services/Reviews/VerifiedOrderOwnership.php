<?php

namespace App\Services\Reviews;

/** The result of server-side verification of a customer's ownership of one order. */
final readonly class VerifiedOrderOwnership
{
    public function __construct(
        public int $orderId,
        public int $userId,
    ) {}
}
