@php
    $employee = $employee ?? false;
    $title = $employee ? 'เข้าสู่ระบบพนักงาน' : 'เข้าสู่ระบบหลังร้าน';
@endphp

<x-back-office-layout :title="$title" body-class="sign-in-page">
    <x-slot:head>
        <script src="{{ asset('js/back-office-login.js') }}" defer></script>
    </x-slot:head>

    <div class="sign-in__corners" aria-hidden="true" data-depth="2">
        <svg class="sign-in__corner sign-in__corner--red" viewBox="0 0 550 235" preserveAspectRatio="none">
            <path fill="#b9181b" d="M0 0h550v235C310 233 164 58 0 0Z" />
            <path fill="#a71919" d="M201 0h349v235C411 217 329 106 201 0Z" />
            <path fill="#e47768" d="M201 0c56 47 101 96 150 132C299 99 252 49 201 0Z" />
        </svg>
        <svg class="sign-in__corner sign-in__corner--green" viewBox="0 0 425 200" preserveAspectRatio="none">
            <path fill="#305d2c" d="M0 0c131 25 238 153 425 200H0Z" />
            <path fill="#294f28" d="M0 65c127 17 202 104 286 135H0Z" />
            <path fill="#93a979" d="M67 78c69 27 132 75 186 104C190 153 133 107 67 78Z" />
        </svg>
    </div>

    <main class="sign-in" aria-labelledby="sign-in-title" data-enter data-depth="4">
        <header class="sign-in__heading">
            <div class="sign-in__brand">
                <img src="{{ asset('images/somtam-jim-jum-mark.webp') }}" alt="" width="96" height="96">
                <span class="sign-in__wordmark">{{ $shopProfile->displayName() }}</span>
                <svg class="sign-in__flourish" viewBox="0 0 148 26" aria-hidden="true">
                    <path fill="currentColor" d="M2 22C36 2 99-5 145 8 95 1 43 12 3 25c-2 1-4-1-1-3Z" />
                </svg>
            </div>
            <h1 id="sign-in-title">{{ $title }}</h1>
        </header>

        <form action="{{ route($employee ? 'employee.login.store' : 'login.store') }}" method="post" class="sign-in__form">
            @csrf

            @error('login')
                <div class="form-alert" role="alert"><x-back-office-icon name="info" /> {{ $message }}</div>
            @enderror

            @unless ($employee)
                <fieldset class="account-type">
                    <legend>ประเภทบัญชี</legend>
                    <div class="account-type__options">
                        @foreach ([App\Enums\BackOfficeRole::Shop, App\Enums\BackOfficeRole::Admin] as $role)
                            <label class="account-type__option">
                                <input type="radio" name="role" value="{{ $role->value }}" @checked(old('role', 'shop') === $role->value) required @error('role') aria-invalid="true" aria-describedby="role-error" @enderror>
                                <span class="account-type__card">
                                    <x-back-office-icon :name="$role->value" />
                                    <span>{{ $role->label() }}</span>
                                    <span class="account-type__indicator" aria-hidden="true"></span>
                                </span>
                            </label>
                        @endforeach
                    </div>
                    @error('role')
                        <p class="field-error" id="role-error">{{ $message }}</p>
                    @enderror
                </fieldset>
            @endunless

            <div class="form-field">
                <label for="email">อีเมล</label>
                <div class="form-field__input">
                    <x-back-office-icon name="user" />
                    <input id="email" name="email" type="email" placeholder="กรอกอีเมล" autocomplete="username" autocapitalize="none" spellcheck="false" maxlength="255" value="{{ is_string(old('email')) ? old('email') : '' }}" required @error('email') aria-invalid="true" aria-describedby="email-error" @enderror>
                </div>
                @error('email')
                    <p class="field-error" id="email-error">{{ $message }}</p>
                @enderror
            </div>

            <div class="form-field">
                <label for="password">รหัสผ่าน</label>
                <div class="form-field__input">
                    <x-back-office-icon name="lock" />
                    <input id="password" name="password" type="password" placeholder="กรอกรหัสผ่าน" autocomplete="current-password" required @error('password') aria-invalid="true" aria-describedby="password-error" @enderror>
                    <button type="button" class="password-toggle" aria-label="แสดงรหัสผ่าน" aria-pressed="false" aria-controls="password" data-password-toggle hidden>
                        <x-back-office-icon name="eye" class="password-toggle__show" />
                        <x-back-office-icon name="eye-off" class="password-toggle__hide" />
                    </button>
                </div>
                @error('password')
                    <p class="field-error" id="password-error">{{ $message }}</p>
                @enderror
            </div>

            <div class="sign-in__actions">
                <label class="remember-choice">
                    <input type="checkbox" name="remember" value="1" @checked(in_array(old('remember'), [true, '1', 1], true)) @error('remember') aria-invalid="true" aria-describedby="remember-error" @enderror>
                    <span>จดจำการเข้าสู่ระบบ</span>
                </label>
                @error('remember')
                    <p class="field-error" id="remember-error">{{ $message }}</p>
                @enderror

                <button type="submit" class="sign-in__submit">เข้าสู่ระบบ</button>
            </div>
        </form>

        <div class="sign-in__alternate">
            <a href="{{ route($employee ? 'login' : 'employee.login') }}" class="sign-in__secondary">
                <x-back-office-icon :name="$employee ? 'shop' : 'employee'" />
                {{ $employee ? 'เข้าสู่ระบบร้านค้าและผู้ดูแล' : 'เข้าสู่ระบบพนักงาน' }}
            </a>
            @unless ($employee)
                <a href="{{ route('customer.login') }}" class="sign-in__secondary">บัญชีสมาชิกสำหรับลูกค้า</a>
            @endunless
        </div>
    </main>
</x-back-office-layout>
