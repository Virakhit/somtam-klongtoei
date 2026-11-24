@if ($restoreInput)
    @include('back-office.menu.errors', ['focusErrors' => true, 'errorFormId' => 'menu-edit'])
@endif

<p class="menu-edit-context">{{ $menuItem->name }} <span class="menu-badge {{ $menuItem->is_available ? 'menu-badge--available' : 'menu-badge--paused' }}">{{ $menuItem->is_available ? 'เปิดขาย' : 'ปิดขาย' }}</span></p>
@include('back-office.menu.item-form', ['inModal' => true, 'formId' => 'menu-edit'])
@include('back-office.menu.archive')
