@php
    $emptyMessages = [
        'pending' => 'ออเดอร์ใหม่จาก QR, Mobile POS และสั่งกลับบ้านจะแสดงที่นี่',
        'accepted' => 'ยังไม่มีออเดอร์รอเริ่มทำ',
        'preparing' => 'ยังไม่มีออเดอร์ที่กำลังทำ',
        'ready' => 'ยังไม่มีออเดอร์รอเสิร์ฟ',
    ];
@endphp

@foreach ($lanes as $lane)
    @php($status = $lane['status'])
    <section class="kitchen-lane" data-lane="{{ $status->value }}" aria-labelledby="kitchen-{{ $status->value }}">
        <header class="kitchen-lane-heading">
            <h2 id="kitchen-{{ $status->value }}" tabindex="-1">{{ $status->label() }}</h2>
            <span class="kitchen-count"><span data-lane-count>{{ $lane['orders']->count() }}</span> <span class="kitchen-visually-hidden">ออเดอร์</span></span>
        </header>

        <p class="kitchen-empty" data-lane-empty @if ($lane['orders']->isNotEmpty()) hidden @endif>{{ $emptyMessages[$status->value] }}</p>
        <div class="kitchen-tickets" data-lane-tickets>
            @foreach ($lane['orders'] as $order)
                @php($shortages = $stockShortages[$order->id] ?? [])
                <article class="kitchen-ticket" id="kitchen-order-{{ $order->id }}" data-order-id="{{ $order->id }}"
                    data-status="{{ $status->value }}" data-update-url="{{ route('back-office.orders.update', $order) }}"
                    aria-labelledby="kitchen-order-title-{{ $order->id }}">
                    <header class="kitchen-ticket-heading">
                        <div class="kitchen-ticket-lead">
                            <h3 id="kitchen-order-title-{{ $order->id }}" data-table-name>@if ($order->isPickup())กลับบ้าน <span class="kitchen-pickup-number">{{ $order->pickupNumber() }}</span>@else{{ $order->tableSession->table->name }}@endif</h3>
                            <div class="kitchen-wait" data-wait-start="{{ $order->created_at->timestamp }}" hidden>
                                <span>ตั้งแต่สั่ง</span>
                                <strong data-wait></strong>
                            </div>
                        </div>
                        <div class="kitchen-ticket-meta">
                            <span>ออเดอร์ #{{ $order->id }}</span>
                            @unless ($order->isPickup())
                                <span>รอบโต๊ะ #{{ $order->table_session_id }}</span>
                                <span>{{ $order->source->label() }}</span>
                            @endunless
                            <time datetime="{{ $order->created_at->toIso8601String() }}">สั่ง {{ $order->created_at->timezone('Asia/Bangkok')->format('d/m H:i') }} น.</time>
                        </div>
                    </header>

                    <ul class="kitchen-items" role="list">
                        @foreach ($order->items as $item)
                            <li>
                                <span class="kitchen-quantity" aria-label="จำนวน {{ $item->preparationQuantity() }}">×{{ $item->preparationQuantity() }}</span>
                                <div>
                                    <strong>{{ $item->menu_item_name }}</strong>
                                    @foreach (collect($item->options_snapshot ?? [])->sortBy(fn ($option) => ($option['type'] ?? null) !== \App\Models\MenuOption::SPICE) as $option)
                                        <div class="kitchen-option">
                                            @if (($option['type'] ?? null) === \App\Models\MenuOption::ADDON)
                                                เพิ่ม {{ $option['name'] }}
                                            @else
                                                {{ $option['name'] }}
                                            @endif
                                        </div>
                                    @endforeach
                                </div>
                            </li>
                        @endforeach
                    </ul>

                    <footer class="kitchen-ticket-action">
                        @include('back-office.orders.stock-shortage')
                        @if ($order->isPickup() && $status === \App\Enums\OrderStatus::Ready)
                            <a class="kitchen-primary" href="{{ route('back-office.pickups.show', $order) }}">ไปหน้ารับชำระและส่งมอบ</a>
                        @else
                            @php($action = $order->isPickup() && $status === \App\Enums\OrderStatus::Preparing ? 'ทำเสร็จ พร้อมรับ' : $lane['action'])
                            @php($action = $shortages && ! $automaticStockPause ? 'ตรวจของแล้ว · '.$action : $action)
                            <button class="kitchen-primary" type="button" data-next-status="{{ $status->next()->value }}" disabled
                                @if ($shortages && $automaticStockPause) data-stock-blocked @endif
                                @if ($status === \App\Enums\OrderStatus::Ready) aria-haspopup="dialog" @endif
                                aria-label="{{ $action }} #{{ $order->id }}">{{ $action }}</button>
                        @endif
                    </footer>
                </article>
            @endforeach
        </div>
    </section>
@endforeach
