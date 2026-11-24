@extends('back-office.promotions.layout', ['title' => 'จัดการโปรโมชัน'])

@section('promotion-content')
    <header class="promotion-heading promotion-heading--list">
        <div>
            <h1>จัดการโปรโมชัน</h1>
            <p>ลูกค้าใช้ได้หนึ่งโปรโมชันต่อรอบโต๊ะ</p>
        </div>
        @if ($promotions->total() > 0)
            <a class="promotion-action promotion-action--primary" href="{{ route('back-office.promotions.create') }}">
                <x-back-office-icon name="plus" /> สร้างโปรโมชัน
            </a>
        @endif
    </header>

    @if (session('status'))
        <p class="promotion-notice promotion-notice--success" role="status">{{ session('status') }}</p>
    @endif
    @error('is_active')
        <p class="promotion-notice promotion-notice--error" role="alert">{{ $message }}</p>
    @enderror

    <section class="promotion-list" aria-labelledby="promotion-list-heading">
        <header class="promotion-list-heading">
            <h2 id="promotion-list-heading">รายการโปรโมชัน <span>{{ $promotions->total() }} รายการ</span></h2>
            @if ($promotions->isNotEmpty())
                <span class="promotion-timezone"><x-back-office-icon name="calendar" /> เวลาไทย</span>
            @endif
        </header>

        @if ($promotions->total() === 0)
            <div class="promotion-empty">
                <x-back-office-icon name="tag" />
                <h3>ยังไม่มีโปรโมชัน</h3>
                <p>สร้างโปรแรกเพื่อกำหนดส่วนลดและช่วงเวลาที่ลูกค้าใช้ได้</p>
                <a class="promotion-action promotion-action--primary" href="{{ route('back-office.promotions.create') }}">
                    <x-back-office-icon name="plus" /> สร้างโปรโมชัน
                </a>
            </div>
        @elseif ($promotions->isEmpty())
            <div class="promotion-empty">
                <h3>ไม่มีโปรโมชันในหน้านี้</h3>
                <a class="promotion-action promotion-action--secondary" href="{{ route('back-office.promotions.index') }}">กลับหน้าแรกของรายการ</a>
            </div>
        @else
            <table class="promotion-table" role="table" aria-labelledby="promotion-list-heading">
                <thead role="rowgroup">
                    <tr role="row">
                        <th scope="col" role="columnheader">โปรโมชันและสถานะ</th>
                        <th scope="col" role="columnheader">ส่วนลดและยอดซื้อขั้นต่ำ</th>
                        <th scope="col" role="columnheader">ช่วงเวลา</th>
                        <th scope="col" role="columnheader">จัดการ</th>
                    </tr>
                </thead>
                <tbody role="rowgroup">
                    @foreach ($promotions as $promotion)
                        <tr role="row">
                            <th scope="row" role="rowheader" class="promotion-identity">
                                <div class="promotion-name" id="promotion-name-{{ $promotion->id }}">{{ $promotion->name }}</div>
                                @include('back-office.promotions.status')
                            </th>
                            <td role="cell" class="promotion-rules">
                                <span class="promotion-mobile-label" aria-hidden="true">ส่วนลดและยอดซื้อขั้นต่ำ</span>
                                <strong class="promotion-value">ลด {{ number_format($promotion->discount_value / 100, 2) }}{{ $promotion->discount_type === \App\Enums\PromotionDiscountType::Percent ? '%' : ' บาท' }}</strong>
                                <span class="promotion-muted">
                                    @if ($promotion->minimum_subtotal_satang > 0)
                                        ยอดซื้อขั้นต่ำ {{ number_format($promotion->minimum_subtotal_satang / 100, 2) }} บาท
                                    @else
                                        ไม่มียอดซื้อขั้นต่ำ
                                    @endif
                                </span>
                            </td>
                            <td role="cell" class="promotion-period">
                                <span class="promotion-mobile-label" aria-hidden="true">ช่วงเวลาไทย</span>
                                <div>
                                    <span class="promotion-muted">เริ่มใช้</span>
                                    <time datetime="{{ $promotion->starts_at->toAtomString() }}">{{ $promotion->starts_at->tz(\App\Models\Promotion::TIMEZONE)->format('d/m/Y H:i') }}</time>
                                </div>
                                <div>
                                    <span class="promotion-muted">สิ้นสุด</span>
                                    <time datetime="{{ $promotion->ends_at->toAtomString() }}">{{ $promotion->ends_at->tz(\App\Models\Promotion::TIMEZONE)->format('d/m/Y H:i') }}</time>
                                </div>
                            </td>
                            <td role="cell" class="promotion-management">
                                <div class="promotion-row-actions">
                                    <a class="promotion-action promotion-action--secondary"
                                        href="{{ route('back-office.promotions.edit', $promotion) }}"
                                        aria-label="แก้ไข {{ $promotion->name }}">แก้ไข</a>
                                    <details class="promotion-change">
                                        <summary class="promotion-action promotion-action--quiet"
                                            aria-describedby="promotion-name-{{ $promotion->id }}">
                                            <span class="promotion-change__start">{{ $promotion->is_active ? 'ปิดโปร' : 'เปิดโปร' }}</span>
                                            <span class="promotion-change__cancel">ยกเลิก</span>
                                        </summary>
                                        <div class="promotion-confirm">
                                            <p class="promotion-muted">
                                                @if ($promotion->is_active)
                                                    ลูกค้าจะใช้โปรนี้กับยอดที่ยังไม่ยืนยันไม่ได้
                                                @elseif ($promotion->ends_at <= $now)
                                                    โปรหมดอายุแล้ว ต้องแก้ช่วงเวลาก่อนจึงจะใช้ได้
                                                @else
                                                    ลูกค้าใช้โปรได้เมื่อถึงเวลาและยอดซื้อถึงขั้นต่ำ
                                                @endif
                                            </p>
                                            <form action="{{ route('back-office.promotions.status', $promotion) }}" method="post" data-promotion-submit>
                                                @csrf
                                                @method('PATCH')
                                                <input type="hidden" name="is_active" value="{{ $promotion->is_active ? '0' : '1' }}">
                                                <button class="promotion-action promotion-action--primary" type="submit" data-pending-label="กำลังเปลี่ยนสถานะ…">
                                                    {{ $promotion->is_active ? 'ยืนยันปิดโปร' : 'ยืนยันเปิดโปร' }}
                                                </button>
                                            </form>
                                        </div>
                                    </details>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif

        @if ($promotions->hasPages() && $promotions->isNotEmpty())
            <nav class="promotion-pagination" aria-label="หน้ารายการโปรโมชัน">
                @if ($promotions->previousPageUrl())
                    <a class="promotion-action promotion-action--secondary" href="{{ $promotions->previousPageUrl() }}" rel="prev">ก่อนหน้า</a>
                @endif
                <span>หน้า {{ $promotions->currentPage() }} / {{ $promotions->lastPage() }}</span>
                @if ($promotions->nextPageUrl())
                    <a class="promotion-action promotion-action--secondary" href="{{ $promotions->nextPageUrl() }}" rel="next">ถัดไป</a>
                @endif
            </nav>
        @endif
    </section>
@endsection
