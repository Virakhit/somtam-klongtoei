@can('delete', $menuItem)
    <details class="menu-disclosure menu-archive">
        <summary>เก็บเมนูออกจากการขาย</summary>
        <p>เมนูจะหายจากหน้าสั่งอาหารและประวัติออเดอร์เดิมยังอยู่</p>
        <form method="post" action="{{ route('back-office.menu.destroy', $menuItem) }}" data-menu-pending>
            @csrf
            @method('DELETE')
            <button class="menu-button menu-button--danger" type="submit">ยืนยันเก็บเมนู</button>
        </form>
    </details>
@endcan
