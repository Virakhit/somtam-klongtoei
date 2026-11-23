<x-back-office-layout title="ตั้งรหัสผ่านใหม่" body-class="sign-in-page">
    <main class="sign-in" aria-labelledby="change-password-title">
        <header class="sign-in__heading">
            <div class="sign-in__brand">
                <img src="{{ asset('images/somtam-jim-jum-mark.webp') }}" alt="" width="96" height="96">
                <span class="sign-in__wordmark">{{ $shopProfile->displayName() }}</span>
            </div>
            <h1 id="change-password-title">ตั้งรหัสผ่านใหม่</h1>
            <p id="password-instructions">ตั้งรหัสผ่านของคุณอย่างน้อย 12 ตัวอักษรก่อนเข้าใช้งาน</p>
        </header>

        <form action="{{ route('back-office.password.update') }}" method="post" class="sign-in__form">
            @csrf
            @method('PUT')

            <div class="form-field">
                <label for="password">รหัสผ่านใหม่</label>
                <div class="form-field__input">
                    <x-back-office-icon name="lock" />
                    <input id="password" name="password" type="password" autocomplete="new-password" minlength="12" maxlength="72" required
                        aria-describedby="password-instructions{{ $errors->has('password') ? ' password-error' : '' }}" @error('password') aria-invalid="true" @enderror>
                </div>
                @error('password')
                    <p class="field-error" id="password-error" role="alert">{{ $message }}</p>
                @enderror
            </div>

            <div class="form-field">
                <label for="password_confirmation">ยืนยันรหัสผ่านใหม่</label>
                <div class="form-field__input">
                    <x-back-office-icon name="lock" />
                    <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" minlength="12" maxlength="72" required>
                </div>
            </div>

            <div class="sign-in__actions">
                <button type="submit" class="sign-in__submit">บันทึกรหัสผ่านและเข้าใช้งาน</button>
            </div>
        </form>

        <form action="{{ route('logout') }}" method="post" class="sign-in__alternate">
            @csrf
            <button type="submit" class="sign-in__secondary">ออกจากระบบ</button>
        </form>
    </main>
</x-back-office-layout>
