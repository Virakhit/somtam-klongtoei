@php
    $name = old('name', $account->name);
    $email = old('email', $account->email);
@endphp

<x-back-office-workspace title="แก้ไขบัญชี">
    <x-slot:head>
        <link rel="stylesheet" href="{{ asset('css/back-office-accounts.css') }}">
    </x-slot:head>

    <div class="workspace-heading accounts-heading">
        <div>
            <h1>แก้ไขบัญชี</h1>
            <p>{{ $account->email }}</p>
        </div>
        <a class="accounts-button" href="{{ route('back-office.accounts.index') }}">กลับไปรายการบัญชี</a>
    </div>

    @if (session('account_status'))
        <p class="accounts-notice" role="status">{{ session('account_status') }}</p>
    @endif

    <section class="workspace-panel accounts-panel" aria-labelledby="account-profile">
        <header class="workspace-panel__header">
            <h2 id="account-profile">ข้อมูลบัญชี</h2>
            @if ($account->isBackOfficeSuspended())
                <span class="workspace-pill workspace-pill--pink">ระงับแล้ว</span>
            @else
                <span class="workspace-pill workspace-pill--served">ใช้งานได้</span>
            @endif
        </header>

        <form action="{{ route('back-office.accounts.update', $account) }}" method="post" class="accounts-profile">
            @csrf
            @method('PATCH')
            <div class="accounts-field">
                <label for="account-name">ชื่อบัญชี</label>
                <input id="account-name" name="name" value="{{ is_string($name) ? $name : $account->name }}" maxlength="255" required @error('name') aria-invalid="true" aria-describedby="account-name-error" @enderror>
                @error('name')
                    <p class="accounts-error" id="account-name-error">{{ $message }}</p>
                @enderror
            </div>
            <div class="accounts-field">
                <label for="account-email">อีเมล</label>
                <input id="account-email" name="email" type="email" value="{{ is_string($email) ? $email : $account->email }}" maxlength="255" required @error('email') aria-invalid="true" aria-describedby="account-email-error" @enderror>
                @error('email')
                    <p class="accounts-error" id="account-email-error">{{ $message }}</p>
                @enderror
            </div>
            <div class="accounts-field">
                @if (count($roles) > 1 && ! $isOwnAccount)
                    <label for="account-role">สิทธิ์</label>
                    <select id="account-role" name="back_office_role" @error('back_office_role') aria-invalid="true" aria-describedby="account-role-error" @enderror>
                        @foreach ($roles as $role)
                            <option value="{{ $role->value }}" @selected(old('back_office_role', $account->back_office_role->value) === $role->value)>{{ $role->label() }}</option>
                        @endforeach
                    </select>
                @else
                    <span>สิทธิ์</span>
                    <p><span class="workspace-pill workspace-pill--{{ $account->back_office_role->value }}">{{ $account->back_office_role->label() }}</span></p>
                @endif
                @error('back_office_role')
                    <p class="accounts-error" id="account-role-error">{{ $message }}</p>
                @enderror
            </div>

            <div class="accounts-actions">
                <button class="accounts-button accounts-button--primary" type="submit">บันทึกข้อมูล</button>
            </div>
        </form>
    </section>

    @if ($account->isBackOfficeSuspended())
        <p class="workspace-panel accounts-panel accounts-muted">ระงับเมื่อ {{ $account->back_office_suspended_at->tz('Asia/Bangkok')->locale('th')->translatedFormat('j M Y H:i') }} น.</p>
    @elseif (! $isOwnAccount || $errors->has('suspend'))
        <section class="workspace-panel accounts-panel" aria-labelledby="account-access">
            <header class="workspace-panel__header">
                <h2 id="account-access">ระงับการใช้งาน</h2>
            </header>
            @error('suspend')
                <p class="accounts-error" role="alert">{{ $message }}</p>
            @enderror
            @unless ($isOwnAccount)
                <details class="accounts-suspend">
                    <summary class="accounts-button">ระงับบัญชี</summary>
                    <p>บัญชีนี้จะถูกออกจากระบบและเข้าสู่ระบบอีกไม่ได้ ประวัติการใช้งานจะยังถูกเก็บไว้</p>
                    <form action="{{ route('back-office.accounts.suspend', $account) }}" method="post">
                        @csrf
                        @method('PATCH')
                        <button class="accounts-button accounts-button--danger" type="submit">ยืนยันการระงับ</button>
                    </form>
                </details>
            @endunless
        </section>
    @endif
</x-back-office-workspace>
