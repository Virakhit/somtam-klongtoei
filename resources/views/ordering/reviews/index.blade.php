<x-back-office-layout title="รีวิวอาหาร" body-class="self-order-body">
    <x-slot:head>
        @vite('resources/css/app.css')
    </x-slot:head>

    <main class="mx-auto max-w-2xl px-page-gutter py-section-gap font-menu text-ink">
        <h1 class="mb-4 text-menu-display font-bold">รีวิวอาหาร</h1>
        @forelse ($reviews as $review)
            <article class="mb-3 rounded-card border border-divider bg-surface p-4 wrap-anywhere">
                <h2 class="text-menu-heading font-bold">{{ $review->menu_item_name }}</h2>
                <p class="text-menu-label font-semibold text-secondary">คะแนน {{ $review->rating }}/5</p>
                @if (filled($review->comment))
                    <p class="mt-2 whitespace-pre-line">{{ $review->comment }}</p>
                @endif
                @if (filled($review->reply))
                    <div class="mt-3 rounded-control bg-surface-muted p-card-inset">
                        <h3 class="text-menu-label font-semibold">คำตอบจากร้าน</h3>
                        <p class="whitespace-pre-line">{{ $review->reply }}</p>
                    </div>
                @endif
            </article>
        @empty
            <p class="so-empty">{{ $reviews->onFirstPage() ? 'ยังไม่มีรีวิวอาหาร' : 'ไม่มีรีวิวในหน้านี้' }}</p>
        @endforelse

        @if ($reviews->hasPages())
            <nav class="flex gap-6" aria-label="หน้ารีวิวอาหาร">
                @if (! $reviews->onFirstPage())
                    <a class="so-link" rel="prev" href="{{ $reviews->previousPageUrl() }}">หน้าก่อนหน้า</a>
                @endif
                @if ($reviews->hasMorePages())
                    <a class="so-link" rel="next" href="{{ $reviews->nextPageUrl() }}">หน้าถัดไป</a>
                @endif
            </nav>
        @endif
    </main>
</x-back-office-layout>
