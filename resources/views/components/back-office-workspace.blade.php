@props(['title', 'dashboardCurrent' => false, 'bodyClass' => ''])

@php
    $role = auth()->user()->back_office_role;
    $shop = $role === \App\Enums\BackOfficeRole::Shop;
    $dashboard = request()->routeIs($role->dashboardRoute());
@endphp

<x-back-office-layout :title="$title" :body-class="trim('workspace-page '.$bodyClass)">
    <x-slot:head>
        <link rel="stylesheet" href="{{ asset('css/back-office-dashboard.css') }}">
        <script src="{{ asset('js/back-office-dashboard.js') }}" defer></script>
        <link rel="stylesheet" href="{{ asset('css/front-alerts.css') }}">
        <script src="{{ asset('js/front-alerts.js') }}" type="module"></script>
        {{ $head ?? '' }}
    </x-slot:head>

    <a href="#main-content" class="workspace-skip">ข้ามไปที่เนื้อหา</a>
    <div class="workspace-shell">
        <aside class="workspace-sidebar" data-sidebar>
            <div class="workspace-sidebar__top">
                <a class="workspace-identity" href="{{ route($role->dashboardRoute()) }}">
                    <img src="{{ asset('images/somtam-jim-jum-mark.webp') }}" alt="" width="40" height="40">
                    <span><strong>{{ $shopProfile->displayName() }}</strong><small>หลังร้าน</small></span>
                </a>
                <button class="workspace-menu" type="button" data-menu-toggle aria-controls="workspace-navigation" aria-expanded="false" hidden>
                    <x-back-office-icon name="menu" />
                    เมนูหลังร้าน
                </button>
            </div>
            <nav id="workspace-navigation" class="workspace-nav" aria-label="เมนูหลังร้าน">
                <a href="{{ route($role->dashboardRoute()) }}" class="workspace-nav__home" @if ($dashboardCurrent || $dashboard) aria-current="page" @endif>
                    <x-back-office-icon name="home" /> หน้าแรก
                </a>
                <x-back-office-module-links />
                @isset($dashboardNavigation)
                    <details class="workspace-nav__shortcuts">
                        <summary>
                            <span>ทางลัดจากภาพรวม</span>
                            <x-back-office-icon name="chevron" />
                        </summary>
                        <div class="workspace-nav__sections">{{ $dashboardNavigation }}</div>
                    </details>
                @endisset
            </nav>
        </aside>

        <div class="workspace-body">
            <header class="workspace-toolbar">
                <nav class="workspace-context" aria-label="ตำแหน่งปัจจุบัน">
                    <ol class="workspace-context__trail" role="list">
                        @unless ($dashboard)
                            <li><a href="{{ route($role->dashboardRoute()) }}">หน้าแรก</a></li>
                        @endunless
                        {{ $breadcrumb ?? '' }}
                        <li aria-current="page">
                            @unless ($dashboard)
                                <x-back-office-icon name="chevron" class="workspace-context__separator" />
                            @endunless
                            <span>{{ $title }}</span>
                        </li>
                    </ol>
                </nav>
                @include('back-office.front-alerts')
                <details class="workspace-disclosure workspace-profile">
                    <summary class="workspace-control workspace-profile__trigger" aria-label="เมนูบัญชี {{ auth()->user()->name }}">
                        <span class="workspace-profile__avatar"><x-back-office-icon name="user" /></span>
                        <span class="workspace-profile__identity">
                            <strong>{{ auth()->user()->name }}</strong>
                            <small>{{ $shop ? 'ผู้ดูแลร้าน' : $role->label() }}</small>
                        </span>
                        <span class="workspace-profile__compact-label">บัญชี</span>
                        <x-back-office-icon name="chevron" class="workspace-chevron" />
                    </summary>
                    <div class="workspace-disclosure__panel">
                        <p class="workspace-profile__details">
                            <strong>{{ auth()->user()->name }}</strong>
                            <small>{{ $shop ? 'ผู้ดูแลร้าน' : $role->label() }}</small>
                        </p>
                        <form action="{{ route('logout') }}" method="post">
                            @csrf
                            <button class="workspace-button workspace-button--quiet" type="submit">
                                <x-back-office-icon name="logout" /> ออกจากระบบ
                            </button>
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
