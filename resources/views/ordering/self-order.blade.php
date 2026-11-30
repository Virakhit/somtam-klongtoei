@php
    $pickup = $pickup ?? false;
    $somTamPhoto = asset('images/som-tam-thai.webp');
    $menuPhotos = $menu->mapWithKeys(fn ($item) => [
        $item->id => $item->imageUrl() ?? ($item->name === 'ส้มตำไทย' ? $somTamPhoto : null),
    ]);
    $categoryIndices = $categories->keys()->flip();
    $orderedMenu = $categories->flatten(1)->sortByDesc(fn ($item) => $menuPhotos->get($item->id) !== null);
@endphp

<x-back-office-layout :title="$pickup ? 'สั่งกลับบ้าน' : 'สั่งอาหาร'" customer body-class="self-order-body">
    <x-slot:head>
        @vite('resources/css/app.css')
        @if ($pickup)
            <link rel="stylesheet" href="{{ asset('css/takeaway.css') }}">
        @else
            @include('ordering.service-call-assets')
        @endif
        <script src="{{ asset('js/self-order.js') }}" defer></script>
    </x-slot:head>

    <div class="self-order" data-self-order data-round="{{ $pickup ? 'pickup' : $tableSession->id }}" data-attempt-scope="{{ $attemptScope }}"
        @if ($pickup) data-pickup @endif
        @if ($previousDraftScope) data-previous-draft-scope="{{ $previousDraftScope }}" @endif
        data-orders-url="{{ $ordersUrl }}">
        <x-customer-masthead :table-name="$tableSession->table->name ?? null" />
        @unless ($pickup)
            @include('ordering.self-order-navigation', ['token' => $tableSession->qr_token, 'active' => 'menu'])
        @endunless

        <main class="so-wrap so-page" id="so-main">
            <header class="so-page-heading so-menu-hero">
                <div class="so-menu-hero__copy">
                    <h1>{{ $pickup ? 'สั่งกลับบ้าน' : 'เมนูอาหาร' }}</h1>
                    @if ($pickup)
                        <p>รับและชำระที่ร้าน</p>
                        @if ($ordersUrl)
                            <a class="so-link" href="{{ $ordersUrl }}">ติดตามออเดอร์ล่าสุด <x-back-office-icon name="arrow-right" /></a>
                        @endif
                    @elseif ($menu->isNotEmpty())
                        <p>เลือกสั่งได้ {{ number_format($menu->count()) }} เมนู</p>
                    @endif
                </div>
                @if ($menu->isNotEmpty())
                    <img src="{{ $somTamPhoto }}" alt="" width="768" height="512" fetchpriority="high" decoding="async">
                @endif
            </header>

            @unless ($pickup)
                @guest
                    <details class="so-membership">
                        <summary><x-back-office-icon name="user" /> สมาชิกของร้าน <x-back-office-icon class="so-membership-chevron" name="chevron" /></summary>
                        <div class="so-membership-inner">
                            <div>
                                <strong>สั่งอาหารได้เลย สมัครสมาชิกตามสะดวก</strong>
                                <p>สมัครเพื่อเก็บออเดอร์ไว้ดูย้อนหลังและรีวิวอาหาร</p>
                            </div>
                            <div class="so-membership-actions" data-membership-actions>
                                <a class="so-secondary" href="{{ route('ordering.orders.membership', [$tableSession->qr_token, 'register'], absolute: false) }}">สมัครสมาชิก</a>
                                <a class="so-link" href="{{ route('ordering.orders.membership', [$tableSession->qr_token, 'login'], absolute: false) }}">เข้าสู่ระบบ</a>
                            </div>
                        </div>
                    </details>
                @elsecan('access-customer-account')
                    <div class="so-membership">
                        <a class="so-link" href="{{ route('customer.orders.index', absolute: false) }}"><x-back-office-icon name="user" /> ประวัติออเดอร์สมาชิก</a>
                    </div>
                @endguest
            @endunless

            <p class="so-feedback" role="status" tabindex="-1" data-feedback @if (! session('order_notice')) hidden @endif>{{ session('order_notice') }}</p>
            @unless ($pickup)
                <div class="so-error" data-closed hidden>
                    <p role="alert" tabindex="-1" data-closed-message>รอบโต๊ะนี้ปิดแล้ว กรุณาขอ QR ของรอบปัจจุบันจากพนักงาน</p>
                    <a class="so-link" href="{{ route('ordering.tables.resolve', $tableSession->qr_token, absolute: false) }}">ดูวิธีเปิดเมนูใหม่</a>
                </div>
            @endunless
            <span class="sr-only" role="status" data-cart-announcement></span>
            <noscript><p class="so-error">เปิด JavaScript ในเบราว์เซอร์เพื่อเลือกอาหารและส่งออเดอร์{{ $pickup ? '' : ' หรือแจ้งพนักงานเพื่อสั่งที่โต๊ะ' }}</p></noscript>

            @if ($menu->isNotEmpty())
                <div class="so-filters">
                    <div class="so-menu-search">
                        <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="10.5" cy="10.5" r="6.5"/><path d="m16 16 5 5"/></svg>
                        <label for="so-search" class="sr-only">ค้นหาเมนูอาหาร</label>
                        <input id="so-search" type="search" data-search placeholder="ค้นหาชื่ออาหาร" autocomplete="off">
                    </div>
                    @if ($categories->count() > 1 || $categories->keys()->contains(fn ($category) => (string) $category !== ''))
                        <div class="so-category-switcher" role="group" aria-label="เลือกหมวดอาหาร">
                            <button type="button" data-category="all" aria-pressed="true">ทั้งหมด</button>
                            @foreach ($categories as $name => $items)
                                <button type="button" data-category="{{ $loop->index }}" aria-pressed="false">{{ (string) $name === '' ? 'อื่น ๆ' : $name }}</button>
                            @endforeach
                        </div>
                    @endif
                </div>
            @endif

            @includeWhen(! $pickup && auth()->user()?->back_office_role === null, 'ordering.menu-highlights')

            <section class="so-catalog" aria-labelledby="so-menu-title">
                <header class="so-section-heading">
                    <h2 id="so-menu-title" data-menu-heading tabindex="-1">อาหารทั้งหมด</h2>
                    @includeWhen(! $pickup, 'ordering.reviews.menu-link')
                </header>
                <div class="so-product-grid" data-products>
                    @foreach ($orderedMenu as $item)
                        @include('ordering.self-order-product', ['item' => $item, 'categoryIndex' => $categoryIndices[$item->category ?? ''], 'foodPhoto' => $menuPhotos[$item->id]])
                    @endforeach
                </div>
                @if ($menu->isEmpty())
                    <p class="so-empty"><strong>ขณะนี้ยังไม่มีเมนูที่เปิดขาย</strong><span>{{ $pickup ? 'กลับมาตรวจเมนูอีกครั้งภายหลัง' : 'สอบถามอาหารที่สั่งได้กับพนักงานที่โต๊ะ' }}</span></p>
                @else
                    <div class="so-empty" data-no-results hidden>
                        <strong>ไม่พบเมนูที่ตรงกับการค้นหา</strong>
                        <button class="so-link" type="button" data-clear-search>แสดงอาหารทั้งหมด</button>
                    </div>
                @endif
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
        </main>

        <div class="so-cart-bar" data-cart-bar hidden>
            <div class="so-wrap">
                <button class="so-floating-cart" type="button" data-open-cart aria-haspopup="dialog" aria-controls="so-cart">
                    <span class="so-cart-count" data-cart-count>0</span>
                    <span data-cart-label>ดูตะกร้า</span>
                    <strong data-cart-preview>฿0</strong>
                </button>
            </div>
        </div>

        <dialog class="so-dialog so-product-dialog" data-product-dialog aria-labelledby="so-product-title">
            <form data-product-form>
                <div class="so-sheet-body" data-product-body></div>
                <button class="so-close" type="button" data-close-dialog aria-label="ปิดรายละเอียด">×</button>
                <p class="so-error so-sheet-error" role="alert" data-product-error hidden></p>
                <div class="so-sheet-footer">
                    <div class="so-product-quantity">
                        <strong>จำนวน</strong>
                        <div class="so-stepper">
                            <button type="button" data-product-quantity="-1" aria-label="ลดจำนวน">−</button>
                            <output data-product-count aria-label="จำนวน">1</output>
                            <button type="button" data-product-quantity="1" aria-label="เพิ่มจำนวน">+</button>
                        </div>
                    </div>
                    <button class="so-primary" type="submit"><span data-product-action>เพิ่มลงตะกร้า</span><strong data-product-total></strong></button>
                </div>
            </form>
        </dialog>

        <dialog id="so-cart" class="so-dialog so-cart-dialog" data-cart-dialog aria-labelledby="so-cart-title">
            <form method="post" action="{{ $submitUrl }}" data-cart-form>
                @csrf
                <input type="hidden" name="request_id" value="{{ $requestId }}">
                <header class="so-cart-header">
                    <div>
                        <h2 id="so-cart-title">ตะกร้าอาหาร</h2>
                        <p>{{ $pickup ? 'รับอาหารและชำระเงินที่ร้าน' : 'ส่งอาหารไปที่ '.$tableSession->table->name }}</p>
                    </div>
                    <button class="so-close" type="button" data-close-dialog aria-label="ปิดตะกร้า">×</button>
                </header>
                <div class="so-sheet-body">
                    <div class="so-empty so-cart-empty" data-cart-empty>
                        <strong>ยังไม่ได้เลือกอาหาร</strong>
                        <button class="so-secondary" type="button" data-close-dialog>กลับไปเลือกอาหาร</button>
                    </div>
                    <ul class="so-cart-lines" data-cart-lines></ul>
                </div>
                <p class="so-error so-sheet-error" role="alert" tabindex="-1" data-cart-error hidden></p>
                <div class="so-cart-footer">
                    <div class="so-cart-summary"><span>{{ $pickup ? 'ยอดอาหารที่ชำระที่ร้าน' : 'ยอดอาหารก่อนส่วนลด' }}</span><strong data-cart-total>฿0</strong></div>
                    <button class="so-primary" type="submit" data-submit disabled>ยืนยันส่งออเดอร์</button>
                </div>
            </form>
        </dialog>

        <template data-cart-line>
            <li class="so-cart-line">
                <div class="so-cart-line-info">
                    <strong data-line-name></strong>
                    <span data-line-options></span>
                    <div class="so-cart-line-actions">
                        <button class="so-link" type="button" data-edit-line>แก้ไขตัวเลือก</button>
                        <button class="so-link so-remove-line" type="button" data-remove-line>เอาออก</button>
                    </div>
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
    </div>
</x-back-office-layout>
