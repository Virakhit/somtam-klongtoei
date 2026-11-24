<span class="customer-stars" aria-hidden="true">
    @for ($star = 1; $star <= 5; $star++)
        <x-back-office-icon name="star" :class="$star <= $rating ? 'customer-stars__filled' : ''" />
    @endfor
</span>
