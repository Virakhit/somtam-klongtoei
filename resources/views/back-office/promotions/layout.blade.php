<x-back-office-workspace :title="$title">
    <x-slot:head>
        <link rel="stylesheet" href="{{ asset('css/back-office-promotions.css') }}">
    </x-slot:head>

    <div class="promotion-main">
        <p class="workspace-visually-hidden" aria-live="polite" data-promotion-pending></p>
        @yield('promotion-content')
    </div>
    @include('back-office.promotions.interaction')
</x-back-office-workspace>
