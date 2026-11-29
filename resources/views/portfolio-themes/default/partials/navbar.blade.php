@props([
    'portfolio',
    'profile' => null,
    'navItems',
    'ownerName',
    'headline' => '',
])

@php
    $nameParts = preg_split('/\s+/', trim($ownerName)) ?: [];
    $initials = collect($nameParts)
        ->filter()
        ->take(2)
        ->map(fn (string $part) => strtoupper(mb_substr($part, 0, 1)))
        ->implode('');
    $initials = $initials !== '' ? $initials : 'P';
@endphp

<header class="sticky top-0 z-40 backdrop-blur-xl bg-[#090C12]/85 border-b border-white/[0.08] transition-colors">
    <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex items-center justify-between h-16 gap-4">
            <!-- Brand Identity -->
            <a href="#home"
               class="flex items-center gap-3 min-w-0 group focus:outline-none focus-visible:ring-2 focus-visible:ring-[#C5A059] rounded-lg pr-1">
                <span class="w-8 h-8 rounded-lg bg-[#C5A059] text-[#090C12] font-bold text-xs flex items-center justify-center shrink-0 shadow-sm transition-transform duration-200 group-hover:scale-105">
                    {{ $initials }}
                </span>
                <span class="flex flex-col min-w-0">
                    <span class="text-sm font-semibold text-white tracking-tight truncate group-hover:text-[#E2C78E] transition-colors">
                        {{ $ownerName }}
                    </span>
                    @if ($headline !== '')
                        <span class="hidden sm:block text-[11px] text-slate-400 font-normal truncate max-w-[14rem]">
                            {{ $headline }}
                        </span>
                    @endif
                </span>
            </a>

            <!-- Desktop Navigation -->
            <nav class="hidden md:flex items-center gap-1" aria-label="Primary portfolio navigation">
                @foreach ($navItems as $item)
                    @if ($item->section_key)
                        <a href="#{{ $item->section_key }}"
                           data-dt-nav-link
                           class="dt-nav-link px-3 py-1.5 rounded-lg text-xs font-medium text-slate-300 hover:text-white hover:bg-white/[0.06] focus:outline-none focus-visible:ring-2 focus-visible:ring-[#C5A059]">
                            {{ $item->label }}
                        </a>
                    @elseif ($item->url && preg_match('/^https?:\/\//i', trim((string) $item->url)))
                        <a href="{{ trim((string) $item->url) }}"
                           target="_blank"
                           rel="noopener noreferrer"
                           class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg text-xs font-medium text-[#C5A059] hover:text-[#E2C78E] hover:bg-white/[0.06] transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-[#C5A059]">
                            <span>{{ $item->label }}</span>
                            <svg class="w-3 h-3 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14" />
                            </svg>
                        </a>
                    @endif
                @endforeach
            </nav>

            <!-- Mobile Hamburger Button -->
            <div class="flex md:hidden shrink-0">
                <button type="button"
                        data-dt-mobile-toggle
                        aria-label="Toggle navigation menu"
                        aria-expanded="false"
                        aria-controls="dt-mobile-nav-menu"
                        class="p-2 rounded-lg text-slate-300 hover:text-white hover:bg-white/[0.06] border border-white/[0.08] focus:outline-none focus-visible:ring-2 focus-visible:ring-[#C5A059] transition-colors cursor-pointer">
                    <svg data-dt-mobile-open class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16" />
                    </svg>
                    <svg data-dt-mobile-close class="w-5 h-5 hidden" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
        </div>

        <!-- Mobile Collapsible Menu -->
        <div id="dt-mobile-nav-menu"
             data-dt-mobile-menu
             class="hidden md:hidden pb-4 pt-2 border-t border-white/[0.08] space-y-1">
            @foreach ($navItems as $item)
                @if ($item->section_key)
                    <a href="#{{ $item->section_key }}"
                       class="block px-3 py-2 rounded-lg text-sm font-medium text-slate-300 hover:text-white hover:bg-white/[0.06] transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-[#C5A059]">
                        {{ $item->label }}
                    </a>
                @elseif ($item->url && preg_match('/^https?:\/\//i', trim((string) $item->url)))
                    <a href="{{ trim((string) $item->url) }}"
                       target="_blank"
                       rel="noopener noreferrer"
                       class="flex items-center justify-between px-3 py-2 rounded-lg text-sm font-medium text-[#C5A059] hover:text-[#E2C78E] hover:bg-white/[0.06] transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-[#C5A059]">
                        <span>{{ $item->label }}</span>
                        <svg class="w-3.5 h-3.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14" />
                        </svg>
                    </a>
                @endif
            @endforeach
        </div>
    </div>
</header>
