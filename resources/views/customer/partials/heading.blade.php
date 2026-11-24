<header @class(['customer-heading', 'customer-heading--error' => ($tone ?? null) === 'error'])>
    <span class="customer-heading__mark"><x-back-office-icon :name="$icon" /></span>
    <div class="customer-heading__copy">
        <h1 id="customer-title">{{ $heading }}</h1>
        <p>{{ $description }}</p>
    </div>
</header>
