<x-back-office-layout :title="$title" body-class="customer-account">
    <x-slot:head>
        @if (is_file(public_path('hot')) || is_file(public_path('build/manifest.json')))
            @vite('resources/css/app.css')
        @endif
        <link rel="stylesheet" href="{{ asset('css/customer-account.css') }}">
        <script src="{{ asset('js/customer-account.js') }}" defer></script>
        @yield('customer-head')
    </x-slot:head>

    <a href="#customer-main" class="customer-skip">ข้ามไปยังเนื้อหา</a>

    <header class="customer-masthead">
        <div class="customer-wrap customer-masthead__inner">
            <div class="customer-brand">
                <img src="{{ asset('images/somtam-jim-jum-mark.webp') }}" width="44" height="44" alt="">
                <span>{{ config('app.name') }}</span>
            </div>
        </div>
        @if (request()->routeIs('customer.profile', 'customer.orders.index'))
            <div class="customer-nav-bar">
                <nav class="customer-wrap customer-nav" aria-label="บัญชีลูกค้า">
                    <a href="{{ route('customer.profile') }}" @if (request()->routeIs('customer.profile')) aria-current="page" @endif>
                        <x-back-office-icon name="user" /> ข้อมูลบัญชี
                    </a>
                    <a href="{{ route('customer.orders.index') }}" @if (request()->routeIs('customer.orders.index')) aria-current="page" @endif>
                        <x-back-office-icon name="receipt" /> ออเดอร์ของฉัน
                    </a>
                </nav>
            </div>
        @endif
    </header>

    <main id="customer-main" class="customer-wrap customer-main {{ $layoutClass ?? '' }}" aria-labelledby="customer-title" tabindex="-1">
        @yield('content')
    </main>
</x-back-office-layout>
