<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class MenuImageController extends Controller
{
    public function __invoke(string $filename): StreamedResponse
    {
        $disk = Storage::disk('local');
        $path = 'menu-images/'.$filename;
        abort_unless($disk->fileExists($path), 404);

        return $disk->response($path, headers: [
            'Cache-Control' => 'public, max-age=86400, immutable',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
