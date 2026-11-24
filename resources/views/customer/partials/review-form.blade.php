@php
    $isFailedReview = $failedItemId === $item->id;
    $ratingError = $isFailedReview ? $errors->first('rating') : '';
    $commentError = $isFailedReview ? $errors->first('comment') : '';
    $previousRating = $isFailedReview ? old('rating') : null;
    $previousComment = $isFailedReview ? old('comment') : null;
    $ratings = [
        5 => 'ดีมาก',
        4 => 'ดี',
        3 => 'ปานกลาง',
        2 => 'พอใช้',
        1 => 'ควรปรับปรุง',
    ];
@endphp

<details class="customer-review" @if ($isFailedReview) open @endif>
    <summary>
        <x-back-office-icon name="star" /> เขียนรีวิว
        <span class="customer-sr-only"> {{ $item->menu_item_name }}</span>
        <x-back-office-icon name="chevron" class="customer-review__chevron" />
    </summary>
    <form class="customer-form" method="post" action="{{ route('customer.reviews.store', [$order, $item]) }}" data-customer-submit>
        @csrf
        <input type="hidden" name="_review_item" value="{{ $item->id }}">

        <div class="customer-field">
            <label for="rating-{{ $item->id }}">คะแนนจาก 5</label>
            <select id="rating-{{ $item->id }}" name="rating" required
                @if ($ratingError) aria-invalid="true" aria-describedby="rating-error-{{ $item->id }}" @endif>
                <option value="">เลือกคะแนน</option>
                @foreach ($ratings as $score => $description)
                    <option value="{{ $score }}" @selected(is_scalar($previousRating) && (string) $previousRating === (string) $score)>
                        {{ $score }} / 5 · {{ $description }}
                    </option>
                @endforeach
            </select>
            @if ($ratingError)
                <p class="customer-field__error" id="rating-error-{{ $item->id }}">{{ $ratingError }}</p>
            @endif
        </div>

        <div class="customer-field">
            <label for="comment-{{ $item->id }}">ความคิดเห็น <span>(ถ้ามี)</span></label>
            <textarea id="comment-{{ $item->id }}" name="comment" rows="3" maxlength="2000"
                @if ($commentError) aria-invalid="true" aria-describedby="comment-error-{{ $item->id }}" @endif>{{ is_string($previousComment) ? $previousComment : '' }}</textarea>
            @if ($commentError)
                <p class="customer-field__error" id="comment-error-{{ $item->id }}">{{ $commentError }}</p>
            @endif
        </div>

        <button class="customer-button customer-button--primary" type="submit" data-pending-label="กำลังส่งรีวิว…">ส่งรีวิว</button>
    </form>
</details>
