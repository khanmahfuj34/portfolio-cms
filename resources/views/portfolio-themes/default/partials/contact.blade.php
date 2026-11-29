@props([
    'sectionId' => 'contact',
    'sectionTitle' => 'Get In Touch',
    'location' => '',
    'publicEmail' => '',
    'contactAction' => '',
    'isPreviewMode' => false,
])

<section id="{{ $sectionId }}" class="py-14 sm:py-16 border-t border-white/[0.08] scroll-mt-20">
    <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 lg:gap-10 items-start">
            <div class="dt-reveal lg:col-span-5 space-y-5">
                <div class="space-y-1.5">
                    <p class="font-mono text-[11px] uppercase tracking-[0.18em] text-[#C5A059]">Contact</p>
                    <h2 class="text-2xl sm:text-3xl font-semibold text-white tracking-tight">{{ $sectionTitle }}</h2>
                </div>

                <p class="text-sm sm:text-base text-slate-400 leading-relaxed max-w-md">
                    Have a question, project idea, or opportunity in mind? Send a message directly using the form.
                </p>

                @if ($location !== '' || $publicEmail !== '')
                    <div class="space-y-3 pt-1">
                        @if ($publicEmail !== '')
                            <div class="flex items-center gap-3 p-4 rounded-xl bg-[#111622] border border-white/[0.08]">
                                <span class="w-9 h-9 rounded-lg bg-[#C5A059]/12 text-[#C5A059] flex items-center justify-center shrink-0">
                                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
                                    </svg>
                                </span>
                                <div class="min-w-0">
                                    <p class="text-[11px] text-slate-500">Email</p>
                                    <a href="mailto:{{ $publicEmail }}"
                                       class="text-xs sm:text-sm font-medium text-slate-200 hover:text-[#E2C78E] transition-colors break-all">
                                        {{ $publicEmail }}
                                    </a>
                                </div>
                            </div>
                        @endif

                        @if ($location !== '')
                            <div class="flex items-center gap-3 p-4 rounded-xl bg-[#111622] border border-white/[0.08]">
                                <span class="w-9 h-9 rounded-lg bg-[#C5A059]/12 text-[#C5A059] flex items-center justify-center shrink-0">
                                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" />
                                    </svg>
                                </span>
                                <div class="min-w-0">
                                    <p class="text-[11px] text-slate-500">Location</p>
                                    <p class="text-xs sm:text-sm font-medium text-slate-200">{{ $location }}</p>
                                </div>
                            </div>
                        @endif
                    </div>
                @endif
            </div>

            <div class="dt-reveal lg:col-span-7" style="--dt-delay: 90ms;">
                @include('portfolio.partials.contact-form', [
                    'action' => $contactAction,
                    'variant' => 'default',
                    'isPreview' => $isPreviewMode,
                    'idPrefix' => 'default-portfolio-contact',
                    'subheading' => 'Your message will be delivered directly to the portfolio owner.',
                    'classes' => [
                        'wrapper' => 'rounded-2xl bg-[#111622] border border-white/[0.08] p-6 sm:p-7 space-y-6',
                        'input' => 'w-full rounded-lg bg-[#090C12] border border-white/10 px-3.5 py-2.5 text-sm text-white placeholder-slate-500 transition-colors focus:outline-none focus:border-[#C5A059] focus:ring-2 focus:ring-[#C5A059]/25',
                        'textarea' => 'w-full rounded-lg bg-[#090C12] border border-white/10 px-3.5 py-2.5 text-sm text-white placeholder-slate-500 transition-colors focus:outline-none focus:border-[#C5A059] focus:ring-2 focus:ring-[#C5A059]/25 resize-y min-h-[130px]',
                    ],
                ])
            </div>
        </div>
    </div>
</section>
