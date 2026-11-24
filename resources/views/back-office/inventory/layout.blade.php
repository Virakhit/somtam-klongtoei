<x-back-office-workspace :title="$title">
    <x-slot:head>
        <link rel="stylesheet" href="{{ asset('css/back-office-inventory.css') }}">
        <script src="{{ asset('js/back-office-inventory-recipe.js') }}" defer></script>
    </x-slot:head>

    <div class="inventory inventory-workspace">
        <nav class="inventory-nav" aria-label="ส่วนงานสต๊อก">
            <a href="{{ route('back-office.inventory.index') }}" @if (request()->routeIs('back-office.inventory.index', 'back-office.inventory.ingredients.*', 'back-office.inventory.stock.*')) aria-current="page" @endif>
                <x-back-office-icon name="tag" /> วัตถุดิบ
            </a>
            <a href="{{ route('back-office.inventory.history') }}" @if (request()->routeIs('back-office.inventory.history')) aria-current="page" @endif>
                <x-back-office-icon name="receipt" /> <span>ประวัติ<span class="inventory-nav-detail">การเคลื่อนไหว</span></span>
            </a>
            <a href="{{ route('back-office.inventory.recipes.index') }}" @if (request()->routeIs('back-office.inventory.recipes.*')) aria-current="page" @endif>
                <x-back-office-icon name="cutlery" /> สูตรอาหาร
            </a>
        </nav>

        <header class="inventory-heading">
            <div>
                <h1>@yield('inventory-page-title', $title)</h1>
                @yield('inventory-intro')
            </div>
            @yield('inventory-actions')
        </header>

        @if (session('inventory_status'))
            <p class="inventory-notice inventory-notice--success" role="status">{{ session('inventory_status') }}</p>
        @endif

        @if ($errors->any())
            <section class="inventory-notice inventory-notice--error" role="alert" aria-labelledby="inventory-error-title" tabindex="-1" data-inventory-error>
                <h2 id="inventory-error-title">ตรวจข้อมูลก่อนบันทึก</h2>
                <ul>
                    @foreach ($errors->getMessages() as $field => $messages)
                        @php
                            $target = in_array($field, ['name', 'base_unit', 'low_stock_at', 'quantity', 'reason', 'reference'], true)
                                ? 'inv-'.$field : null;
                            if (! $errors->has('recipe_version') && preg_match('/^lines\.(\d+)\.(ingredient_id|quantity)$/', $field, $parts)) {
                                $target = 'inv-line-'.$parts[1].'-'.$parts[2];
                            }
                        @endphp
                        @foreach ($messages as $message)
                            <li>
                                @if ($target)
                                    <a href="#{{ $target }}">{{ $message }}</a>
                                @else
                                    {{ $message }}
                                @endif
                            </li>
                        @endforeach
                    @endforeach
                </ul>
            </section>
        @endif

        @yield('inventory-content')
    </div>
</x-back-office-workspace>
