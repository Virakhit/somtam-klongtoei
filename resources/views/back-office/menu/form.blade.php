@extends('back-office.menu.layout', ['title' => $menuItem->exists ? 'แก้ไขเมนู' : 'เพิ่มเมนู'])

@section('menu-head')
    <script src="{{ asset('js/back-office-menu.js') }}" defer></script>
@endsection

@section('menu-content')
    <a class="menu-back" href="{{ route('back-office.menu.index') }}" data-menu-leave><x-back-office-icon name="arrow-right" /> กลับไปหน้าจัดการเมนู</a>
    <header class="menu-heading">
        <div>
            <h1>{{ $menuItem->exists ? 'แก้ไขเมนู' : 'เพิ่มเมนู' }}</h1>
            @if ($menuItem->exists)
                <p>{{ $menuItem->name }} <span class="menu-badge {{ $menuItem->is_available ? 'menu-badge--available' : 'menu-badge--paused' }}">{{ $menuItem->is_available ? 'เปิดขาย' : 'ปิดขาย' }}</span></p>
            @else
                <p>กรอกชื่อและราคาขายก่อน แล้วเพิ่มรูป ตัวเลือก หรือสูตรได้ตามต้องการ</p>
            @endif
        </div>
    </header>

    @include('back-office.menu.item-form', ['inModal' => false])

    @if ($menuItem->exists)
        @include('back-office.menu.archive')
    @endif
@endsection
