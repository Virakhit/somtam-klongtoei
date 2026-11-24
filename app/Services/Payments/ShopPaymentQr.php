<?php

namespace App\Services\Payments;

use App\Models\ShopPaymentSetting;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use League\Flysystem\FilesystemException;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

final class ShopPaymentQr
{
    private const DIRECTORY = 'shop-payment-qr';

    public const IMAGE_PATTERN = '[A-Za-z0-9]{40}\.(?:png|jpe?g|webp)';

    public function url(?ShopPaymentSetting $settings = null): ?string
    {
        $settings ??= ShopPaymentSetting::current();
        if ($settings->overrides_legacy_qr) {
            $path = $settings->qr_image_path;

            return $path && Storage::disk('local')->fileExists($path)
                ? route('shop-payment-qr.show', basename($path), absolute: false)
                : null;
        }

        $path = config('payments.qr_image_path');

        if (! is_string($path)
            || ! preg_match('~\A(?:[A-Za-z0-9_-]+/)*[A-Za-z0-9_-]+\.(?:png|jpe?g|webp)\z~i', $path)
            || ! is_file(public_path($path))) {
            return null;
        }

        return '/'.$path;
    }

    public function image(string $filename): StreamedResponse
    {
        $settings = ShopPaymentSetting::current();
        $path = self::DIRECTORY.'/'.$filename;
        $disk = Storage::disk('local');
        abort_unless($settings->overrides_legacy_qr && $settings->qr_image_path === $path && $disk->fileExists($path), 404);

        return $disk->response($path, headers: [
            'Cache-Control' => 'no-store, private',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function replace(UploadedFile $image): void
    {
        try {
            $path = $image->store(self::DIRECTORY, 'local');
        } catch (FilesystemException $exception) {
            report($exception);
            $path = false;
        }

        if (! $path) {
            throw ValidationException::withMessages(['qr_image' => 'เก็บรูปใหม่ไม่สำเร็จ การตั้งค่าเดิมยังมีผล กรุณาลองอีกครั้ง']);
        }

        try {
            $this->activate($path);
        } catch (Throwable $exception) {
            Storage::disk('local')->delete($path);
            throw $exception;
        }
    }

    public function remove(): void
    {
        $this->activate(null);
    }

    private function activate(?string $path): void
    {
        DB::transaction(function () use ($path) {
            $settings = ShopPaymentSetting::query()->lockForUpdate()->findOrFail(ShopPaymentSetting::PROFILE_ID);
            $previous = $settings->qr_image_path;

            $settings->overrides_legacy_qr = true;
            $settings->qr_image_path = $path;
            $settings->saveOrFail();

            if ($previous && $previous !== $path) {
                DB::afterCommit(static function () use ($previous) {
                    try {
                        Storage::disk('local')->delete($previous);
                    } catch (FilesystemException $exception) {
                        report($exception);
                    }
                });
            }
        });
    }
}
