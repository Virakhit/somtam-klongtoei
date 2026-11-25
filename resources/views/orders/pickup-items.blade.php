@use('App\Services\Payments\CheckoutQuote')

<ul class="pickup-items" role="list">
    @foreach ($order->items as $item)
        <li>
            <div>
                <strong>{{ $item->menu_item_name }} × {{ $item->quantity }}</strong>
                @if ($item->options_snapshot)
                    <small>{{ implode(' · ', array_column($item->options_snapshot, 'name')) }}</small>
                @endif
            </div>
            <span>{{ CheckoutQuote::baht($item->line_total_satang) }} บาท</span>
        </li>
    @endforeach
</ul>
