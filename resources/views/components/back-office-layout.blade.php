@props(['title', 'bodyClass' => ''])

<!DOCTYPE html>
<html lang="th">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="robots" content="noindex">
        <meta name="theme-color" content="#f7f8f8">
        <title>{{ $title }} | ส้มตำคลองเตย</title>
        <link rel="icon" href="{{ asset('images/somtam-qr-mark.svg') }}" type="image/svg+xml">
        <link rel="stylesheet" href="{{ asset('css/back-office.css') }}">
        {{ $head ?? '' }}
    </head>
    <body class="{{ $bodyClass }}">
        {{ $slot }}
    </body>
</html>
