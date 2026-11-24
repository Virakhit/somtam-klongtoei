@php
    $name = old('name', $account->name);
    $email = old('email', $account->email);
    $isSuspended = $account->isBackOfficeSuspended();
    $canActivate = $isSuspended && auth()->user()->can('activateEmployeeAccount', $account);
    $canChangeRole = count($roles) > 1 && ! $isOwnAccount && $account->username === null;
    $currentRole = $account->back_office_role;
    $selected = old('back_office_role', $currentRole->value);
    $selectedRole = collect($roles)->first(fn ($role) => $role->value === $selected) ?? $currentRole;
    $roleDescriptions = [
        'admin' => 'ดูภาพรวมระบบและจัดการบัญชีหลังร้านทุกประเภท เข้าผ่านหน้าเข้าสู่ระบบหลักโดยเลือกผู้ดูแลระบบ',
        'shop' => 'จัดการงานของร้านและบัญชีพนักงาน เข้าผ่านหน้าเข้าสู่ระบบหลักโดยเลือกร้านค้า',
        'employee' => 'เข้าผ่านหน้าเข้าสู่ระบบพนักงานและใช้งานเมนูที่เปิดให้พนักงาน',
    ];
    $from = request()->query('from');
    $listFilters = is_array($from)
        ? array_filter(\Illuminate\Support\Arr::only($from, ['q', 'account', 'status', 'created', 'page']), 'is_string')
        : [];
    $listPath = route('back-office.accounts.index', absolute: false);
    $backUrl = route('back-office.accounts.index', $listFilters);
    $profileFields = ['name' => 'account-name', 'email' => 'account-email', 'back_office_role' => 'account-role'];
    $hasProfileErrors = $errors->hasAny(array_keys($profileFields));
@endphp

<x-back-office-workspace title="แก้ไขบัญชี">
    <x-slot:head>
        <link rel="stylesheet" href="{{ asset('css/back-office-accounts.css') }}">
        <script src="{{ asset('js/back-office-accounts.js') }}" defer></script>
    </x-slot:head>

    <div class="account-ui accounts-page">
        <header class="accounts-heading accounts-edit-heading">
            <a class="accounts-button accounts-button--quiet accounts-back" href="{{ $backUrl }}" data-account-back="{{ $listPath }}">
                <x-back-office-icon name="arrow-right" />
                กลับไปรายชื่อบัญชี
            </a>
            <h1>แก้ไขบัญชี</h1>
            <div class="accounts-edit-identity">
                <p>{{ $account->name }}</p>
                @include('back-office.accounts.status', ['account' => $account])
                @if ($canActivate || (! $isOwnAccount && ! $isSuspended))
                    <a class="accounts-button accounts-button--quiet accounts-access-link" href="#account-access">จัดการสถานะ</a>
                @endif
            </div>
        </header>

        @if (session('account_status'))
            <p class="accounts-feedback accounts-feedback--success" role="status" tabindex="-1" data-account-feedback data-account-saved>{{ session('account_status') }}</p>
        @endif

        <div class="accounts-edit-layout">
            <section class="accounts-panel accounts-section" aria-labelledby="account-profile">
                <h2 id="account-profile">ข้อมูลบัญชี</h2>

                @if ($hasProfileErrors)
                    <div class="accounts-feedback accounts-feedback--error" tabindex="-1" role="group" aria-labelledby="account-error-title" data-account-feedback>
                        <h3 id="account-error-title">ตรวจสอบข้อมูลก่อนบันทึกอีกครั้ง</h3>
                        <ul>
                            @foreach ($profileFields as $key => $target)
                                @error($key)
                                    <li><a href="#{{ $target }}">{{ $message }}</a></li>
                                @enderror
                            @endforeach
                        </ul>
                    </div>
                @endif

                <form action="{{ route('back-office.accounts.update', $account) }}" method="post" class="accounts-profile" data-account-form>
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
                        @if ($account->username === null)
                            <label for="account-email">อีเมลที่ใช้เข้าสู่ระบบ</label>
                            <input id="account-email" name="email" type="email" value="{{ is_string($email) ? $email : $account->email }}" maxlength="255" required @error('email') aria-invalid="true" aria-describedby="account-email-error" @enderror>
                        @else
                            <strong>ชื่อผู้ใช้</strong>
                            <p id="account-email" class="accounts-identifier" tabindex="-1">{{ $account->username }}</p>
                        @endif
                        @error('email')
                            <p class="accounts-error" id="account-email-error">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="accounts-role-section">
                        <div class="accounts-role-current">
                            <h3 id="account-role-label">สิทธิ์ปัจจุบัน</h3>
                            <span class="accounts-role">{{ $currentRole->label() }}</span>
                        </div>
                        @if ($canChangeRole)
                            <div class="accounts-field">
                                <label for="account-role">สิทธิ์หลังบันทึก</label>
                                <select id="account-role" name="back_office_role" data-current-role="{{ $currentRole->value }}"
                                    aria-describedby="account-role-impact{{ $errors->has('back_office_role') ? ' account-role-error' : '' }}" @error('back_office_role') aria-invalid="true" @enderror>
                                    @foreach ($roles as $role)
                                        <option value="{{ $role->value }}" data-role-impact="{{ $roleDescriptions[$role->value] }}" @selected($selectedRole === $role)>{{ $role->label() }}</option>
                                    @endforeach
                                </select>
                                <p class="accounts-hint" id="account-role-impact" aria-live="polite" hidden>{{ $roleDescriptions[$selectedRole->value] }}</p>
                                <noscript>
                                    <dl class="accounts-role-guide">
                                        @foreach ($roles as $role)
                                            <dt>{{ $role->label() }}</dt><dd>{{ $roleDescriptions[$role->value] }}</dd>
                                        @endforeach
                                    </dl>
                                </noscript>
                                <p class="accounts-warning" data-role-warning @if ($selectedRole === $currentRole) hidden @endif>บัญชีนี้จะได้รับสิทธิ์ที่เลือกเมื่อกดบันทึก</p>
                            </div>
                        @else
                            <p id="account-role" class="accounts-hint" tabindex="-1">
                                @if ($account->username !== null)
                                    บัญชีที่ใช้ชื่อผู้ใช้เข้าสู่ระบบผ่านหน้าพนักงาน
                                @elseif ($isOwnAccount)
                                    คุณแก้ชื่อและอีเมลของบัญชีตัวเองได้ สิทธิ์ปัจจุบันจะคงเดิม
                                @else
                                    การเปลี่ยนสิทธิ์ทำได้โดยผู้ดูแลระบบ
                                @endif
                            </p>
                        @endif
                        @error('back_office_role')
                            <p class="accounts-error" id="account-role-error">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="accounts-actions">
                        <button class="accounts-button accounts-button--primary" type="submit" data-save-account data-pending-text="กำลังบันทึก…">{{ $canChangeRole && $selectedRole !== $currentRole ? 'บันทึกข้อมูลและเปลี่ยนสิทธิ์' : 'บันทึกข้อมูล' }}</button>
                        <a class="accounts-button accounts-button--quiet" href="{{ $backUrl }}" data-account-back="{{ $listPath }}">ยกเลิก</a>
                    </div>
                </form>
            </section>

            <aside class="accounts-panel accounts-section" aria-labelledby="account-access">
                <h2 id="account-access" tabindex="-1">การเข้าใช้งาน</h2>

                @if ($isSuspended)
                    <p class="accounts-hint">ระงับเมื่อ <time datetime="{{ $account->back_office_suspended_at->toIso8601String() }}">{{ $account->back_office_suspended_at->tz('Asia/Bangkok')->locale('th')->translatedFormat('j M Y H:i') }} น.</time></p>
                @elseif ($account->must_change_password)
                    <p class="accounts-hint">บัญชีนี้ต้องตั้งรหัสผ่านใหม่ก่อนเข้าถึงเมนูหลังร้าน</p>
                @endif

                @error('suspend')
                    <p class="accounts-feedback accounts-feedback--error" role="alert" tabindex="-1" data-account-feedback>{{ $message }}</p>
                @enderror

                @if ($isOwnAccount)
                    <p class="accounts-hint">คุณระงับบัญชีตัวเองไม่ได้</p>
                @elseif ($canActivate)
                    <form action="{{ route('back-office.accounts.activate', $account) }}" method="post" class="accounts-profile" data-account-form>
                        @csrf
                        @method('PATCH')
                        <p class="accounts-hint">เมื่อเปิดใช้งาน พนักงานจะเข้าสู่ระบบใหม่ด้วยข้อมูลเดิมได้</p>
                        <div class="accounts-actions">
                            <button class="accounts-button accounts-button--primary" type="submit" data-pending-text="กำลังเปิดใช้งาน…">เปิดใช้งาน</button>
                        </div>
                    </form>
                @elseif (! $isSuspended)
                    <div class="accounts-suspend">
                        <h3>ระงับการใช้งาน</h3>
                        <p>บัญชีนี้จะถูกออกจากระบบทันทีและเข้าใช้งานอีกไม่ได้ ประวัติการใช้งานจะยังอยู่</p>
                        <details data-suspend-details @if ($errors->has('suspend')) open @endif>
                            <summary class="accounts-button accounts-button--caution">ระงับบัญชี…</summary>
                            <form action="{{ route('back-office.accounts.suspend', $account) }}" method="post" data-account-form class="accounts-suspend-confirm">
                                @csrf
                                @method('PATCH')
                                <p>ยืนยันการระงับ <strong>{{ $account->name }}</strong>@if (($account->username ?? $account->email) !== $account->name) ({{ $account->username ?? $account->email }})@endif</p>
                                <div class="accounts-actions">
                                    <button type="button" class="accounts-button accounts-button--quiet" data-cancel-suspend hidden>ยกเลิกการระงับ</button>
                                    <button class="accounts-button accounts-button--primary" type="submit" data-pending-text="กำลังระงับ…">ยืนยันการระงับ</button>
                                </div>
                            </form>
                        </details>
                    </div>
                @endif
            </aside>
        </div>
        <p class="accounts-sr-only" role="status" data-account-progress></p>
    </div>
</x-back-office-workspace>
