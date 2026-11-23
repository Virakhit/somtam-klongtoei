@props(['title', 'dashboardCurrent' => false])

@php
    $role = auth()->user()->back_office_role;
    $shop = $role === \App\Enums\BackOfficeRole::Shop;
@endphp

<x-back-office-layout :title="$title" body-class="workspace-page">
    <x-slot:head>
        <link rel="stylesheet" href="{{ asset('css/back-office-dashboard.css') }}">
        <script src="{{ asset('js/back-office-dashboard.js') }}" defer></script>
        {{ $head ?? '' }}
    </x-slot:head>

    <a href="#main-content" class="workspace-skip">ข้ามไปที่เนื้อหา</a>
    <div class="workspace-shell">
        <aside class="workspace-sidebar" data-sidebar>
            <div class="workspace-sidebar__top">
                <a class="workspace-identity" href="{{ route($role->dashboardRoute()) }}">
                    <img src="{{ asset('images/somtam-qr-mark.svg') }}" alt="" width="49" height="42">
                    <span><strong>ส้มตำ QR</strong><small>Back Office</small></span>
                </a>
                <button class="workspace-menu" type="button" data-menu-toggle aria-label="เมนูหลังร้าน" aria-controls="workspace-navigation" aria-expanded="false" hidden>
                    <x-back-office-icon name="menu" />
                </button>
            </div>
            <nav id="workspace-navigation" class="workspace-nav" aria-label="เมนูหลังร้าน">
                <a href="{{ route($role->dashboardRoute()) }}" class="workspace-nav__home" @if ($dashboardCurrent) aria-current="page" @endif>
                    <x-back-office-icon name="home" /> หน้าแรก
                </a>
                <x-back-office-module-links />
                {{ $dashboardNavigation ?? '' }}
            </nav>
            <svg class="workspace-sidebar__ribbon" viewBox="0 0 215 100" preserveAspectRatio="none" aria-hidden="true">
                <path fill="#bd2727" d="M0 11C83 26 121 87 215 87v13H0Z" />
                <path fill="#a31d21" d="M0 51c51 13 65 37 105 49H0Z" />
            </svg>
        </aside>

        <div class="workspace-body">
            <header class="workspace-toolbar">
                <div class="workspace-context">
                    <x-back-office-icon :name="$role->value" />
                    <span>{{ match ($role) {
                        \App\Enums\BackOfficeRole::Shop => 'ร้านส้มตำคลองเตย',
                        \App\Enums\BackOfficeRole::Admin => 'จัดการระบบหลังร้าน',
                        \App\Enums\BackOfficeRole::Employee => 'ระบบหลังร้านสำหรับพนักงาน',
                    } }}</span>
                </div>
                <details class="workspace-disclosure workspace-profile">
                    <summary class="workspace-control workspace-profile__trigger">
                        <span class="workspace-profile__avatar"><x-back-office-icon name="user" /></span>
                        <span class="workspace-profile__role">{{ $shop ? 'ผู้ดูแลร้าน' : $role->label() }}</span>
                        <x-back-office-icon name="chevron" class="workspace-chevron" />
                    </summary>
                    <div class="workspace-disclosure__panel">
                        <p>{{ auth()->user()->name }}</p>
                        <form action="{{ route('logout') }}" method="post">
                            @csrf
                            <button type="submit"><x-back-office-icon name="logout" /> ออกจากระบบ</button>
                        </form>
                    </div>
                </details>
            </header>

            <main class="workspace-main" id="main-content" tabindex="-1">
                {{ $slot }}
            </main>
        </div>
    </div>
</x-back-office-layout>
