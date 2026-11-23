<x-back-office-workspace :title="$title">
    <x-slot:head>
        <link rel="stylesheet" href="{{ asset('css/back-office-menu.css') }}">
        @yield('menu-head')
    </x-slot:head>

    <div class="menu-page">
        @if (session('menu_status'))
            <p class="menu-notice menu-notice--success" role="status">{{ session('menu_status') }}</p>
        @endif

        @if ($errors->any() && ! ($showCreateModal ?? false))
            @include('back-office.menu.errors')
        @endif

        @yield('menu-content')
    </div>
</x-back-office-workspace>
