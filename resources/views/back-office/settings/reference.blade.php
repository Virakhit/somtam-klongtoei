@php
    $contacts = ['phone', 'address', 'opening_hours'];
    $hasContacts = collect($contacts)->contains(fn ($field) => trim($values[$field]) !== '');
    $previewName = trim($values['name']);
    $emptyName = 'ยังไม่ได้ระบุชื่อร้าน';
@endphp

<aside class="shop-settings-reference" aria-label="ตรวจข้อมูลร้าน">
    <section class="shop-settings-panel shop-settings-section" aria-labelledby="shop-settings-preview">
        <h3 id="shop-settings-preview">ตัวอย่างหน้าสั่งอาหาร</h3>
        <div class="shop-settings-preview">
            <div class="shop-settings-preview-brand">
                <img src="{{ asset('images/somtam-jim-jum-mark.webp') }}" alt="โลโก้ร้าน" width="52" height="52">
                <strong data-settings-preview="name" data-empty-name="{{ $emptyName }}">{{ $previewName === '' ? $emptyName : $previewName }}</strong>
            </div>
            <p class="shop-settings-preview-empty" data-settings-preview-empty @if ($hasContacts) hidden @endif>
                เมื่อกรอกเบอร์โทร ที่อยู่ หรือเวลาเปิด ลูกค้าจะเห็นข้อมูลในส่วน “ข้อมูลร้าน”
            </p>
            <dl class="shop-settings-preview-contacts" data-settings-preview-contacts @unless ($hasContacts) hidden @endunless>
                @foreach ($contacts as $field)
                    <div @if (trim($values[$field]) === '') hidden @endif>
                        <dt>{{ $fields[$field]['label'] }}</dt>
                        <dd data-settings-preview="{{ $field }}">{{ trim($values[$field]) }}</dd>
                    </div>
                @endforeach
            </dl>
        </div>
    </section>

</aside>
