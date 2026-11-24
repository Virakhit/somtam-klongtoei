@if ($errors->any())
    <div class="customer-feedback customer-feedback--error" role="alert" tabindex="-1" data-customer-error>
        <strong>{{ $errorTitle ?? 'ตรวจสอบข้อมูลแล้วลองอีกครั้ง' }}</strong>
        <ul>
            @foreach ($errors->getMessages() as $field => $messages)
                @foreach ($messages as $message)
                    <li>
                        @if (isset($errorFields[$field]))
                            <a href="#{{ $errorFields[$field] }}">{{ $message }}</a>
                        @else
                            {{ $message }}
                        @endif
                    </li>
                @endforeach
            @endforeach
        </ul>
    </div>
@elseif (session('status'))
    <p class="customer-feedback customer-feedback--success" role="status" tabindex="-1" data-customer-success>{{ session('status') }}</p>
@endif
