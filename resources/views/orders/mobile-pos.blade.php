@php($categories = $menu->pluck('category')->map(fn ($category) => $category ?: 'อื่น ๆ')->unique()->sort()->values())

<div class="orders-page orders-pos" data-order-compose data-mobile-pos>
    <header class="orders-pos-heading">
        <a class="orders-button orders-button--quiet orders-pos-return" href="{{ $returnUrl }}" data-pos-return>
            <x-back-office-icon name="arrow-right" class="orders-arrow-back" /> กลับหน้าออเดอร์
        </a>
        <div class="orders-pos-heading__row">
            <h1>Mobile POS</h1>
            <div class="orders-pos-context">
                <x-back-office-icon name="table" />
                <div><strong>{{ $tableSession->table->name }}</strong> <small>รอบ #{{ $tableSession->id }}</small></div>
            </div>
        </div>
    </header>

    @if (session('order_notice'))
        <p class="orders-notice orders-notice--success" role="status">{{ session('order_notice') }}</p>
    @endif

    <noscript><p class="orders-notice orders-notice--error">เปิด JavaScript ในเบราว์เซอร์เพื่อเลือกอาหารและส่งออเดอร์</p></noscript>

    <div class="orders-pos-layout">
        <section class="orders-pos-catalog" aria-labelledby="order-menu-title" data-pos-catalog>
            <header>
                <h2 id="order-menu-title">เมนูอาหาร</h2>
                @if ($menu->isNotEmpty())
                    <div class="orders-pos-filter" data-pos-filter hidden>
                        <label class="orders-field orders-pos-search">
                            <span class="orders-sr-only">ค้นหาเมนู</span>
                            <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round">
                                <circle cx="10.5" cy="10.5" r="6"/><path d="m15 15 5 5"/>
                            </svg>
                            <input type="search" autocomplete="off" placeholder="ค้นหาเมนู" data-menu-search>
                        </label>
                        @if ($categories->count() > 1)
                            <fieldset class="orders-pos-categories">
                                <legend class="orders-sr-only">หมวดอาหาร</legend>
                                @foreach (['', ...$categories] as $category)
                                    <label>
                                        <input class="orders-sr-only" type="radio" name="menu-category" value="{{ $category }}" @checked($loop->first)>
                                        <span>{{ $loop->first ? 'ทุกหมวด' : $category }}</span>
                                    </label>
                                @endforeach
                            </fieldset>
                        @endif
                    </div>
                @endif
            </header>

            @if ($menu->isNotEmpty())
                <div class="orders-pos-menu">
                    @foreach ($menu as $item)
                        @include('orders.pos-menu-item')
                    @endforeach
                </div>
                <div class="orders-blank orders-pos-filter-empty" data-menu-empty hidden>
                    <h3>ไม่พบเมนูที่ค้นหา</h3>
                    <button class="orders-button orders-button--secondary" type="button" data-clear-filter>ล้างการค้นหา</button>
                </div>
                <p class="orders-sr-only" role="status" data-menu-count></p>
                <p class="orders-sr-only" role="status" data-add-feedback></p>
            @else
                <div class="orders-blank">
                    <x-back-office-icon name="cutlery" />
                    <h3>ขณะนี้ยังไม่มีเมนูที่เปิดขาย</h3>
                    <p>กลับมาหน้านี้เมื่อเปิดขายเมนูแล้ว</p>
                </div>
            @endif
        </section>

        @if ($menu->isNotEmpty())
            <form class="orders-pos-cart" id="order-cart" data-order-cart method="post" action="{{ $submitUrl }}" aria-labelledby="order-cart-title">
                @csrf
                <input type="hidden" name="request_id" value="{{ $requestId }}">
                <header class="orders-cart-head">
                    <h2 id="order-cart-title" tabindex="-1" data-cart-heading>ทวนรายการ</h2>
                    <small>{{ $tableSession->table->name }} · รอบ #{{ $tableSession->id }}</small>
                </header>
                <button class="orders-button orders-button--quiet orders-review-back" type="button" data-review-back hidden>
                    <x-back-office-icon name="arrow-right" class="orders-arrow-back" /> กลับไปเลือกเมนู
                </button>
                <p class="orders-pos-cart-empty" data-cart-empty>ยังไม่ได้เลือกอาหาร</p>
                <div class="orders-notice orders-notice--error" data-cart-error role="alert" tabindex="-1" hidden>
                    <span data-cart-error-text></span>
                    <ul data-cart-error-links></ul>
                </div>
                <ul class="orders-pos-cart-lines" data-cart-lines aria-label="อาหารที่เลือก"></ul>
                <div class="orders-pos-total">
                    <span data-cart-total-label>ยอดโดยประมาณ</span>
                    <strong data-cart-total>฿0.00</strong>
                </div>
                <p class="orders-notice orders-notice--success" data-cart-success role="status" tabindex="-1" hidden></p>
                <button class="orders-button orders-button--primary" data-send-order disabled>ส่งออเดอร์</button>
                <a class="orders-button orders-button--secondary" data-order-continue href="{{ $returnUrl }}" hidden>กลับหน้าออเดอร์</a>
            </form>

            <div class="orders-pos-dock" data-cart-dock hidden>
                <div>
                    <span><span data-cart-count>0</span> ชิ้น</span>
                    <strong data-cart-total>฿0.00</strong>
                </div>
                <button class="orders-button orders-button--primary" type="button" aria-controls="order-cart" data-review-trigger disabled>
                    ทวนรายการ <x-back-office-icon name="arrow-right" />
                </button>
            </div>

            <template data-cart-line>
                <li class="orders-pos-cart-line">
                    <div class="orders-split">
                        <strong data-line-name></strong>
                        <strong data-line-total></strong>
                    </div>
                    <small class="orders-muted" data-line-options></small>
                    <p class="orders-pos-line-error" data-line-error hidden></p>
                    <div class="orders-split">
                        <div class="orders-stepper">
                            <button type="button" data-quantity-step="-1">
                                <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"><path d="M5 12h14"/></svg>
                            </button>
                            <input type="number" min="1" max="99" step="1" inputmode="numeric" required>
                            <button type="button" data-quantity-step="1"><x-back-office-icon name="plus" /></button>
                        </div>
                        <button class="orders-button orders-button--danger" type="button" data-remove-line>นำออก</button>
                    </div>
                </li>
            </template>
        @endif
    </div>
</div>
