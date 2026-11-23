@inject('highlights', 'App\Services\Ordering\CustomerMenuHighlights')
@php
    $bestSellers = $highlights->bestSellersToday();
    $promotions = $highlights->promotionNotices();
@endphp

@if ($bestSellers->isNotEmpty())
    <section aria-labelledby="so-best-sellers" class="mt-3 rounded-card bg-category p-card-inset text-on-category">
        <h2 id="so-best-sellers" class="font-bold">เมนูขายดีวันนี้</h2>
        <ol class="mt-1 flex list-decimal flex-wrap gap-x-6 gap-y-1 pl-5">
            @foreach ($bestSellers as $name)
                <li>{{ $name }}</li>
            @endforeach
        </ol>
    </section>
@endif

@if ($promotions->isNotEmpty())
    <section aria-labelledby="so-promotion-notices" class="mt-3 rounded-card border-l-4 border-accent bg-surface p-card-inset">
        <h2 id="so-promotion-notices" class="font-bold">โปรโมชันตอนนี้</h2>
        <ul class="mt-1 space-y-2">
            @foreach ($promotions as $promotion)
                <li>
                    <strong>{{ $promotion->name }}</strong>
                    <p>ลด {{ number_format($promotion->discount_value / 100, 2) }} {{ $promotion->discount_type->unit() }}
                        @if ($promotion->minimum_subtotal_satang > 0)
                            เมื่อสั่งครบ {{ number_format($promotion->minimum_subtotal_satang / 100, 2) }} บาท
                        @endif
                    </p>
                    <small>ถึง <time datetime="{{ $promotion->ends_at->toAtomString() }}">{{ $promotion->ends_at->tz(\App\Models\Promotion::TIMEZONE)->format('d/m/Y H:i') }}</time> น.</small>
                </li>
            @endforeach
        </ul>
    </section>
@endif
