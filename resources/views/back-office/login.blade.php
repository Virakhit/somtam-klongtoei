@php
    $employee = $employee ?? false;
    $title = $employee ? 'เข้าสู่ระบบพนักงาน' : 'เข้าสู่ระบบหลังร้าน';
    $roles = [
        'shop' => ['label' => 'ผู้ดูแลร้าน', 'submit' => 'เข้าสู่ระบบในฐานะผู้ดูแลร้าน'],
        'admin' => ['label' => 'ผู้ดูแลระบบ', 'submit' => 'เข้าสู่ระบบในฐานะผู้ดูแลระบบ'],
    ];
    $selectedRole = old('role', 'shop');
    $identifier = $employee ? 'username' : 'email';
    $identifierValue = old($identifier, old('email'));
    $identifierError = $errors->first($identifier) ?: $errors->first('email');
    $fieldTargets = [
        ...($employee ? [] : ['role' => 'role-shop']),
        $identifier => $identifier,
        'password' => 'password',
        'remember' => 'remember',
    ];
    $failedLogin = $errors->has('login');
    $hasFieldErrors = $identifierError !== '' || $errors->hasAny(array_keys($fieldTargets));
@endphp

<x-back-office-layout :title="$title" body-class="back-office-login-page">
    <x-slot:head>
        <link rel="stylesheet" href="{{ asset('css/back-office-login.css') }}">
        <script src="{{ asset('js/back-office-login.js') }}" defer></script>
    </x-slot:head>

    <div class="bo-login">
        <div class="bo-login__brand">
            <img src="{{ asset('images/somtam-jim-jum-mark.webp') }}" alt="" width="52" height="52">
            <span>{{ $shopProfile->displayName() }}</span>
        </div>

        <main class="bo-login__panel" aria-labelledby="sign-in-title">
            <header class="bo-login__heading">
                <h1 id="sign-in-title">{{ $title }}</h1>
                <a href="{{ route($employee ? 'login' : 'employee.login') }}" class="bo-login__switch">
                    <x-back-office-icon :name="$employee ? 'arrow-right' : 'employee'" :class="$employee ? 'bo-login__back-icon' : ''" />
                    {{ $employee ? 'กลับไปหน้าเข้าสู่ระบบหลังร้าน' : 'ไปหน้าเข้าสู่ระบบพนักงาน' }}
                </a>
            </header>

            <form action="{{ route($employee ? 'employee.login.store' : 'login.store') }}" method="post" class="bo-login__form" data-login-form>
                @csrf

                <div class="bo-login__errors" role="group" tabindex="-1" aria-labelledby="login-errors-title" @if ($failedLogin) aria-describedby="login-auth-error" @endif @unless ($failedLogin || $hasFieldErrors) hidden @endunless data-login-errors>
                    <x-back-office-icon name="info" />
                    <div>
                        <h2 id="login-errors-title">{{ $failedLogin ? 'เข้าสู่ระบบไม่สำเร็จ' : 'ตรวจสอบข้อมูลก่อนเข้าสู่ระบบ' }}</h2>
                        <p id="login-auth-error" @unless ($failedLogin) hidden @endunless>{{ $errors->first('login') }}</p>
                        <ul @unless ($hasFieldErrors) hidden @endunless data-field-summary>
                            @foreach ($fieldTargets as $field => $target)
                                @php($fieldError = $field === $identifier ? $identifierError : $errors->first($field))
                                <li @unless ($fieldError) hidden @endunless>
                                    <a href="#{{ $target }}" data-error-link="{{ $field }}">{{ $fieldError }}</a>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                </div>

                @unless ($employee)
                    <fieldset class="bo-login__roles">
                        <legend>บทบาทที่ใช้เข้าสู่ระบบ</legend>
                        <div class="bo-login__role-options">
                            @foreach ($roles as $value => $role)
                                <label class="bo-login__role">
                                    <input type="radio" id="role-{{ $value }}" name="role" value="{{ $value }}" data-submit-label="{{ $role['submit'] }}" @checked($selectedRole === $value) required aria-describedby="role-error" @error('role') aria-invalid="true" @enderror>
                                    {{ $role['label'] }}
                                </label>
                            @endforeach
                        </div>
                        <p class="bo-login__field-error" id="role-error" @unless ($errors->has('role')) hidden @endunless>{{ $errors->first('role') }}</p>
                    </fieldset>
                @endunless

                <div class="bo-login__field">
                    <label for="{{ $identifier }}">{{ $employee ? 'ชื่อผู้ใช้หรืออีเมลพนักงาน' : 'อีเมล' }}</label>
                    <input class="bo-login__input" id="{{ $identifier }}" name="{{ $identifier }}" type="{{ $employee ? 'text' : 'email' }}" @unless ($employee) inputmode="email" @endunless
                        autocomplete="username" enterkeyhint="next" autocapitalize="none" spellcheck="false" maxlength="255"
                        value="{{ is_string($identifierValue) ? $identifierValue : '' }}" required aria-describedby="{{ $identifier }}-error" @if ($identifierError) aria-invalid="true" @endif>
                    <p class="bo-login__field-error" id="{{ $identifier }}-error" @unless ($identifierError) hidden @endunless>{{ $identifierError }}</p>
                </div>

                <div class="bo-login__field">
                    <label for="password">รหัสผ่าน</label>
                    <div class="bo-login__password">
                        <input class="bo-login__input" id="password" name="password" type="password" autocomplete="current-password" enterkeyhint="go" required aria-describedby="password-error" @error('password') aria-invalid="true" @enderror>
                        <button type="button" class="bo-login__password-toggle" aria-label="แสดงรหัสผ่าน" aria-controls="password" data-password-toggle hidden>
                            <x-back-office-icon name="eye" class="bo-login__show-icon" />
                            <x-back-office-icon name="eye-off" class="bo-login__hide-icon" />
                            <span data-password-action>แสดง</span>
                        </button>
                    </div>
                    <p class="bo-login__field-error" id="password-error" @unless ($errors->has('password')) hidden @endunless>{{ $errors->first('password') }}</p>
                </div>

                <div class="bo-login__actions">
                    <label class="bo-login__remember">
                        <input type="checkbox" id="remember" name="remember" value="1" @checked(in_array(old('remember'), [true, '1', 1], true)) aria-describedby="remember-error" @error('remember') aria-invalid="true" @enderror>
                        <span>จดจำการเข้าสู่ระบบ</span>
                    </label>
                    <p class="bo-login__field-error" id="remember-error" @unless ($errors->has('remember')) hidden @endunless>{{ $errors->first('remember') }}</p>
                    <button type="submit" class="bo-login__submit" data-submit-fallback="{{ $title }}">{{ $title }}</button>
                </div>
            </form>

            <p class="bo-login__status" role="status" data-login-status></p>

            @unless ($employee)
                <footer class="bo-login__footer">
                    <a href="{{ route('customer.login') }}">บัญชีสมาชิกสำหรับลูกค้า</a>
                </footer>
            @endunless
        </main>
    </div>
</x-back-office-layout>
