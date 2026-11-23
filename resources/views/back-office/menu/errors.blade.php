<div class="menu-notice menu-notice--error" role="alert" @if ($focusErrors ?? false) tabindex="-1" autofocus @endif>
    <strong>ตรวจสอบข้อมูลก่อนบันทึก</strong>
    <ul>
        @foreach ($errors->all() as $error)
            <li>{{ $error }}</li>
        @endforeach
    </ul>
</div>
