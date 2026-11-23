<?php

namespace App\Services\Payments;

final class ShopPaymentQr
{
    public function url(): ?string
    {
        $path = config('payments.qr_image_path');

        if (! is_string($path)
            || ! preg_match('~\A(?:[A-Za-z0-9_-]+/)*[A-Za-z0-9_-]+\.(?:png|jpe?g|webp)\z~i', $path)
            || ! is_file(public_path($path))) {
            return null;
        }

        return '/'.$path;
    }
}
