@inject('highlights', 'App\Services\Ordering\CustomerMenuHighlights')
@php
    $bestSellers = $highlights->bestSellerItemsToday();
    $promotions = $highlights->promotionNotices();
    $featured = $bestSellers->map(fn ($bestSeller) => $menu->firstWhere('id', $bestSeller->id))
        ->first(fn ($item) => $item && $menuPhotos->get($item->id));
@endphp

@if ($bestSellers->isNotEmpty() || $promotions->isNotEmpty())
    <aside class="so-highlights" data-highlights aria-label="อาหารแนะนำและโปรโมชัน">
        @if ($bestSellers->isNotEmpty())
            <section class="so-bestsellers" aria-labelledby="so-best-sellers">
                @if ($featured)
                    <img class="so-bestsellers-photo" src="{{ $menuPhotos->get($featured->id) }}" alt="{{ $featured->name }}" width="64" height="64" loading="lazy" decoding="async">
                @endif
                <div>
                    <h2 id="so-best-sellers"><x-back-office-icon name="star" /> เมนูขายดีวันนี้</h2>
                    <ol>
                        @foreach ($bestSellers as $bestSeller)
                            <li>{{ $bestSeller->name }}</li>
                        @endforeach
                    </ol>
                </div>
            </section>
        @endif

        @if ($promotions->isNotEmpty())
            <details class="so-promotions">
                <summary>
                    <x-back-office-icon name="tag" />
                    <span>
                        <strong>โปรโมชันตอนนี้</strong>
                        <small>{{ $promotions->first()->name }} @if ($promotions->count() > 1) และอีก {{ $promotions->count() - 1 }} โปรโมชัน @endif</small>
                    </span>
                    <x-back-office-icon name="chevron" class="so-disclosure-icon" />
                </summary>
                <ul>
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
            </details>
        @endif
    </aside>
@endif
