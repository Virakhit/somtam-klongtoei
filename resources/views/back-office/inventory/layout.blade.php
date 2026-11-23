<x-back-office-workspace :title="$title">
    <x-slot:head>
        <link rel="stylesheet" href="{{ asset('css/back-office-inventory.css') }}">
        @yield('inventory-head')
    </x-slot:head>

    <div class="inventory">
        <header class="inventory-heading">
            <h1>สต๊อกวัตถุดิบและสูตรอาหาร</h1>
            @yield('inventory-actions')
        </header>

        <nav class="inventory-tabs" aria-label="ส่วนงานสต๊อก">
            <a href="{{ route('back-office.inventory.index') }}" @if (request()->routeIs('back-office.inventory.index', 'back-office.inventory.ingredients.*', 'back-office.inventory.stock.*')) aria-current="page" @endif>วัตถุดิบ</a>
            <a href="{{ route('back-office.inventory.recipes.index') }}" @if (request()->routeIs('back-office.inventory.recipes.*')) aria-current="page" @endif>สูตรอาหาร</a>
            <a href="{{ route('back-office.inventory.history') }}" @if (request()->routeIs('back-office.inventory.history')) aria-current="page" @endif>ประวัติการเคลื่อนไหว</a>
        </nav>

        @if (session('inventory_status'))
            <p class="inventory-notice" role="status">{{ session('inventory_status') }}</p>
        @endif

        @if ($errors->any())
            <div class="inventory-notice inventory-notice--error" role="alert">
                <ul>
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @yield('inventory-content')
    </div>
</x-back-office-workspace>
