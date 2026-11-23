@foreach ($lanes as $lane)
    @php($status = $lane['status'])
    <section class="kitchen-lane" data-lane="{{ $status->value }}" aria-labelledby="kitchen-{{ $status->value }}">
        <header class="kitchen-lane-heading">
            <h2 id="kitchen-{{ $status->value }}" tabindex="-1">{{ $status->label() }}</h2>
            <span class="kitchen-count" aria-label="{{ $lane['orders']->count() }} ออเดอร์">{{ $lane['orders']->count() }}</span>
        </header>

        <div class="kitchen-tickets">
            @forelse ($lane['orders'] as $order)
                <article class="kitchen-ticket" id="kitchen-order-{{ $order->id }}" data-order-id="{{ $order->id }}"
                    data-status="{{ $status->value }}" data-update-url="{{ route('back-office.orders.update', $order) }}"
                    aria-labelledby="kitchen-order-title-{{ $order->id }}">
                    <header class="kitchen-ticket-heading">
                        <div class="kitchen-ticket-meta">
                            <span>ออเดอร์ #{{ $order->id }}</span>
                            <span>{{ $order->source->label() }}</span>
                        </div>
                        <h3 id="kitchen-order-title-{{ $order->id }}">{{ $order->tableSession->table->name }}</h3>
                        <div class="kitchen-ticket-meta">
                            <span>รอบโต๊ะ #{{ $order->table_session_id }}</span>
                            <time datetime="{{ $order->created_at->toIso8601String() }}">{{ $order->created_at->timezone('Asia/Bangkok')->format('d/m H:i') }} น.</time>
                        </div>
                    </header>

                    <ul class="kitchen-items" role="list">
                        @foreach ($order->items as $item)
                            <li>
                                <span class="kitchen-quantity" aria-label="จำนวน {{ $item->quantity }}">×{{ $item->quantity }}</span>
                                <div>
                                    <strong>{{ $item->menu_item_name }}</strong>
                                    @foreach ($item->options_snapshot ?? [] as $option)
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
                        <button type="button" data-next-status="{{ $status->next()->value }}" disabled
                            aria-label="{{ $lane['action'] }} #{{ $order->id }}">{{ $lane['action'] }}</button>
                    </footer>
                </article>
            @empty
                <p class="kitchen-empty">ไม่มีออเดอร์ในคิวนี้</p>
            @endforelse
        </div>
    </section>
@endforeach
