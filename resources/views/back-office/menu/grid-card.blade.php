<li class="menu-grid__card" data-menu-row data-category="{{ $item->category }}"
    data-search="{{ implode(' ', [$item->name, $item->category, $item->description, $item->options->pluck('name')->implode(' ')]) }}">
    @include('back-office.menu.item-photo')
    <div class="menu-grid__content">
        <p class="menu-grid__category">{{ $item->category ?: 'ไม่ระบุหมวด' }}</p>
        <h2 class="menu-item__name">{{ $item->name }}</h2>
        <div class="menu-grid__sale">
            <p class="menu-item__price">{{ number_format($item->price_satang / 100, 2) }} บาท</p>
            @include('back-office.menu.sale-badge', ['menuSubject' => $item])
        </div>
        @include('back-office.menu.item-actions')
        @include('back-office.menu.list-options')
    </div>
</li>
