@php
    $imageUrl = $item->imageUrl();
    $placeholder = asset('images/menu-item-placeholder.webp');
@endphp
<span class="menu-item__photo">
    <img class="menu-item__image" src="{{ $imageUrl ?? $placeholder }}" alt="{{ $imageUrl ? '' : 'ยังไม่มีรูปเมนู' }}"
        width="64" height="64" loading="{{ ($priority ?? false) ? 'eager' : 'lazy' }}" decoding="async" data-menu-image-fallback="{{ $placeholder }}"
        @if (! $imageUrl) data-menu-missing-photo @endif>
    @if (! $imageUrl)
        <span class="menu-item__placeholder" aria-hidden="true"><x-back-office-icon name="cutlery" /></span>
    @endif
</span>
