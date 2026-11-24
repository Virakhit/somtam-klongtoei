<nav class="overview-shortcuts" aria-label="ทางลัดงานหน้าร้าน">
    <x-dashboard-action :href="route($leadRoute)" :label="$leadLabel" :icon="$leadIcon" :primary="true">
        {{ $leadDescription }}
    </x-dashboard-action>

    <div class="overview-shortcuts__secondary">
        @foreach ($actions as [$actionRoute, $label, $icon, $description])
            <x-dashboard-action :href="route($actionRoute)" :label="$label" :icon="$icon">
                {{ $description }}
            </x-dashboard-action>
        @endforeach
    </div>
</nav>
