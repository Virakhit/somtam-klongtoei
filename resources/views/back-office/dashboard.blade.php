<x-back-office-layout :title="'หลังร้าน · '.$role->label()" body-class="dashboard-page">
    <x-slot:head>
        <link rel="stylesheet" href="{{ asset('css/back-office-dashboard.css') }}">
    </x-slot:head>

    <header class="dashboard-header">
        <div class="dashboard-header__inner">
            <div class="dashboard-brand">
                <span class="brand-mark"><x-back-office-icon name="mortar" /></span>
                <span>ส้มตำคลองเตย</span>
            </div>

            <form action="{{ route('logout') }}" method="post">
                @csrf
                <button type="submit" class="logout-button"><x-back-office-icon name="logout" /> ออกจากระบบ</button>
            </form>
        </div>
    </header>

    <main class="dashboard-home">
        <span class="workspace-tag"><x-back-office-icon :name="$role->value" /> {{ $role->label() }}</span>
        <h1>ระบบหลังร้านสำหรับ{{ $role->label() }}</h1>
        <p>ยินดีต้อนรับ {{ auth()->user()->name }}</p>
        <nav class="dashboard-module-nav" aria-label="เมนูหลังร้าน">
            <x-back-office-module-links />
        </nav>
    </main>
</x-back-office-layout>
