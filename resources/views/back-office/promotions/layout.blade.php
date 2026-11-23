<x-back-office-workspace :title="$title">
    <x-slot:head>
        <link rel="stylesheet" href="{{ asset('css/back-office-promotions.css') }}">
    </x-slot:head>

    <div class="promotion-main">
        @yield('promotion-content')
    </div>
</x-back-office-workspace>
