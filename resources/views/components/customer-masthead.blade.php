@props(['tableName' => null])
<header class="store-masthead">
    <div class="store-masthead__inner">
        <div class="store-masthead__identity">
            <img src="{{ asset('images/somtam-jim-jum-mark.webp') }}" alt="" width="44" height="44">
            <strong>{{ $shopProfile->displayName() }}</strong>
        </div>
        @if (filled($tableName))
            <span class="store-masthead__table"><x-back-office-icon name="table" /> {{ $tableName }}</span>
        @endif
    </div>
</header>
