<?php

namespace App\Http\Controllers;

use App\Services\Payments\ShopPaymentQr;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ShopPaymentQrController extends Controller
{
    public function __invoke(string $image, ShopPaymentQr $qr): StreamedResponse
    {
        return $qr->image($image);
    }
}
