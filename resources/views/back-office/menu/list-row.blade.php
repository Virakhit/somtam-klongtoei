@php
    $archived = $item->trashed();
    $canEdit = auth()->user()->can('update', $item);
    $category = $item->category ?: '';
    $canOpenRecipe = isset($ingredients) && $canEdit && Route::has('back-office.inventory.recipes.edit');
    $imageUrl = $item->imageUrl();
    $placeholder = asset('images/menu-item-placeholder.webp');
@endphp
<tr role="row" data-menu-row data-category="{{ $category }}"
    data-search="{{ implode(' ', [$item->name, $category, $item->description, $item->options->pluck('name')->implode(' ')]) }}">
    <th scope="row" role="rowheader" class="menu-table__item">
        <div class="menu-item__summary">
            <span class="menu-item__photo">
                <img class="menu-item__image" src="{{ $imageUrl ?? $placeholder }}" alt="{{ $imageUrl ? '' : 'ยังไม่มีรูปเมนู' }}"
                    width="64" height="64" loading="lazy" decoding="async" data-menu-image-fallback="{{ $placeholder }}"
                    @if (! $imageUrl) data-menu-missing-photo @endif>
                @if (! $imageUrl)
                    <span class="menu-item__placeholder" aria-hidden="true"><x-back-office-icon name="cutlery" /></span>
                @endif
            </span>
            <div>
                <strong class="menu-item__name">{{ $item->name }}</strong>
                <span class="menu-item__mobile-category">{{ $category ?: 'ไม่ระบุหมวด' }}</span>
                @if ($item->description)
                    <p class="menu-item__description">{{ $item->description }}</p>
                @endif
                @if ($item->options->isNotEmpty() || $canOpenRecipe)
                    @include('back-office.menu.list-options')
                @endif
            </div>
        </div>
    </th>
    <td class="menu-table__category" role="cell">{{ $category ?: 'ไม่ระบุหมวด' }}</td>
    <td class="menu-table__price menu-item__price" role="cell">{{ number_format($item->price_satang / 100, 2) }} บาท</td>
    <td class="menu-table__status" role="cell">
        <span class="menu-badge @if ($archived) menu-badge--archived @elseif ($item->is_available) menu-badge--available @else menu-badge--paused @endif">
            {{ $archived ? 'เก็บแล้ว' : ($item->is_available ? 'เปิดขาย' : 'ปิดขาย') }}
        </span>
    </td>
    <td class="menu-table__actions" role="cell">
        @unless ($archived)
            <div class="menu-actions">
                @if ($canEdit)
                    <a class="menu-button" href="{{ route('back-office.menu.edit', $item) }}"
                        aria-label="แก้ไข {{ $item->name }}" aria-haspopup="dialog" aria-controls="menu-edit-dialog"
                        data-menu-edit-open="{{ $item->id }}">แก้ไข</a>
                @endif
                @can('changeAvailability', $item)
                    <form method="post" action="{{ route('back-office.menu.availability', $item) }}" data-menu-pending>
                        @csrf
                        @method('PATCH')
                        <input type="hidden" name="is_available" value="{{ $item->is_available ? '0' : '1' }}">
                        <button class="menu-button menu-button--quiet" aria-label="{{ $item->is_available ? 'ปิดขาย' : 'เปิดขาย' }} {{ $item->name }}">
                            {{ $item->is_available ? 'ปิดขาย' : 'เปิดขาย' }}
                        </button>
                    </form>
                @endcan
            </div>
        @endunless
    </td>
</tr>
