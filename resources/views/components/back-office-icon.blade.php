@props(['name'])

<svg {{ $attributes }} viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
    @switch($name)
        @case('shop')
            <path d="M3 10 5 4h14l2 6M3 10v1a2.25 2.25 0 0 0 4.5 0 2.25 2.25 0 0 0 4.5 0 2.25 2.25 0 0 0 4.5 0 2.25 2.25 0 0 0 4.5 0v-1H3ZM5 13v7h14v-7m-9 7v-4h4v4"/>
            @break
        @case('admin')
            <path d="M12 22s7-3.5 7-9V5l-7-3-7 3v8c0 5.5 7 9 7 9Z"/>
            <path d="m9 12 2 2 4-4"/>
            @break
        @case('user')
            <circle cx="12" cy="7" r="4" />
            <path d="M4 21v-1a5 5 0 0 1 5-5h6a5 5 0 0 1 5 5v1Z" />
            @break
        @case('employee')
            <rect x="3" y="7" width="18" height="14" rx="2" />
            <path d="M9 7V4h6v3m-9 9a3 3 0 0 1 6 0m3-4h3m-3 4h3" />
            <circle cx="9" cy="11.5" r="1.5" />
            @break
        @case('lock')
            <rect x="5" y="10" width="14" height="11" rx="2"/>
            <path d="M8 10V7a4 4 0 0 1 8 0v3m-4 4v3"/>
            @break
        @case('eye')
            <path d="M2 12s3.6-6 10-6 10 6 10 6-3.6 6-10 6-10-6-10-6Z"/>
            <circle cx="12" cy="12" r="2.5"/>
            @break
        @case('eye-off')
            <path d="M3 3l18 18M10 6a12 12 0 0 1 2-.2c6.4 0 10 6.2 10 6.2a16 16 0 0 1-3.2 3.5M6.2 7.7A16 16 0 0 0 2 12s3.6 6 10 6a11 11 0 0 0 4-.7M10 10a2.8 2.8 0 0 0 4 4"/>
            @break
        @case('info')
            <circle cx="12" cy="12" r="9"/>
            <path d="M12 11v5m0-8h.01"/>
            @break
        @case('logout')
            <path d="M11 4H6a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h5m4-12 4 4-4 4m-6-4h10"/>
            @break
        @case('home')
            <path d="m3 10 9-7 9 7v9a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2Zm6 11v-7h6v7" />
            @break
        @case('table')
            <path d="m4 10 2-5h12l2 5M3 10h18v2H3Zm2 2-1 8m15-8 1 8" />
            @break
        @case('receipt')
            <path d="M5 3h14v18l-2.3-1.6-2.4 1.6-2.3-1.6-2.3 1.6-2.4-1.6L5 21Zm3 5h8m-8 4h8m-8 4h4" />
            @break
        @case('wallet')
            <path d="M20 8V6a2 2 0 0 0-2-2H5a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h13a2 2 0 0 0 2-2v-2M3 8h15m-2 0h5v8h-5a4 4 0 0 1 0-8Zm1 4h.01" />
            @break
        @case('card')
            <rect x="2.5" y="4.5" width="19" height="15" rx="2.5" />
            <path d="M2.5 9h19" />
            @break
        @case('cash')
            <rect x="2" y="5.5" width="20" height="13" rx="2" />
            <circle cx="12" cy="12" r="3" />
            <path d="M5 9v6m14-6v6" />
            @break
        @case('coins')
            <ellipse cx="9" cy="7" rx="6" ry="2.5" />
            <path d="M3 7v9c0 1.4 2.7 2.5 6 2.5s6-1.1 6-2.5V7M3 11.5c0 1.4 2.7 2.5 6 2.5s6-1.1 6-2.5m2-3c2.3.3 4 1.2 4 2.3v6.5c0 1.3-2.4 2.4-5.4 2.4m2.4-6.6c1.8-.4 3-1.2 3-2.2" />
            @break
        @case('layers')
            <path d="m12 3 9 5-9 5-9-5 9-5Zm-9 9 9 5 9-5M3 16l9 5 9-5" />
            @break
        @case('check-circle')
            <circle cx="12" cy="12" r="9" />
            <path d="m8 12 2.5 2.5L16 9" />
            @break
        @case('check')
            <path d="m5 12 5 5L19 7" />
            @break
        @case('clock')
            <circle cx="12" cy="12" r="9" />
            <path d="M12 7v5l3 2" />
            @break
        @case('history')
            <path d="M3 11a9 9 0 1 1 2 7m-3-8 1 3 3-2m6-4v5l3 2" />
            @break
        @case('backspace')
            <path d="M9 5h11a1 1 0 0 1 1 1v12a1 1 0 0 1-1 1H9l-7-7 7-7Zm3 4 6 6m0-6-6 6" />
            @break
        @case('refresh')
            <path d="M20 4v5h-5M4 20v-5h5M4.6 9a8 8 0 0 1 13-3L20 9M4 15l2.4 3a8 8 0 0 0 13-3" />
            @break
        @case('tag')
            <path d="M3 4h8l10 10-7 7L3 10V4Zm4 4h.01" />
            @break
        @case('cutlery')
            <path d="M4 3v5a3 3 0 0 0 6 0V3M7 3v18m12-8h-4v-3a7 7 0 0 1 4-7Zm0 0v8" />
            @break
        @case('kitchen')
            <path d="M6 14a4 4 0 0 1 .4-7.9 6 6 0 0 1 11.2 0A4 4 0 0 1 18 14v6H6Zm0 3h12" />
            @break
        @case('inventory')
            <path d="m3 8 9-5 9 5v8l-9 5-9-5Zm0 0 9 5 9-5m-9 5v8m-4.5-15.5 9 5" />
            @break
        @case('alert')
            <path d="M18 8a6 6 0 0 0-12 0c0 6-2.5 7.5-2.5 9h17c0-1.5-2.5-3-2.5-9ZM10 21h4" />
            @break
        @case('chart')
            <path d="M3 21h18M5 17v-4h3v4m3 0V9h3v8m3 0V4h3v13" />
            @break
        @case('star')
            <path d="m12 3 2.75 5.57 6.15.9-4.45 4.33 1.05 6.13L12 17.03l-5.5 2.9 1.05-6.13L3.1 9.47l6.15-.9Z" />
            @break
        @case('users')
            <circle cx="9" cy="7" r="3.4" />
            <path d="M2.8 20v-2a4 4 0 0 1 4-4h4.4a4 4 0 0 1 4 4v2m1-16a3.5 3.5 0 0 1 0 6.9m1.4 3.1a4 4 0 0 1 3.6 4v2" />
            @break
        @case('calendar')
            <rect x="3" y="5" width="18" height="16" rx="2" />
            <path d="M7 3v4m10-4v4M3 10h18" />
            @break
        @case('settings')
            <path d="M4 6h16M4 12h16M4 18h16" />
            <path d="M8 3.5v5m8 1v5m-5 1v5" stroke-width="2.5" />
            @break
        @case('chevron')
            <path d="m6 9 6 6 6-6" />
            @break
        @case('arrow-right')
            <path d="M4 12h15m-6-5 5 5-5 5" />
            @break
        @case('plus')
            <path d="M12 5v14M5 12h14" />
            @break
        @case('qr')
            <path d="M3 3h6v6H3zM15 3h6v6h-6zM3 15h6v6H3zM15 15h3v3h3v3m-6 0h.01M21 15h.01" />
            @break
        @case('download')
            <path d="M12 3v12m-4-4 4 4 4-4m-12 6v4h16v-4" />
            @break
        @case('menu')
            <path d="M4 6h16M4 12h16M4 18h16" />
            @break
    @endswitch
</svg>
