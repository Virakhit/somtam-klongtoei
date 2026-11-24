@php
    $passwordError = $errors->first('password');
    $confirmationError = $errors->first('password_confirmation');
    if ($passwordError === 'รหัสผ่านใหม่ทั้งสองช่องต้องตรงกัน') {
        $confirmationError = $passwordError;
        $passwordError = '';
    }
    $passwordFields = [
        ['password', 'รหัสผ่านใหม่', $passwordError],
        ['password_confirmation', 'ยืนยันรหัสผ่านใหม่', $confirmationError],
    ];
@endphp

<x-back-office-layout title="ตั้งรหัสผ่านใหม่" body-class="first-password-page">
    <x-slot:head>
        <link rel="stylesheet" href="{{ asset('css/back-office-accounts.css') }}">
        <script src="{{ asset('js/back-office-accounts.js') }}" defer></script>
    </x-slot:head>

    <div class="account-ui first-password">
        <header class="first-password-brand">
            <img src="{{ asset('images/somtam-jim-jum-mark.webp') }}" alt="" width="46" height="46">
            <span>{{ $shopProfile->displayName() }}</span>
        </header>

        <main class="first-password-main" aria-labelledby="change-password-title">
            <header class="accounts-heading">
                <h1 id="change-password-title">ตั้งรหัสผ่านใหม่</h1>
                <p>เปลี่ยนรหัสผ่านเริ่มต้นเพื่อเข้าใช้งานหลังร้าน</p>
                <p class="first-password-account">{{ auth()->user()->email }}</p>
            </header>

            <div class="first-password-layout">
                <aside class="first-password-rules" aria-labelledby="password-requirements">
                    <h2 id="password-requirements"><x-back-office-icon name="lock" /> ข้อกำหนดรหัสผ่าน</h2>
                    <ul id="password-instructions">
                        <li>อย่างน้อย <strong>12 ตัวอักษร</strong> และไม่เกิน <mark>72 ไบต์</mark> ภาษาไทยใช้หลายไบต์ต่อตัวอักษร</li>
                        <li>ใช้รหัสผ่านที่ต่างจากรหัสเริ่มต้น</li>
                    </ul>
                </aside>

                <div class="accounts-panel accounts-section first-password-panel">
                    <div class="accounts-feedback accounts-feedback--error" tabindex="-1" role="group" aria-labelledby="password-error-title"
                        data-password-summary @unless ($passwordError || $confirmationError) hidden @else data-account-feedback @endunless>
                        <h2 id="password-error-title">ตรวจสอบรหัสผ่านทั้งสองช่อง</h2>
                        <ul>
                            @foreach ($passwordFields as [$field, $label, $error])
                                @if ($error)
                                    <li><a href="#{{ $field }}">{{ $error }}</a></li>
                                @endif
                            @endforeach
                        </ul>
                    </div>

                    <form action="{{ route('back-office.password.update') }}" method="post" class="first-password-form" data-account-form data-password-form>
                        @csrf
                        @method('PUT')

                        @foreach ($passwordFields as [$field, $label, $error])
                            <div class="accounts-field">
                                <label for="{{ $field }}">{{ $label }}</label>
                                <div class="first-password-input">
                                    <input id="{{ $field }}" name="{{ $field }}" type="password" autocomplete="new-password" required
                                        aria-describedby="{{ $field === 'password' ? 'password-instructions ' : '' }}{{ $field }}-error" @if ($error) aria-invalid="true" @endif>
                                    <button type="button" class="accounts-button accounts-button--quiet" aria-controls="{{ $field }}" aria-label="แสดง{{ $label }}"
                                        data-password-toggle data-label="{{ $label }}" hidden>แสดง</button>
                                </div>
                                @if ($field === 'password')
                                    <p class="accounts-hint first-password-count" data-password-count hidden></p>
                                @endif
                                <p class="accounts-error" id="{{ $field }}-error" @unless ($error) hidden @endunless>{{ $error }}</p>
                            </div>
                        @endforeach

                        <button type="submit" class="accounts-button accounts-button--primary" data-pending-text="กำลังตั้งรหัสผ่าน…">บันทึกรหัสผ่านและเข้าใช้งาน</button>
                    </form>

                    <form action="{{ route('logout') }}" method="post" class="first-password-exit" data-account-form>
                        @csrf
                        <button type="submit" class="accounts-button accounts-button--quiet" data-pending-text="กำลังออกจากระบบ…">ออกจากระบบ</button>
                    </form>
                </div>
            </div>
            <p class="accounts-sr-only" role="status" data-account-progress></p>
        </main>
    </div>
</x-back-office-layout>
