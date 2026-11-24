@php
    $shop = $role === \App\Enums\BackOfficeRole::Shop;
    $title = $shop ? 'ภาพรวมร้าน' : 'ภาพรวมระบบ';
@endphp

<x-back-office-workspace :title="$title" :dashboard-current="true">
    <x-slot:head>
        <link rel="stylesheet" href="{{ asset('css/dashboard-overview.css') }}">
        @can('view-system-alerts')
            <script src="{{ asset('js/system-error-alerts.js') }}" defer></script>
        @endcan
    </x-slot:head>

    <div class="overview {{ $shop ? 'overview--shop' : 'overview--admin' }}">
        @include($shop ? 'back-office.workspace-shop' : 'back-office.workspace-admin')
    </div>
</x-back-office-workspace>
