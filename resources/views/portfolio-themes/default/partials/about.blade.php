@props([
    'portfolio',
    'profile' => null,
    'ownerName',
    'headline' => '',
    'bioText' => '',
    'portfolioDescription' => '',
    'location' => '',
    'publicEmail' => '',
    'externalLinks' => collect(),
    'sectionTitle' => 'About',
    'sectionId' => 'about',
])

@php
    $hasNarrative = $bioText !== '' || $portfolioDescription !== '';
    $showSummarySeparately = $portfolioDescription !== '' && $portfolioDescription !== $bioText;
@endphp

<section id="{{ $sectionId }}" class="py-14 sm:py-16 border-t border-white/[0.08] bg-[#0D111A]/60 scroll-mt-20">
    <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 space-y-8">
        <div class="dt-reveal space-y-1.5">
            <p class="font-mono text-[11px] uppercase tracking-[0.18em] text-[#C5A059]">Overview</p>
            <h2 class="text-2xl sm:text-3xl font-semibold text-white tracking-tight">{{ $sectionTitle }}</h2>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
            @if ($hasNarrative)
                <div class="dt-reveal lg:col-span-7 space-y-4">
                    @if ($bioText !== '')
                        <div class="p-6 sm:p-7 rounded-2xl bg-[#111622] border border-white/[0.08] border-l-2 border-l-[#C5A059] space-y-3">
                            <h3 class="font-mono text-[11px] uppercase tracking-[0.15em] text-slate-400">Biography</h3>
                            <p class="text-sm sm:text-base text-slate-200 whitespace-pre-line leading-relaxed max-w-prose">
                                {{ $bioText }}
                            </p>
                        </div>
                    @endif

                    @if ($showSummarySeparately)
                        <div class="p-6 sm:p-7 rounded-2xl bg-[#111622] border border-white/[0.08] space-y-2.5">
                            <h3 class="font-mono text-[11px] uppercase tracking-[0.15em] text-slate-400">Focus</h3>
                            <p class="text-sm sm:text-base text-slate-300 leading-relaxed max-w-prose">
                                {{ $portfolioDescription }}
                            </p>
                        </div>
                    @endif
                </div>
            @endif

            <div class="dt-reveal {{ $hasNarrative ? 'lg:col-span-5' : 'lg:col-span-12' }} p-6 rounded-2xl bg-[#111622] border border-white/[0.08] space-y-5" style="--dt-delay: 80ms;">
                <h3 class="font-mono text-[11px] uppercase tracking-[0.15em] text-slate-400">Profile Details</h3>

                <dl class="grid grid-cols-1 {{ $hasNarrative ? '' : 'sm:grid-cols-2 md:grid-cols-3' }} gap-4 text-xs sm:text-sm">
                    <div>
                        <dt class="text-slate-500 text-xs">Name</dt>
                        <dd class="text-slate-100 font-medium mt-0.5">{{ $ownerName }}</dd>
                    </div>

                    @if ($headline !== '')
                        <div>
                            <dt class="text-slate-500 text-xs">Role</dt>
                            <dd class="text-[#E2C78E] font-medium mt-0.5">{{ $headline }}</dd>
                        </div>
                    @endif

                    @if ($location !== '')
                        <div>
                            <dt class="text-slate-500 text-xs">Location</dt>
                            <dd class="text-slate-100 font-medium mt-0.5">{{ $location }}</dd>
                        </div>
                    @endif

                    @if ($publicEmail !== '')
                        <div>
                            <dt class="text-slate-500 text-xs">Public Email</dt>
                            <dd class="mt-0.5">
                                <a href="mailto:{{ $publicEmail }}"
                                   class="text-[#C5A059] hover:text-[#E2C78E] transition-colors break-all focus:outline-none focus-visible:ring-2 focus-visible:ring-[#C5A059] rounded">
                                    {{ $publicEmail }}
                                </a>
                            </dd>
                        </div>
                    @endif

                    <div>
                        <dt class="text-slate-500 text-xs">Portfolio Handle</dt>
                        <dd class="text-slate-400 font-mono text-xs mt-0.5">{{ $portfolio->slug }}</dd>
                    </div>
                </dl>

                @if ($externalLinks->isNotEmpty())
                    <div class="pt-4 border-t border-white/[0.08] flex flex-wrap gap-2">
                        @foreach ($externalLinks as $linkItem)
                            <a href="{{ trim((string) $linkItem->url) }}"
                               target="_blank"
                               rel="noopener noreferrer"
                               class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-[#090C12] border border-white/[0.08] hover:border-[#C5A059]/40 text-xs font-medium text-slate-200 hover:text-[#E2C78E] transition-colors">
                                <span>{{ $linkItem->label }}</span>
                                <svg class="w-3 h-3 text-[#C5A059]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14" />
                                </svg>
                            </a>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>
    </div>
</section>
