@php
    $isFailedReview = $failedItemId === $item->id;
    $ratingError = $isFailedReview ? $errors->first('rating') : '';
    $commentError = $isFailedReview ? $errors->first('comment') : '';
    $previousRating = $isFailedReview ? old('rating') : null;
    $previousComment = $isFailedReview ? old('comment') : null;
    $ratings = [
        1 => 'ควรปรับปรุง',
        2 => 'พอใช้',
        3 => 'ปานกลาง',
        4 => 'ดี',
        5 => 'ดีมาก',
    ];
@endphp

<details class="customer-review" @if ($isFailedReview) open @endif>
    <summary>
        <x-back-office-icon name="star" /> เขียนรีวิว
        <span class="customer-sr-only"> {{ $item->menu_item_name }}</span>
        <x-back-office-icon name="chevron" class="customer-review__chevron" />
    </summary>
    <form class="customer-form" method="post" action="{{ route('customer.reviews.store', ['order' => $order, 'item' => $item] + ($roundFilter ? ['round' => $roundFilter] : [])) }}" data-customer-submit>
        @csrf
        <input type="hidden" name="_review_item" value="{{ $item->id }}">

        <fieldset class="customer-rating" @if ($ratingError) data-customer-rating-error @endif>
            <legend>คะแนนจาก 5</legend>
            <div class="customer-rating__options">
                @foreach ($ratings as $score => $description)
                    <label class="customer-rating__option">
                        <input type="radio" id="rating-{{ $item->id }}{{ $loop->first ? '' : '-'.$score }}" name="rating" value="{{ $score }}" required
                            @checked(is_scalar($previousRating) && (string) $previousRating === (string) $score)
                            @if ($ratingError) aria-invalid="true" aria-describedby="rating-error-{{ $item->id }}" @endif>
                        <x-back-office-icon name="star" />
                        <span aria-hidden="true">{{ $score }}</span>
                        <span class="customer-sr-only">{{ $score }} จาก 5 · {{ $description }}</span>
                    </label>
                @endforeach
            </div>
            @if ($ratingError)
                <p class="customer-field__error" id="rating-error-{{ $item->id }}">{{ $ratingError }}</p>
            @endif
        </fieldset>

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
