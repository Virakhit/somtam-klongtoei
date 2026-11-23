<x-back-office-workspace title="ตั้งค่าร้าน">
    <x-slot:head>
        <link rel="stylesheet" href="{{ asset('css/back-office-settings.css') }}">
    </x-slot:head>

    <header class="workspace-heading">
        <div>
            <h1>ตั้งค่าร้าน</h1>
            <p>แก้ไขชื่อร้านและข้อมูลที่ลูกค้าเห็นในหน้าสั่งอาหารผ่าน QR</p>
        </div>
    </header>

    @if (session('status'))
        <p class="shop-settings-notice" role="status">{{ session('status') }}</p>
    @endif

    <section class="workspace-panel shop-settings-panel" aria-labelledby="shop-settings-heading">
        <header class="workspace-panel__header">
            <h2 id="shop-settings-heading">ข้อมูลร้าน</h2>
        </header>

        <form class="shop-settings-form" method="post" action="{{ route('back-office.settings.update') }}">
            @csrf
            @method('PUT')

            @foreach ([
                ['name', 'ชื่อร้าน', 'text', 'organization', 100],
                ['phone', 'เบอร์โทรร้าน', 'tel', 'tel', 30],
                ['address', 'ที่อยู่ร้าน', 'textarea', 'street-address', 500],
                ['opening_hours', 'เวลาเปิดบริการ', 'textarea', null, 255],
            ] as [$field, $label, $type, $autocomplete, $max])
                @php
                    $id = 'shop-'.$field;
                    $value = old($field, $field === 'name' ? $shopProfile->displayName() : $shopProfile->{$field});
                    $value = is_string($value) ? $value : '';
                    $error = $errors->first($field);
                @endphp
                <div class="shop-settings-field">
                    <label for="{{ $id }}">{{ $label }} @if ($field !== 'name') <span>(ไม่บังคับ)</span> @endif</label>
                    @if ($type === 'textarea')
                        <textarea id="{{ $id }}" name="{{ $field }}" rows="3" maxlength="{{ $max }}"
                            @if ($autocomplete) autocomplete="{{ $autocomplete }}" @endif
                            @if ($error) aria-invalid="true" aria-describedby="{{ $id }}-error" @endif>{{ "\n" }}{{ $value }}</textarea>
                    @else
                        <input id="{{ $id }}" name="{{ $field }}" type="{{ $type }}" value="{{ $value }}"
                            autocomplete="{{ $autocomplete }}" maxlength="{{ $max }}"
                            @required($field === 'name')
                            @if ($error) aria-invalid="true" aria-describedby="{{ $id }}-error" @endif>
                    @endif
                    @if ($error)
                        <p class="shop-settings-error" id="{{ $id }}-error">{{ $error }}</p>
                    @endif
                </div>
            @endforeach

            <div>
                <button class="workspace-control shop-settings-save" type="submit">บันทึกการตั้งค่า</button>
            </div>
        </form>
    </section>
</x-back-office-workspace>
