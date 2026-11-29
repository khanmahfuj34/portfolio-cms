@props([
    'portfolio',
    'profile' => null,
    'ownerName',
    'headline' => '',
    'navItems' => collect(),
    'externalLinks' => collect(),
])

<footer class="border-t border-white/[0.08] py-8 bg-[#090C12]">
    <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4 text-xs text-slate-400">
        <div class="space-y-1">
            <p class="font-medium text-slate-200">&copy; {{ date('Y') }} {{ $ownerName }}</p>
            @if ($headline !== '')
                <p class="text-[11px] text-slate-500">{{ $headline }}</p>
            @endif
        </div>

        <div class="flex flex-wrap items-center gap-4">
            @foreach ($externalLinks as $linkItem)
                <a href="{{ trim((string) $linkItem->url) }}"
                   target="_blank"
                   rel="noopener noreferrer"
                   class="text-slate-400 hover:text-[#E2C78E] transition-colors">
                    {{ $linkItem->label }}
                </a>
            @endforeach

            <a href="#home"
               class="inline-flex items-center gap-1 text-slate-400 hover:text-white transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-[#C5A059] rounded">
                <span>Back to top</span>
                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 15l7-7 7 7" />
                </svg>
            </a>
        </div>
    </div>
</footer>
