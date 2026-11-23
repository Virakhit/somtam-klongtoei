@if ($orders->isEmpty())
    <p class="so-empty">คุณยังไม่มีออเดอร์ในรอบนี้</p>
@else
    @if ($orders->count() > 30)
        <p class="so-muted">แสดง 30 ออเดอร์ล่าสุดของคุณ</p>
    @endif
    <ol class="so-history">
        @foreach ($orders->take(30) as $order)
            <li class="so-history-order">
                <div class="so-history-heading">
                    <h2>ออเดอร์ #{{ $order->id }}</h2>
                    <time datetime="{{ $order->created_at->toIso8601String() }}">
                        {{ $order->created_at->copy()->timezone('Asia/Bangkok')->format('H:i') }}
                    </time>
                    <strong class="so-order-status" data-status="{{ $order->status->value }}">{{ $order->status->label() }}</strong>
                </div>
                <ul>
                    @foreach ($order->items as $item)
                        <li>
                            <span>{{ $item->quantity }} × {{ $item->menu_item_name }}
                                @if ($item->options_snapshot)
                                    <small>{{ collect($item->options_snapshot)->pluck('name')->implode(' · ') }}</small>
                                @endif
                            </span>
                            <span>฿{{ number_format($item->line_total_satang / 100, 2) }}</span>
                        </li>
                    @endforeach
                </ul>
                <p class="so-order-total"><span>ยอดออเดอร์</span><strong>฿{{ number_format($order->total_satang / 100, 2) }}</strong></p>
                @if ($order->customer_user_id === null && (auth()->guest() || auth()->user()->can('access-customer-account')))
                    <form method="post" action="{{ route('ordering.orders.claim', [request()->route('token'), $order]) }}">
                        @csrf
                        <button type="submit" class="so-link">ผูกออเดอร์นี้กับบัญชี</button>
                    </form>
                @endif
            </li>
        @endforeach
    </ol>
@endif
