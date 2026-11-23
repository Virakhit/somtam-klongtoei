@extends('back-office.menu.layout', ['title' => $menuItem->exists ? 'แก้ไขเมนู' : 'เพิ่มเมนู'])

@section('menu-head')
    <script src="{{ asset('js/back-office-menu.js') }}" defer></script>
@endsection

@section('menu-content')
    <a class="menu-back" href="{{ route('back-office.menu.index') }}">‹ กลับไปหน้าจัดการเมนู</a>
    <div class="menu-heading"><h1>{{ $menuItem->exists ? 'แก้ไขเมนู' : 'เพิ่มเมนู' }}</h1></div>

    @include('back-office.menu.item-form', ['inModal' => false])

    @if ($menuItem->exists)
        @can('delete', $menuItem)
            <details class="menu-card menu-disclosure menu-archive">
                <summary>เก็บเมนูออกจากการขาย</summary>
                <p>เมนูจะหายจากหน้าสั่งอาหารและประวัติออเดอร์เดิมยังอยู่</p>
                <form method="post" action="{{ route('back-office.menu.destroy', $menuItem) }}">
                    @csrf
                    @method('DELETE')
                    <button class="menu-button menu-button--danger" type="submit">ยืนยันเก็บเมนู</button>
                </form>
            </details>
        @endcan
    @endif
@endsection
