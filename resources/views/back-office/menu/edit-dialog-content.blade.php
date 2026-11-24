@if ($restoreInput)
    @include('back-office.menu.errors', ['focusErrors' => true, 'errorFormId' => 'menu-edit'])
@endif

@include('back-office.menu.item-form', ['inModal' => true, 'formId' => 'menu-edit'])
@include('back-office.menu.archive')
