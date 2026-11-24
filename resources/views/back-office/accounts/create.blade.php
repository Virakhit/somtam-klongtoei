<x-back-office-workspace title="เพิ่มบัญชีพนักงาน">
    <x-slot:head>
        <link rel="stylesheet" href="{{ asset('css/back-office-accounts.css') }}">
        <script src="{{ asset('js/back-office-accounts.js') }}" defer></script>
    </x-slot:head>

    <div class="account-ui accounts-page accounts-create">
        <header class="accounts-heading accounts-edit-heading">
            <a class="accounts-button accounts-button--quiet accounts-back" href="{{ route('back-office.accounts.index') }}">
                <x-back-office-icon name="arrow-right" />
                กลับไปรายชื่อบัญชี
            </a>
            <h1>เพิ่มบัญชีพนักงาน</h1>
            <p>พนักงานใช้ชื่อผู้ใช้และรหัสผ่านนี้เข้าสู่ระบบเพื่อเริ่มงานได้ทันที</p>
        </header>

        <section class="accounts-panel accounts-section" aria-label="ข้อมูลเข้าสู่ระบบพนักงาน">
            @if ($errors->any())
                <div class="accounts-feedback accounts-feedback--error" tabindex="-1" role="group" aria-labelledby="create-account-errors" data-account-feedback>
                    <h2 id="create-account-errors">ตรวจสอบข้อมูลก่อนสร้างบัญชี</h2>
                    @if ($errors->hasAny(['role', 'back_office_role']))
                        <p>{{ $errors->first('role') ?: $errors->first('back_office_role') }}</p>
                    @endif
                    <ul>
                        @foreach (['username', 'password'] as $field)
                            @error($field)
                                <li><a href="#{{ $field }}">{{ $message }}</a></li>
                            @enderror
                        @endforeach
                    </ul>
                </div>
            @endif

            <form action="{{ route('back-office.accounts.store') }}" method="post" class="accounts-profile" data-account-form>
                @csrf

                <div class="accounts-field">
                    <label for="username">ชื่อผู้ใช้</label>
                    <input id="username" name="username" value="{{ is_string(old('username')) ? old('username') : '' }}"
                        required maxlength="64" autocomplete="off" autocapitalize="none" spellcheck="false"
                        aria-describedby="employee-username-hint{{ $errors->has('username') ? ' employee-username-error' : '' }}" @error('username') aria-invalid="true" @enderror>
                    @error('username')
                        <p class="accounts-error" id="employee-username-error">{{ $message }}</p>
                    @enderror
                    <p class="accounts-hint" id="employee-username-hint">ใช้ตัวอักษร ตัวเลข ขีดกลาง หรือขีดล่าง</p>
                </div>

                <div class="accounts-field">
                    <label for="password">รหัสผ่าน</label>
                    <div class="first-password-input">
                        <input id="password" name="password" type="password" required autocomplete="new-password"
                            aria-describedby="employee-password-hint{{ $errors->has('password') ? ' employee-password-error' : '' }}" @error('password') aria-invalid="true" @enderror>
                        <button type="button" class="accounts-button accounts-button--quiet" aria-controls="password"
                            aria-label="แสดงรหัสผ่าน" data-password-toggle data-label="รหัสผ่าน" hidden>แสดง</button>
                    </div>
                    @error('password')
                        <p class="accounts-error" id="employee-password-error">{{ $message }}</p>
                    @enderror
                    <p class="accounts-hint" id="employee-password-hint">อย่างน้อย 12 ตัวอักษร และไม่เกิน 72 ไบต์</p>
                </div>

                <div class="accounts-actions">
                    <button class="accounts-button accounts-button--primary" type="submit" data-pending-text="กำลังสร้างบัญชี…">สร้างบัญชีพนักงาน</button>
                    <a class="accounts-button accounts-button--quiet" href="{{ route('back-office.accounts.index') }}">ยกเลิก</a>
                </div>
            </form>
        </section>
        <p class="accounts-sr-only" role="status" data-account-progress></p>
    </div>
</x-back-office-workspace>
