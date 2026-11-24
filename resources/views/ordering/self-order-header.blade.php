@php
    if (! isset($shopProfile)) {
        $shopProfile = request()->attributes->get(\App\Models\ShopSetting::class)
            ?? \App\Models\ShopSetting::query()->find(\App\Models\ShopSetting::PROFILE_ID)
            ?? new \App\Models\ShopSetting;
        request()->attributes->set(\App\Models\ShopSetting::class, $shopProfile);
    }
@endphp

<header class="so-masthead">
    <div class="so-wrap so-masthead-inner">
        <div class="so-identity">
            <img src="{{ asset('images/somtam-jim-jum-mark.webp') }}" alt="" width="44" height="44">
            <strong>{{ $shopProfile->displayName() }}</strong>
        </div>
        @if (isset($tableSession))
            <span class="so-table"><x-back-office-icon name="table" /> {{ $tableSession->table->name }}</span>
        @endif
    </div>
</header>
