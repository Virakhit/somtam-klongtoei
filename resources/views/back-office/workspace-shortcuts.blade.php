<nav class="workspace-shortcuts" aria-label="ทางลัดใน Dashboard">
    @foreach ($links as [$label, $icon, $url])
        <a href="{{ $url }}">
            <x-back-office-icon :name="$icon" />
            {{ $label }}
        </a>
    @endforeach
</nav>
