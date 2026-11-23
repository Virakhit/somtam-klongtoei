@php
    $categoryFirst = $categories->keys()->contains(fn ($category) => (string) $category !== '');
@endphp

<x-back-office-layout title="สั่งอาหาร" body-class="self-order-body">
    <x-slot:head>
        @vite('resources/css/app.css')
        <script src="{{ asset('js/self-order.js') }}" defer></script>
    </x-slot:head>

    <main class="self-order" data-self-order data-category-first="{{ $categoryFirst ? 'true' : 'false' }}"
        data-round="{{ $tableSession->id }}" data-attempt-scope="{{ $attemptScope }}" data-orders-url="{{ $ordersUrl }}">
        <header class="so-masthead">
            <div class="so-wrap so-masthead-inner">
                <div class="so-identity">
                    <img src="{{ asset('images/somtam-jim-jum-mark.webp') }}" alt="" width="52" height="52">
                    <strong>{{ $shopProfile->displayName() }}</strong>
                </div>
                <span class="so-table"><x-back-office-icon name="table" /> {{ $tableSession->table->name }}</span>
            </div>
        </header>

        <div class="so-wrap">
            <nav class="so-navigation" aria-label="หน้าสั่งอาหาร">
                <button type="button" data-view="menu" aria-controls="so-menu" aria-pressed="true"><x-back-office-icon name="cutlery" /> เมนู</button>
                <button type="button" data-view="orders" aria-controls="so-orders" aria-pressed="false"><x-back-office-icon name="receipt" /> ออเดอร์</button>
                <a href="{{ $paymentUrl }}"><x-back-office-icon name="wallet" /> ชำระเงิน</a>
            </nav>

            <p class="so-feedback" role="status" tabindex="-1" data-feedback @if (!session('order_notice')) hidden @endif>{{ session('order_notice') }}</p>
            <p class="so-error" role="alert" data-closed hidden>รอบโต๊ะนี้ปิดแล้ว กรุณาขอ QR ของรอบปัจจุบันจากพนักงาน</p>
            <noscript><p class="so-error">เปิด JavaScript ในเบราว์เซอร์เพื่อเลือกอาหารและส่งออเดอร์</p></noscript>

            <section id="so-menu" data-panel="menu" aria-labelledby="so-menu-title">
                @if ($menu->isNotEmpty())
                    <div class="so-filters">
                        <label>
                            <span class="sr-only">ค้นหาเมนู</span>
                            <input type="search" data-search placeholder="ค้นหาเมนูอาหาร" autocomplete="off">
                        </label>
                        <div class="so-category-switcher" data-switcher aria-label="กรองหมวดอาหาร" hidden>
                            <button type="button" data-category="all" aria-pressed="false">ทั้งหมด</button>
                            @foreach ($categories as $name => $items)
                                <button type="button" data-category="{{ $loop->index }}" aria-pressed="false">{{ (string) $name === '' ? 'อื่น ๆ' : $name }}</button>
                            @endforeach
                        </div>
                    </div>
                @endif

                @includeWhen(auth()->user()?->back_office_role === null, 'ordering.menu-highlights')

                <div class="so-section-heading">
                    <div>
                        <button class="so-back" type="button" data-category="home" hidden>‹ หมวดอาหาร</button>
                        <h1 id="so-menu-title" tabindex="-1" data-menu-heading>{{ $categoryFirst ? 'เลือกหมวดอาหาร' : 'เมนูอาหาร' }}</h1>
                    </div>
                    <button class="so-link" type="button" data-category="all" @if (! $categoryFirst) hidden @endif>ดูเมนูทั้งหมด</button>
                </div>

                @include('ordering.reviews.menu-link')

                @if ($categoryFirst)
                    <div class="so-category-grid" data-categories>
                        @foreach ($categories as $name => $items)
                            @php($cover = $items->first(fn ($item) => $item->image_path !== null)?->imageUrl())
                            <button class="so-category-card" type="button" data-category="{{ $loop->index }}">
                                @if ($cover)
                                    <img src="{{ $cover }}" alt="" loading="lazy" decoding="async">
                                @else
                                    <span class="so-category-art"><x-back-office-icon name="cutlery" /></span>
                                @endif
                                <span class="so-category-caption">
                                    <strong data-category-name>{{ (string) $name === '' ? 'อื่น ๆ' : $name }}</strong>
                                    <small>{{ $items->count() }} เมนู</small>
                                </span>
                            </button>
                        @endforeach
                    </div>
                @endif

                <div class="so-product-grid" data-products @if ($categoryFirst) hidden @endif>
                    @foreach ($categories as $items)
                        @foreach ($items as $item)
                            @include('ordering.self-order-product', ['item' => $item, 'categoryIndex' => $loop->parent->index])
                        @endforeach
                    @endforeach
                </div>
                @if ($menu->isEmpty())
                    <p class="so-empty">ขณะนี้ยังไม่มีเมนูที่เปิดขาย</p>
                @else
                    <p class="so-empty" data-no-results hidden>ไม่พบเมนูที่ค้นหา ลองใช้ชื่อเมนูอื่น</p>
                @endif
            </section>

            <section id="so-orders" data-panel="orders" aria-labelledby="so-orders-title" hidden>
                <div class="so-section-heading">
                    <h1 id="so-orders-title" tabindex="-1">ออเดอร์ของคุณ</h1>
                    <button class="so-link" type="button" data-refresh>อัปเดตสถานะ</button>
                </div>
                <p class="so-error" role="status" data-history-error hidden></p>
                <div data-history aria-busy="false"></div>
            </section>

            @if ($shopProfile->phone || $shopProfile->address || $shopProfile->opening_hours)
                <details class="so-shop">
                    <summary>ข้อมูลร้าน</summary>
                    <dl>
                        @if ($shopProfile->phone)
                            <dt>เบอร์โทรร้าน</dt><dd><a href="{{ $shopProfile->phoneUri() }}">{{ $shopProfile->phone }}</a></dd>
                        @endif
                        @if ($shopProfile->address)
                            <dt>ที่อยู่ร้าน</dt><dd>{{ $shopProfile->address }}</dd>
                        @endif
                        @if ($shopProfile->opening_hours)
                            <dt>เวลาเปิดบริการ</dt><dd>{{ $shopProfile->opening_hours }}</dd>
                        @endif
                    </dl>
                </details>
            @endif
        </div>

        <button class="so-floating-cart" type="button" data-open-cart aria-haspopup="dialog" hidden>
            <span class="so-cart-count" data-cart-count>0</span>
            <span>ตะกร้า <strong data-cart-preview>฿0</strong></span>
        </button>

        <dialog class="so-dialog so-product-dialog" data-product-dialog aria-labelledby="so-product-title">
            <form data-product-form>
                <div class="so-sheet-body" data-product-body></div>
                <button class="so-close" type="button" data-close-dialog aria-label="ปิดรายละเอียด">×</button>
                <p class="so-error so-sheet-error" role="alert" data-product-error hidden></p>
                <div class="so-sheet-footer">
                    <div class="so-stepper">
                        <button type="button" data-product-quantity="-1" aria-label="ลดจำนวน">−</button>
                        <output data-product-count aria-label="จำนวน">1</output>
                        <button type="button" data-product-quantity="1" aria-label="เพิ่มจำนวน">+</button>
                    </div>
                    <button class="so-primary" type="submit"><span data-product-action>เพิ่มลงตะกร้า</span><strong data-product-total></strong></button>
                </div>
            </form>
        </dialog>

        <dialog class="so-dialog so-cart-dialog" data-cart-dialog aria-labelledby="so-cart-title">
            <form method="post" action="{{ $submitUrl }}" data-cart-form>
                @csrf
                <input type="hidden" name="request_id" value="{{ $requestId }}">
                <header class="so-cart-header">
                    <h2 id="so-cart-title">ตะกร้าอาหาร</h2>
                    <button class="so-close" type="button" data-close-dialog aria-label="ปิดตะกร้า">×</button>
                </header>
                <div class="so-sheet-body">
                    <p class="so-empty" data-cart-empty>ยังไม่ได้เลือกอาหาร</p>
                    <ul class="so-cart-lines" data-cart-lines></ul>
                </div>
                <p class="so-error so-sheet-error" role="alert" tabindex="-1" data-cart-error hidden></p>
                <div class="so-cart-footer">
                    <div class="so-cart-summary"><span>ยอดโดยประมาณ</span><strong data-cart-total>฿0</strong></div>
                    <button class="so-primary" type="submit" data-submit disabled>ส่งออเดอร์</button>
                </div>
            </form>
        </dialog>

        <template data-cart-line>
            <li class="so-cart-line">
                <div class="so-cart-line-info">
                    <strong data-line-name></strong>
                    <span data-line-options></span>
                    <button class="so-link" type="button" data-edit-line>แก้ไข</button>
                </div>
                <div class="so-cart-line-quantity">
                    <strong data-line-total></strong>
                    <div class="so-stepper">
                        <button type="button" data-line-quantity="-1">−</button>
                        <output data-line-count></output>
                        <button type="button" data-line-quantity="1">+</button>
                    </div>
                </div>
            </li>
        </template>
    </main>
</x-back-office-layout>
