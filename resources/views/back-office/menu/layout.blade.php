<x-back-office-workspace :title="$title">
    <x-slot:head>
        <link rel="stylesheet" href="{{ asset('css/back-office-menu.css') }}">
        @isset($ingredients)
            <link rel="stylesheet" href="{{ asset('css/back-office-inventory.css') }}">
            <script src="{{ asset('js/back-office-inventory-recipe.js') }}" defer></script>
        @endisset
        @yield('menu-head')
    </x-slot:head>

    <div class="menu-page">
        @if (session('menu_status'))
            <p class="menu-notice menu-notice--success" role="status">{{ session('menu_status') }}</p>
        @endif

        @if ($errors->any() && ! ($showCreateModal ?? false) && empty($editMenuItem))
            @include('back-office.menu.errors', [
                'focusErrors' => true,
                'errorFormId' => request()->routeIs('back-office.menu.create', 'back-office.menu.edit') ? 'menu' : null,
            ])
        @endif

        @yield('menu-content')
    </div>
</x-back-office-workspace>
