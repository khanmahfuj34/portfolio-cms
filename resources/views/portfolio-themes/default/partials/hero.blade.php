@props([
    'portfolio',
    'profile' => null,
    'ownerName',
    'headline' => '',
    'bioText' => '',
    'portfolioDescription' => '',
    'location' => '',
    'avatarUrl' => null,
    'projectsCount' => 0,
    'contactSectionId' => 'contact',
    'externalLinks' => collect(),
])

@php
    $heroSummary = $bioText !== ''
        ? \Illuminate\Support\Str::limit($bioText, 240)
        : ($portfolioDescription !== '' ? \Illuminate\Support\Str::limit($portfolioDescription, 240) : '');
    $hasPhoto = is_string($avatarUrl) && $avatarUrl !== '';
@endphp

<section id="home" class="relative pt-14 pb-16 sm:pt-20 sm:pb-20 md:pt-24 md:pb-24 scroll-mt-20">
    <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="{{ $hasPhoto ? 'grid grid-cols-1 lg:grid-cols-12 gap-10 lg:gap-12 items-center' : 'max-w-3xl space-y-6' }}">
            <!-- Primary Editorial Content -->
            <div class="{{ $hasPhoto ? 'lg:col-span-8 space-y-6 order-2 lg:order-1' : 'space-y-6' }}">
                @if ($headline !== '' || $location !== '')
                    <div class="dt-hero-enter flex flex-wrap items-center gap-2.5 text-xs" style="--dt-delay: 20ms;">
                        @if ($headline !== '')
                            <span class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-[#C5A059]/12 border border-[#C5A059]/30 text-[#E2C78E] font-medium">
                                <span class="w-1.5 h-1.5 rounded-full bg-[#C5A059]" aria-hidden="true"></span>
                                <span>{{ $headline }}</span>
                            </span>
                        @endif

                        @if ($location !== '')
                            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-[#111622] border border-white/[0.08] text-slate-300">
                                <svg class="w-3.5 h-3.5 text-[#C5A059] shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" />
                                </svg>
                                <span>{{ $location }}</span>
                            </span>
                        @endif
                    </div>
                @endif

                <div class="dt-hero-enter space-y-4" style="--dt-delay: 80ms;">
                    <h1 class="text-3xl sm:text-5xl lg:text-[3.25rem] font-bold tracking-tight text-white leading-[1.1]">
                        {{ $ownerName }}
                    </h1>

                    @if ($heroSummary !== '')
                        <p class="text-sm sm:text-base md:text-lg text-slate-300 leading-relaxed max-w-2xl font-normal">
                            {{ $heroSummary }}
                        </p>
                    @endif
                </div>

                <!-- Actions & Configured External Links -->
                <div class="dt-hero-enter flex flex-wrap items-center gap-3 pt-1" style="--dt-delay: 140ms;">
                    <a href="#{{ $contactSectionId }}"
                       class="inline-flex items-center gap-2 px-5 py-2.5 rounded-lg bg-[#C5A059] hover:bg-[#B69149] text-[#090C12] font-semibold text-xs sm:text-sm tracking-wide shadow-sm transition-all duration-200 hover:-translate-y-0.5 focus:outline-none focus-visible:ring-2 focus-visible:ring-[#C5A059]/60">
                        <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
                        </svg>
                        <span>Contact Me</span>
                    </a>

                    @if ($projectsCount > 0)
                        <a href="#projects"
                           class="inline-flex items-center gap-2 px-5 py-2.5 rounded-lg bg-[#111622] hover:bg-[#171D2C] text-slate-100 border border-white/[0.1] hover:border-white/20 font-medium text-xs sm:text-sm transition-all duration-200 hover:-translate-y-0.5 focus:outline-none focus-visible:ring-2 focus-visible:ring-[#C5A059]/60">
                            <span>View Projects</span>
                            <svg class="w-4 h-4 text-[#C5A059] shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M17 8l4 4m0 0l-4 4m4-4H3" />
                            </svg>
                        </a>
                    @endif

                    @foreach ($externalLinks as $linkItem)
                        <a href="{{ trim((string) $linkItem->url) }}"
                           target="_blank"
                           rel="noopener noreferrer"
                           class="inline-flex items-center gap-1.5 px-3.5 py-2.5 rounded-lg bg-transparent hover:bg-white/[0.05] text-slate-300 hover:text-white border border-white/[0.08] font-medium text-xs transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-[#C5A059]/60">
                            <span>{{ $linkItem->label }}</span>
                            <svg class="w-3.5 h-3.5 text-[#C5A059] shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14" />
                            </svg>
                        </a>
                    @endforeach
                </div>
            </div>

            <!-- Dynamic Profile Photo Presentation -->
            @if ($hasPhoto)
                <div class="dt-hero-enter lg:col-span-4 flex justify-start lg:justify-end order-1 lg:order-2" style="--dt-delay: 110ms;" data-portfolio-avatar>
                    <div class="relative w-36 h-36 sm:w-48 sm:h-48 lg:w-64 lg:h-64 rounded-2xl overflow-hidden bg-[#111622] border border-white/[0.12] ring-1 ring-[#C5A059]/25 shadow-2xl">
                        <img src="{{ $avatarUrl }}"
                             alt="{{ $ownerName }}"
                             loading="eager"
                             decoding="async"
                             class="w-full h-full object-cover transition-transform duration-500 hover:scale-[1.03]"
                             onerror="this.closest('[data-portfolio-avatar]')?.classList.add('hidden');">
                    </div>
                </div>
            @endif
        </div>
    </div>
</section>
