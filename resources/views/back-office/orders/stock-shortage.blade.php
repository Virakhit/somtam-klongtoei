@if ($shortages)
    <div @class(['workspace-feedback', 'workspace-feedback--error' => $automaticStockPause, 'workspace-feedback--attention' => ! $automaticStockPause])>
        <strong>{{ $automaticStockPause ? 'พักรับงานจนกว่าวัตถุดิบจะพอ' : 'ตรวจวัตถุดิบจริงก่อนรับงาน' }}</strong>
        <ul>
            @foreach ($shortages as $shortage)
                <li>{{ $shortage }}</li>
            @endforeach
        </ul>
    </div>
@endif
