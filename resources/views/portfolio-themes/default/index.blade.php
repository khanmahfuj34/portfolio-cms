@php
    $ownerName = trim((string) ($profile?->full_name ?: $portfolio->name ?: 'Portfolio'));
    $headline = trim((string) ($profile?->professional_title ?? ''));
    $bioText = trim((string) ($profile?->bio ?? ''));
    $portfolioDescription = trim((string) ($portfolio->description ?? ''));
    $location = trim((string) ($profile?->location ?? ''));
    $publicEmail = trim((string) ($profile?->email ?? ''));
    $avatarUrl = $profile?->photoUrl();

    $visibleNav = ($navItems ?? collect())->values();
    $projectsCollection = ($projects ?? collect())->values();
    $skillsCollection = ($skills ?? collect())->values();

    $externalLinks = $visibleNav->filter(
        fn ($item) => ! $item->section_key && is_string($item->url) && preg_match('/^https?:\/\//i', trim($item->url))
    )->values();

    $aboutItem = $visibleNav->first(fn ($item) => strtolower((string) $item->section_key) === 'about');
    $customSections = $visibleNav->filter(
        fn ($item) => $item->section_key && ! in_array(strtolower((string) $item->section_key), ['home', 'about'], true)
    );

    $hasProjectsSection = $customSections->contains(fn ($item) => strtolower((string) $item->section_key) === 'projects');
    $hasSkillsSection = $customSections->contains(fn ($item) => strtolower((string) $item->section_key) === 'skills');
    $hasContactSection = $customSections->contains(fn ($item) => strtolower((string) $item->section_key) === 'contact');

    $sectionsToRender = $customSections->values();
    if (! $hasProjectsSection && $projectsCollection->isNotEmpty()) {
        $sectionsToRender->push((object) ['section_key' => 'projects', 'label' => 'Projects']);
    }
    if (! $hasSkillsSection && $skillsCollection->isNotEmpty()) {
        $sectionsToRender->push((object) ['section_key' => 'skills', 'label' => 'Skills']);
    }
    if (! $hasContactSection) {
        $sectionsToRender->push((object) ['section_key' => 'contact', 'label' => 'Get In Touch']);
    }

    $contactSection = $sectionsToRender->first(fn ($item) => strtolower((string) $item->section_key) === 'contact');
    $contactSectionId = $contactSection?->section_key ?: 'contact';
    $renderedContactForm = false;

    $isPreviewMode = ! empty($isPreview);
    $contactAction = '';
    if (! $isPreviewMode) {
        $domainService = app(\App\Services\PortfolioDomainService::class);
        if (! $domainService->isBaseHost(request()->getHost())) {
            $contactAction = '/contact';
        } elseif (config('portfolio.legacy_slug_fallback', true) && ! empty($portfolio->slug)) {
            $contactAction = route('portfolio.contact', ['slug' => $portfolio->slug], false);
        }
    }

    $hasAboutContent = $aboutItem !== null
        || $bioText !== ''
        || $portfolioDescription !== ''
        || $headline !== ''
        || $location !== ''
        || $publicEmail !== '';

    $metaDescription = $bioText !== ''
        ? $bioText
        : ($portfolioDescription !== '' ? $portfolioDescription : $ownerName . ' Portfolio');
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="dt-theme-root h-full scroll-smooth">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    @if ($isPreviewMode)
        <meta name="referrer" content="no-referrer">
        <meta name="robots" content="noindex, nofollow">
    @endif
    <meta name="description" content="{{ \Illuminate\Support\Str::limit($metaDescription, 160) }}">

    <title>{{ $ownerName }}{{ $headline !== '' ? ' | ' . $headline : ' | Portfolio' }}</title>

    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=instrument-sans:400,500,600,700|jetbrains-mono:400,500" rel="stylesheet" />

    <script>document.documentElement.classList.add('dt-js');</script>

    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/portfolio-themes/default.css', 'resources/js/portfolio-themes/default.js'])
    @else
        <script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>
    @endif
</head>
<body class="dt-body min-h-full flex flex-col antialiased selection:bg-[#C5A059]/25 selection:text-[#E2C78E]">

    <div class="dt-progress-bar" data-dt-progress aria-hidden="true"></div>

    @if ($isPreviewMode)
        <div class="bg-amber-500/10 border-b border-amber-500/20 px-4 py-2 text-center text-xs font-medium text-amber-300 flex flex-wrap items-center justify-center gap-2 relative z-50">
            <span class="inline-block w-1.5 h-1.5 rounded-full bg-amber-400"></span>
            <span>Admin Preview Mode: This portfolio is currently in <strong>Draft</strong> and is not publicly visible.</span>
            @if (auth('super_admin')->user()?->isSuperAdmin())
                <a href="{{ app(\App\Services\PortfolioDomainService::class)->baseUrlFor('/admin/profiles', request()) }}"
                   class="underline hover:text-amber-100 ml-1 focus:outline-none focus-visible:ring-2 focus-visible:ring-[#C5A059] rounded">
                    Back to dashboard
                </a>
            @elseif (auth('admin')->user()?->isAdmin())
                <a href="{{ app(\App\Services\PortfolioDomainService::class)->baseUrlFor('/dashboard/portfolios', request()) }}"
                   class="underline hover:text-amber-100 ml-1 focus:outline-none focus-visible:ring-2 focus-visible:ring-[#C5A059] rounded">
                    Back to dashboard
                </a>
            @endif
        </div>
    @endif

    @include('portfolio-themes.default.partials.navbar', [
        'portfolio' => $portfolio,
        'profile' => $profile,
        'navItems' => $visibleNav,
        'ownerName' => $ownerName,
        'headline' => $headline,
    ])

    <main class="flex-1 relative">
        <div class="dt-backdrop-grid pointer-events-none absolute inset-x-0 top-0 h-[34rem] -z-10" aria-hidden="true"></div>

        @include('portfolio-themes.default.partials.hero', [
            'portfolio' => $portfolio,
            'profile' => $profile,
            'ownerName' => $ownerName,
            'headline' => $headline,
            'bioText' => $bioText,
            'portfolioDescription' => $portfolioDescription,
            'location' => $location,
            'avatarUrl' => $avatarUrl,
            'projectsCount' => $projectsCollection->count(),
            'contactSectionId' => $contactSectionId,
            'externalLinks' => $externalLinks,
        ])

        @if ($hasAboutContent)
            @include('portfolio-themes.default.partials.about', [
                'portfolio' => $portfolio,
                'profile' => $profile,
                'ownerName' => $ownerName,
                'headline' => $headline,
                'bioText' => $bioText,
                'portfolioDescription' => $portfolioDescription,
                'location' => $location,
                'publicEmail' => $publicEmail,
                'externalLinks' => $externalLinks,
                'sectionTitle' => $aboutItem?->label ?: 'About',
                'sectionId' => $aboutItem?->section_key ?: 'about',
            ])
        @endif

        @foreach ($sectionsToRender as $sectionItem)
            @php
                $sectionKey = strtolower((string) $sectionItem->section_key);
            @endphp

            @if ($sectionKey === 'projects')
                @include('portfolio-themes.default.partials.projects', [
                    'projects' => $projectsCollection,
                    'sectionTitle' => $sectionItem->label,
                    'sectionId' => $sectionItem->section_key,
                ])
            @elseif ($sectionKey === 'skills')
                @include('portfolio-themes.default.partials.skills', [
                    'skills' => $skillsCollection,
                    'sectionTitle' => $sectionItem->label,
                    'sectionId' => $sectionItem->section_key,
                ])
            @elseif ($sectionKey === 'contact' && ! $renderedContactForm)
                @php
                    $renderedContactForm = true;
                @endphp
                @include('portfolio-themes.default.partials.contact', [
                    'sectionId' => $sectionItem->section_key,
                    'sectionTitle' => $sectionItem->label,
                    'location' => $location,
                    'publicEmail' => $publicEmail,
                    'contactAction' => $contactAction,
                    'isPreviewMode' => $isPreviewMode,
                ])
            @elseif ($sectionKey !== 'contact')
                <section id="{{ $sectionItem->section_key }}" class="py-14 sm:py-16 border-t border-white/[0.08] scroll-mt-20">
                    <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6 dt-reveal">
                        <div class="space-y-1.5">
                            <p class="font-mono text-[11px] uppercase tracking-[0.18em] text-[#C5A059]">Section</p>
                            <h2 class="text-2xl sm:text-3xl font-semibold text-white tracking-tight">{{ $sectionItem->label }}</h2>
                        </div>
                        <div class="p-6 rounded-2xl bg-[#111622] border border-white/[0.08] max-w-2xl">
                            <p class="text-sm text-slate-400 leading-relaxed">
                                No items have been added to {{ $sectionItem->label }} yet.
                            </p>
                        </div>
                    </div>
                </section>
            @endif
        @endforeach
    </main>

    @include('portfolio-themes.default.partials.footer', [
        'portfolio' => $portfolio,
        'profile' => $profile,
        'ownerName' => $ownerName,
        'headline' => $headline,
        'navItems' => $visibleNav,
        'externalLinks' => $externalLinks,
    ])

</body>
</html>
