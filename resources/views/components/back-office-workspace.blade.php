@props(['title', 'dashboardCurrent' => false])

@php
    $role = auth()->user()->back_office_role;
    $shop = $role === \App\Enums\BackOfficeRole::Shop;
    $dashboard = request()->routeIs($role->dashboardRoute());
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
                    <img src="{{ asset('images/somtam-jim-jum-mark.webp') }}" alt="" width="46" height="46">
                    <span><strong>{{ $shopProfile->displayName() }}</strong><small>Back Office</small></span>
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
                @isset($dashboardNavigation)
                    <div class="workspace-nav__sections">{{ $dashboardNavigation }}</div>
                @endisset
            </nav>
        </aside>

        <div class="workspace-body">
            <header class="workspace-toolbar">
                <nav class="workspace-context" aria-label="ตำแหน่งปัจจุบัน">
                    <x-back-office-icon name="home" />
                    @if ($dashboard)
                        <span aria-current="page">หลังร้าน</span>
                    @else
                        <a href="{{ route($role->dashboardRoute()) }}">หลังร้าน</a>
                        <x-back-office-icon name="chevron" class="workspace-context__separator" />
                        <span aria-current="page">{{ $title }}</span>
                    @endif
                </nav>
                <details class="workspace-disclosure workspace-profile">
                    <summary class="workspace-control workspace-profile__trigger">
                        <span class="workspace-profile__avatar"><x-back-office-icon name="user" /></span>
                        <span class="workspace-profile__identity">
                            <strong>{{ auth()->user()->name }}</strong>
                            <small>{{ $shop ? 'ผู้ดูแลร้าน' : $role->label() }}</small>
                        </span>
                        <span class="workspace-visually-hidden">เมนูบัญชี</span>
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
    {{ $dialog ?? '' }}
</x-back-office-layout>
