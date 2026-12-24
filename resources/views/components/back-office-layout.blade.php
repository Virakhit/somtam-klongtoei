@props(['title', 'bodyClass' => '', 'customer' => false])

<!DOCTYPE html>
<html lang="th">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="robots" content="noindex">
        <meta name="theme-color" content="{{ $customer ? '#ffffff' : '#f7f8f8' }}">
        <title>{{ $title }} | {{ $shopProfile->displayName() }}</title>
        <link rel="icon" href="{{ asset('images/somtam-jim-jum-mark.webp') }}" type="image/webp">
        <link rel="stylesheet" href="{{ asset('css/back-office.css') }}">
        {{ $head ?? '' }}
        @if ($customer)
            <link rel="stylesheet" href="{{ asset('css/customer-storefront.css') }}">
        @endif
    </head>
    <body class="{{ $bodyClass }}">
        {{ $slot }}
    </body>
</html>
