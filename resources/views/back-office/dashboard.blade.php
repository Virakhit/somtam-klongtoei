<x-back-office-workspace title="ภาพรวมการทำงาน" :dashboard-current="true">
    <header class="workspace-heading">
        <div>
            <h1>ระบบหลังร้านสำหรับ{{ $role->label() }}</h1>
            <p>ยินดีต้อนรับ {{ auth()->user()->name }}</p>
        </div>
    </header>

    <nav class="workspace-module-grid" aria-label="โมดูลที่ใช้งานได้">
        <x-back-office-module-links :cards="true" />
    </nav>
</x-back-office-workspace>
