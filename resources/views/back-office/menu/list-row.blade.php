<tr role="row" data-menu-row data-category="{{ $item->category }}"
    data-search="{{ implode(' ', [$item->name, $item->category, $item->description, $item->options->pluck('name')->implode(' ')]) }}">
    <th scope="row" role="rowheader" class="menu-table__item">
        <div class="menu-item__summary">
            @include('back-office.menu.item-photo')
            <div>
                <strong class="menu-item__name">{{ $item->name }}</strong>
                <span class="menu-item__mobile-category">{{ $item->category ?: 'ไม่ระบุหมวด' }}</span>
                @if ($item->description)
                    <p class="menu-item__description">{{ $item->description }}</p>
                @endif
                @include('back-office.menu.list-options')
            </div>
        </div>
    </th>
    <td class="menu-table__category" role="cell">{{ $item->category ?: 'ไม่ระบุหมวด' }}</td>
    <td class="menu-table__price menu-item__price" role="cell">{{ number_format($item->price_satang / 100, 2) }} บาท</td>
    <td class="menu-table__status" role="cell">@include('back-office.menu.sale-badge', ['menuSubject' => $item])</td>
    <td class="menu-table__actions" role="cell">@include('back-office.menu.item-actions')</td>
</tr>
