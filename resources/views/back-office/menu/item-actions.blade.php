@unless ($item->trashed())
    <div class="menu-actions">
        @can('update', $item)
            <a class="menu-button" href="{{ route('back-office.menu.edit', $item) }}"
                aria-label="แก้ไข {{ $item->name }}" aria-haspopup="dialog" aria-controls="menu-edit-dialog"
                data-menu-edit-open="{{ $item->id }}">แก้ไข</a>
        @endcan
        @can('changeAvailability', $item)
            @php($saleAction = $item->is_available ? 'ปิดขาย' : 'เปิดขาย')
            <form method="post" action="{{ route('back-office.menu.availability', $item) }}" data-menu-pending>
                @csrf
                @method('PATCH')
                <input type="hidden" name="is_available" value="{{ $item->is_available ? '0' : '1' }}">
                <button class="menu-button menu-button--quiet" aria-label="{{ $saleAction }} {{ $item->name }}">{{ $saleAction }}</button>
            </form>
        @endcan
    </div>
@endunless
