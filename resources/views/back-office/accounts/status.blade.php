@if ($account->isBackOfficeSuspended())
    <span class="accounts-state accounts-state--suspended">ระงับแล้ว</span>
@elseif ($account->must_change_password)
    <span class="accounts-state accounts-state--setup">รอตั้งรหัสผ่าน</span>
@else
    <span class="accounts-state accounts-state--active">ใช้งานได้</span>
@endif
