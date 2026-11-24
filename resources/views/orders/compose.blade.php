<x-dynamic-component :component="$returnUrl ? 'back-office-workspace' : 'back-office-layout'" :title="$title">
    <x-slot:head>
        <link rel="stylesheet" href="{{ asset('css/orders.css') }}">
        <script src="{{ asset('js/orders.js') }}" defer></script>
    </x-slot:head>

    @if ($returnUrl)
        @include('orders.mobile-pos')
    @else
    <div class="orders-page orders-compose orders-compose--customer" data-order-compose>
        <header class="orders-heading orders-split">
            <div>
                @if ($returnUrl)
                    <a class="orders-back" href="{{ $returnUrl }}">กลับหน้าออเดอร์</a>
                @else
                    <div class="orders-brand">
                        <img src="{{ asset('images/somtam-jim-jum-mark.webp') }}" alt="" width="44" height="44">
                        <strong>{{ $shopProfile->displayName() }}</strong>
                    </div>
                @endif
                <h1>{{ $title }}</h1>
                <p class="orders-muted">{{ $tableSession->table->name }} · รอบ #{{ $tableSession->id }}</p>
            </div>
            @if ($menu->isNotEmpty())
                <a class="orders-button orders-button--secondary orders-cart-link" href="#order-cart">
                    <span>ตะกร้า (<span data-cart-count>0</span>)</span>
                </a>
            @endif
        </header>

        @if (session('order_notice'))
            <p class="orders-notice orders-notice--success" role="status">{{ session('order_notice') }}</p>
        @endif

        <noscript><p class="orders-notice orders-notice--error">เปิด JavaScript ในเบราว์เซอร์เพื่อเลือกอาหารและส่งออเดอร์</p></noscript>

        <div class="orders-compose-grid">
            <section class="orders-catalog" aria-labelledby="order-menu-title">
                <h2 id="order-menu-title">เมนูอาหาร</h2>
                @forelse ($menu as $item)
                    @php
                        $spice = $item->options->where('type', \App\Models\MenuOption::SPICE);
                        $addons = $item->options->where('type', \App\Models\MenuOption::ADDON);
                    @endphp
                    <form class="orders-panel orders-menu-item" data-menu-item="{{ $item->id }}" data-base-price="{{ $item->price_satang }}">
                        @if ($imageUrl = $item->imageUrl())
                            <img class="orders-menu-image" src="{{ $imageUrl }}" alt="" loading="lazy" decoding="async">
                        @endif
                        <header class="orders-split">
                            <h3 data-menu-name>{{ $item->name }}</h3>
                            <strong class="orders-price">฿{{ number_format($item->price_satang / 100, 2) }}</strong>
                        </header>
                        @if ($item->description)
                            <p class="orders-muted">{{ $item->description }}</p>
                        @endif
                        @if ($spice->isNotEmpty())
                            <label class="orders-field">
                                <span>ระดับความเผ็ด</span>
                                <select name="spice" required>
                                    <option value="">เลือกระดับความเผ็ด</option>
                                    @foreach ($spice as $option)
                                        <option value="{{ $option->id }}" data-option-name="{{ $option->name }}" data-option-price="{{ $option->price_delta_satang }}">
                                            {{ $option->name }} @if ($option->price_delta_satang) (+฿{{ number_format($option->price_delta_satang / 100, 2) }}) @endif
                                        </option>
                                    @endforeach
                                </select>
                            </label>
                        @endif
                        @if ($addons->isNotEmpty())
                            <fieldset class="orders-addons">
                                <legend>เพิ่มพิเศษ</legend>
                                @foreach ($addons as $option)
                                    <label>
                                        <input type="checkbox" name="addon" value="{{ $option->id }}" data-option-name="{{ $option->name }}" data-option-price="{{ $option->price_delta_satang }}">
                                        {{ $option->name }} @if ($option->price_delta_satang) (+฿{{ number_format($option->price_delta_satang / 100, 2) }}) @endif
                                    </label>
                                @endforeach
                            </fieldset>
                        @endif
                        <button class="orders-button orders-button--secondary orders-add" disabled>เพิ่มลงตะกร้า</button>
                    </form>
                @empty
                    <p class="orders-panel orders-empty">ขณะนี้ยังไม่มีเมนูที่เปิดขาย</p>
                @endforelse
            </section>

            @if ($menu->isNotEmpty())
                <form class="orders-panel orders-cart" id="order-cart" data-order-cart method="post" action="{{ $submitUrl }}">
                    @csrf
                    <input type="hidden" name="request_id" value="{{ $requestId }}">
                    <h2>ตะกร้าอาหาร</h2>
                    <p class="orders-muted" data-cart-empty>ยังไม่ได้เลือกอาหาร</p>
                    <ul class="orders-cart-lines" data-cart-lines></ul>
                    <p class="orders-split orders-subtotal">
                        <span>ยอดโดยประมาณ</span>
                        <strong data-cart-total>฿0.00</strong>
                    </p>
                    <p class="orders-notice orders-notice--error" data-cart-error role="alert" tabindex="-1" hidden></p>
                    <p class="orders-notice orders-notice--success" data-cart-success role="status" tabindex="-1" hidden></p>
                    <button class="orders-button orders-button--primary" data-send-order disabled>ส่งออเดอร์</button>
                    <a class="orders-button orders-button--secondary" data-order-continue href="{{ $returnUrl ?? url()->current() }}" hidden>
                        {{ $returnUrl ? 'กลับหน้าออเดอร์' : 'สั่งเพิ่ม' }}
                    </a>
                </form>

                <template data-cart-line>
                    <li class="orders-cart-line">
                        <div class="orders-split">
                            <strong data-line-name></strong>
                            <span data-line-total></span>
                        </div>
                        <small class="orders-muted" data-line-options></small>
                        <div class="orders-split">
                            <label class="orders-field orders-cart-quantity">
                                <span>จำนวน</span>
                                <input type="number" min="1" max="99" step="1" inputmode="numeric" required>
                            </label>
                            <button class="orders-button orders-button--danger" type="button" data-remove-line>นำออก</button>
                        </div>
                    </li>
                </template>
            @endif
        </div>

        @if (! $returnUrl && ($shopProfile->phone || $shopProfile->address || $shopProfile->opening_hours))
            <details class="orders-shop-info">
                <summary>ข้อมูลร้าน</summary>
                <dl>
                    @if ($shopProfile->phone)
                        <dt>เบอร์โทรร้าน</dt>
                        <dd><a href="{{ $shopProfile->phoneUri() }}">{{ $shopProfile->phone }}</a></dd>
                    @endif
                    @if ($shopProfile->address)
                        <dt>ที่อยู่ร้าน</dt>
                        <dd>{{ $shopProfile->address }}</dd>
                    @endif
                    @if ($shopProfile->opening_hours)
                        <dt>เวลาเปิดบริการ</dt>
                        <dd>{{ $shopProfile->opening_hours }}</dd>
                    @endif
                </dl>
            </details>
        @endif
    </div>
    @endif
</x-dynamic-component>
