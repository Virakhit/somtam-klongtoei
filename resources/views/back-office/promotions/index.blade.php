@extends('back-office.promotions.layout', ['title' => 'จัดการโปรโมชัน'])

@section('promotion-content')
    <div class="workspace-heading promotion-heading">
        <div>
            <h1>จัดการโปรโมชัน</h1>
            <p>กำหนดส่วนลดสำหรับลูกค้า ใช้ได้หนึ่งโปรโมชันต่อรอบโต๊ะ</p>
        </div>
        <a class="workspace-control promotion-action promotion-action--primary" href="{{ route('back-office.promotions.create') }}">
            <x-back-office-icon name="plus" /> สร้างโปรโมชัน
        </a>
    </div>

    @if (session('status'))
        <p class="promotion-notice" role="status">{{ session('status') }}</p>
    @endif
    @error('is_active')
        <p class="promotion-error" role="alert">{{ $message }}</p>
    @enderror

    <section class="workspace-panel" aria-labelledby="promotion-list-heading">
        <header class="workspace-panel__header">
            <h2 id="promotion-list-heading">รายการโปรโมชัน</h2>
            <span class="workspace-panel__meta">เวลาไทย</span>
        </header>

        @if ($promotions->isEmpty())
            <p class="promotion-empty">ไม่มีโปรโมชันในหน้านี้</p>
        @else
            <div class="workspace-table-scroll" role="region" aria-labelledby="promotion-list-heading" tabindex="0">
                <table class="workspace-data-table promotion-table">
                    <thead>
                        <tr>
                            <th scope="col">โปรโมชัน</th>
                            <th scope="col" class="workspace-number">ส่วนลด</th>
                            <th scope="col" class="workspace-number">ยอดซื้อขั้นต่ำ</th>
                            <th scope="col">ช่วงเวลา</th>
                            <th scope="col">สถานะ</th>
                            <th scope="col">จัดการ</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($promotions as $promotion)
                            @php
                                [$status, $tone] = match (true) {
                                    ! $promotion->is_active => ['ปิด', 'off'],
                                    $promotion->ends_at <= $now => ['หมดอายุ', 'off'],
                                    $promotion->starts_at > $now => ['รอเริ่ม', 'scheduled'],
                                    default => ['ใช้งานได้', 'active'],
                                };
                            @endphp
                            <tr>
                                <th scope="row">{{ $promotion->name }}</th>
                                <td class="workspace-number">{{ number_format($promotion->discount_value / 100, 2) }} {{ $promotion->discount_type->unit() }}</td>
                                <td class="workspace-number">{{ number_format($promotion->minimum_subtotal_satang / 100, 2) }} บาท</td>
                                <td class="promotion-period">
                                    <time datetime="{{ $promotion->starts_at->toAtomString() }}">
                                        {{ $promotion->starts_at->tz(\App\Models\Promotion::TIMEZONE)->format('d/m/Y H:i') }}
                                    </time>
                                    <time datetime="{{ $promotion->ends_at->toAtomString() }}">
                                        ถึง {{ $promotion->ends_at->tz(\App\Models\Promotion::TIMEZONE)->format('d/m/Y H:i') }}
                                    </time>
                                </td>
                                <td><span class="promotion-badge promotion-badge--{{ $tone }}">{{ $status }}</span></td>
                                <td>
                                    <div class="promotion-row-actions">
                                        <a class="workspace-control promotion-action"
                                            href="{{ route('back-office.promotions.edit', $promotion) }}"
                                            aria-label="แก้ไข {{ $promotion->name }}">แก้ไข</a>
                                        <form action="{{ route('back-office.promotions.status', $promotion) }}" method="post">
                                            @csrf
                                            @method('PATCH')
                                            <input type="hidden" name="is_active" value="{{ $promotion->is_active ? '0' : '1' }}">
                                            <button class="workspace-control promotion-action" type="submit"
                                                aria-label="{{ $promotion->is_active ? 'ปิด' : 'เปิด' }} {{ $promotion->name }}">
                                                {{ $promotion->is_active ? 'ปิด' : 'เปิด' }}
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif

        @if ($promotions->hasPages())
            <nav class="promotion-pagination" aria-label="หน้ารายการโปรโมชัน">
                @if ($promotions->previousPageUrl())
                    <a class="workspace-control promotion-action" href="{{ $promotions->previousPageUrl() }}">ก่อนหน้า</a>
                @endif
                <span>หน้า {{ $promotions->currentPage() }} / {{ $promotions->lastPage() }}</span>
                @if ($promotions->nextPageUrl())
                    <a class="workspace-control promotion-action" href="{{ $promotions->nextPageUrl() }}">ถัดไป</a>
                @endif
            </nav>
        @endif
    </section>
@endsection
