@extends('back-office.menu.layout', ['title' => 'จัดการเมนูอาหาร'])

@php
    $canCreateMenu = auth()->user()->can('create', App\Models\MenuItem::class);
    $showCreateModal = $canCreateMenu && ! $editMenuItem && $errors->any() && old('_menu_modal') === '1';
@endphp

@section('menu-head')
    @if ($canCreateMenu)
        <script src="{{ asset('js/back-office-menu.js') }}" defer></script>
    @endif
@endsection

@section('menu-content')
    <div class="workspace-heading menu-heading">
        <div>
            <h1>จัดการเมนูอาหาร</h1>
            <p>{{ $canCreateMenu ? 'จัดการราคา ตัวเลือก สูตรวัตถุดิบ และสถานะขาย' : 'จัดการราคา ตัวเลือก และสถานะขาย' }}</p>
        </div>
        @if ($canCreateMenu)
            <a class="menu-button menu-button--primary" href="{{ route('back-office.menu.create') }}"
                aria-haspopup="dialog" aria-controls="menu-create-dialog" data-menu-create-open>
                <x-back-office-icon name="plus" /> เพิ่มเมนู
            </a>
        @endif
    </div>

    <section class="menu-list-panel" aria-label="รายการเมนูอาหาร">
        <nav class="menu-filters" aria-label="กรองตามสถานะการขาย">
            @foreach (['all' => 'รายการเมนู', 'available' => 'เปิดขาย', 'unavailable' => 'ปิดขาย', 'archived' => 'เก็บแล้ว'] as $value => $label)
                <a href="{{ route('back-office.menu.index', $value === 'all' ? [] : ['status' => $value]) }}"
                    @if ($status === $value) aria-current="page" @endif>{{ $label }}</a>
            @endforeach
        </nav>

        @if ($items->isEmpty())
            <p class="workspace-empty">ไม่มีเมนูในสถานะนี้</p>
        @else
            <div class="workspace-table-scroll menu-table-scroll" role="region" aria-label="ตารางเมนูอาหาร" tabindex="0">
                <table class="workspace-data-table menu-table" role="table">
                    <thead>
                        <tr>
                            <th scope="col">เมนูอาหาร</th>
                            <th scope="col" class="workspace-number">ราคาขาย</th>
                            <th scope="col">สถานะ</th>
                            <th scope="col">จัดการ</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($items as $item)
                            <tr role="row">
                                <th scope="row">
                                    <div class="menu-item__summary">
                                        <img class="menu-item__image" src="{{ $item->displayImageUrl() }}" alt="" width="56" height="56" loading="lazy">
                                        <div>
                                            <strong class="menu-item__name">{{ $item->name }}</strong>
                                            @if ($item->description !== null)
                                                <p class="menu-item__description">{{ $item->description }}</p>
                                            @endif
                                            @if (isset($ingredients) && ! $item->trashed())
                                                @php($ingredientCount = count($item->inventoryRecipe?->lines ?? []))
                                                <a class="menu-recipe-link" href="{{ route('back-office.inventory.recipes.edit', $item) }}"
                                                    aria-label="สูตรวัตถุดิบ {{ $item->name }}">{{ $ingredientCount > 0 ? 'สูตรใช้วัตถุดิบ '.$ingredientCount.' ชนิด' : 'กำหนดสูตรวัตถุดิบ' }}</a>
                                            @endif
                                        </div>
                                    </div>
                                    @if ($item->options->isNotEmpty())
                                        <details class="menu-disclosure">
                                            <summary>ตัวเลือกและระดับความเผ็ด</summary>
                                            @foreach ([App\Models\MenuOption::ADDON => 'ตัวเลือกเพิ่มเติม', App\Models\MenuOption::SPICE => 'ระดับความเผ็ด'] as $type => $label)
                                                @php($options = $item->options->where('type', $type))
                                                @if ($options->isNotEmpty())
                                                    <h3>{{ $label }}</h3>
                                                    <ul class="menu-option-list">
                                                        @foreach ($options as $option)
                                                            <li>
                                                                {{ $option->name }}
                                                                @if ($option->price_delta_satang > 0)
                                                                    <span>+{{ number_format($option->price_delta_satang / 100, 2) }} บาท</span>
                                                                @endif
                                                            </li>
                                                        @endforeach
                                                    </ul>
                                                @endif
                                            @endforeach
                                        </details>
                                    @endif
                                </th>
                                <td class="workspace-number menu-item__price">{{ number_format($item->price_satang / 100, 2) }} บาท</td>
                                <td>
                                    <span class="menu-badge {{ $item->is_available && ! $item->trashed() ? 'menu-badge--available' : '' }}">
                                        {{ $item->trashed() ? 'เก็บแล้ว' : ($item->is_available ? 'เปิดขาย' : 'ปิดขาย') }}
                                    </span>
                                </td>
                                <td class="menu-table__actions">
                                    @unless ($item->trashed())
                                        <div class="menu-actions">
                                            @can('changeAvailability', $item)
                                                <form method="post" action="{{ route('back-office.menu.availability', $item) }}">
                                                    @csrf
                                                    @method('PATCH')
                                                    <input type="hidden" name="is_available" value="{{ $item->is_available ? '0' : '1' }}">
                                                    <button class="menu-button" aria-label="{{ $item->is_available ? 'ปิดขาย' : 'เปิดขาย' }} {{ $item->name }}">
                                                        {{ $item->is_available ? 'ปิดขาย' : 'เปิดขาย' }}
                                                    </button>
                                                </form>
                                            @endcan
                                            @can('update', $item)
                                                <a class="menu-button" href="{{ route('back-office.menu.edit', $item) }}"
                                                    aria-label="แก้ไข {{ $item->name }}" aria-haspopup="dialog" aria-controls="menu-edit-dialog"
                                                    data-menu-edit-open="{{ $item->id }}">แก้ไข</a>
                                            @endcan
                                        </div>
                                    @else
                                        <span aria-label="ไม่มีการจัดการ">—</span>
                                    @endunless
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif

        @if ($items->hasPages())
            <nav class="menu-pagination" aria-label="หน้ารายการเมนู">
                @if ($items->previousPageUrl())
                    <a class="menu-button" href="{{ $items->previousPageUrl() }}" rel="prev">ก่อนหน้า</a>
                @endif
                <span>หน้า {{ $items->currentPage() }} จาก {{ $items->lastPage() }}</span>
                @if ($items->nextPageUrl())
                    <a class="menu-button" href="{{ $items->nextPageUrl() }}" rel="next">ถัดไป</a>
                @endif
            </nav>
        @endif
    </section>

    @if ($canCreateMenu)
        <dialog id="menu-create-dialog" class="menu-dialog" aria-labelledby="menu-create-title"
            @if ($showCreateModal) open @endif>
            <header class="menu-dialog__heading">
                <h2 id="menu-create-title">เพิ่มเมนู</h2>
                <a class="menu-button" href="{{ request()->fullUrl() }}" data-menu-dialog-close>ปิด</a>
            </header>

            @if ($showCreateModal)
                @include('back-office.menu.errors', ['focusErrors' => true])
            @endif

            @include('back-office.menu.item-form', [
                'menuItem' => new App\Models\MenuItem,
                'inModal' => true,
                'restoreInput' => $showCreateModal,
            ])
        </dialog>

        @if ($editMenuItem || $items->contains(fn ($item) => auth()->user()->can('update', $item)))
            <dialog id="menu-edit-dialog" class="menu-dialog" aria-labelledby="menu-edit-title"
                data-menu-edit-item="{{ $editMenuItem?->id }}" @if ($editMenuItem) open @endif>
                <header class="menu-dialog__heading">
                    <h2 id="menu-edit-title">แก้ไขเมนู</h2>
                    <a class="menu-button" href="{{ request()->fullUrl() }}" data-menu-dialog-close>ปิด</a>
                </header>

                <div data-menu-edit-content>
                    @if ($editMenuItem)
                        @include('back-office.menu.edit-dialog-content', ['menuItem' => $editMenuItem, 'restoreInput' => true])
                    @endif
                </div>
            </dialog>
        @endif
    @endif
@endsection
