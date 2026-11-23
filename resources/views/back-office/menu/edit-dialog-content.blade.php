@if ($restoreInput)
    @include('back-office.menu.errors', ['focusErrors' => true])
@endif

@include('back-office.menu.item-form', ['inModal' => true, 'formId' => 'menu-edit'])
@include('back-office.menu.archive')
