@props([
    'projects',
    'sectionTitle' => 'Projects',
    'sectionId' => 'projects',
])

<section id="{{ $sectionId }}" class="py-14 sm:py-16 border-t border-white/[0.08] scroll-mt-20">
    <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 space-y-8">
        <div class="dt-reveal flex flex-col sm:flex-row sm:items-end sm:justify-between gap-2">
            <div class="space-y-1.5">
                <p class="font-mono text-[11px] uppercase tracking-[0.18em] text-[#C5A059]">Selected Work</p>
                <h2 class="text-2xl sm:text-3xl font-semibold text-white tracking-tight">{{ $sectionTitle }}</h2>
            </div>

            @if ($projects->isNotEmpty())
                <p class="font-mono text-xs text-slate-400">
                    {{ $projects->count() }} {{ \Illuminate\Support\Str::plural('project', $projects->count()) }}
                </p>
            @endif
        </div>

        @if ($projects->isNotEmpty())
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                @foreach ($projects as $index => $project)
                    @php
                        $technologies = is_array($project->technologies)
                            ? array_values(array_filter($project->technologies, fn ($t) => is_string($t) && trim($t) !== ''))
                            : [];
                        $liveUrl = is_string($project->live_url) && preg_match('/^https?:\/\//i', trim($project->live_url))
                            ? trim($project->live_url)
                            : null;
                        $githubUrl = is_string($project->github_url) && preg_match('/^https?:\/\//i', trim($project->github_url))
                            ? trim($project->github_url)
                            : null;
                        $thumbnail = is_string($project->thumbnail)
                            && preg_match('/^(?:https?:\/\/|\/(?!\/))/i', trim($project->thumbnail))
                            ? trim($project->thumbnail)
                            : null;
                        $delay = min(($index % 4) * 60, 180);
                    @endphp

                    <article class="dt-reveal dt-card group flex flex-col rounded-2xl bg-[#111622] border border-white/[0.08] hover:border-[#C5A059]/35 overflow-hidden"
                             style="--dt-delay: {{ $delay }}ms;">
                        @if ($thumbnail)
                            <div class="aspect-video w-full overflow-hidden bg-[#090C12] border-b border-white/[0.08]" data-project-thumb>
                                <img src="{{ $thumbnail }}"
                                     alt="{{ $project->title }}"
                                     loading="lazy"
                                     decoding="async"
                                     onerror="this.closest('[data-project-thumb]')?.classList.add('hidden')"
                                     class="w-full h-full object-cover transition-transform duration-500 group-hover:scale-[1.03]">
                            </div>
                        @endif

                        <div class="p-6 flex-1 flex flex-col justify-between gap-5">
                            <div class="space-y-3">
                                <div class="flex items-start justify-between gap-3">
                                    <h3 class="text-base sm:text-lg font-semibold text-white tracking-tight leading-snug group-hover:text-[#E2C78E] transition-colors">
                                        {{ $project->title }}
                                    </h3>

                                    @if ($project->is_featured)
                                        <span class="shrink-0 inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-medium bg-[#C5A059]/12 text-[#E2C78E] border border-[#C5A059]/30">
                                            <span class="w-1 h-1 rounded-full bg-[#C5A059]" aria-hidden="true"></span>
                                            <span>Featured</span>
                                        </span>
                                    @endif
                                </div>

                                @if ($project->description)
                                    <p class="text-xs sm:text-sm text-slate-300 leading-relaxed whitespace-pre-line font-normal max-w-prose">
                                        {{ $project->description }}
                                    </p>
                                @endif
                            </div>

                            <div class="space-y-4">
                                @if (count($technologies) > 0)
                                    <div class="flex flex-wrap gap-1.5">
                                        @foreach ($technologies as $tech)
                                            <span class="px-2.5 py-1 rounded-md bg-[#090C12] border border-white/[0.08] text-[11px] font-medium text-slate-300">
                                                {{ $tech }}
                                            </span>
                                        @endforeach
                                    </div>
                                @endif

                                @if ($liveUrl || $githubUrl)
                                    <div class="pt-4 border-t border-white/[0.08] flex flex-wrap items-center gap-4 text-xs">
                                        @if ($liveUrl)
                                            <a href="{{ $liveUrl }}"
                                               target="_blank"
                                               rel="noopener noreferrer"
                                               class="inline-flex items-center gap-1.5 font-semibold text-[#C5A059] hover:text-[#E2C78E] transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-[#C5A059] rounded">
                                                <span>Live Demo</span>
                                                <svg class="w-3.5 h-3.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14" />
                                                </svg>
                                            </a>
                                        @endif

                                        @if ($githubUrl)
                                            <a href="{{ $githubUrl }}"
                                               target="_blank"
                                               rel="noopener noreferrer"
                                               class="inline-flex items-center gap-1.5 font-medium text-slate-300 hover:text-white transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-[#C5A059] rounded">
                                                <svg class="w-3.5 h-3.5 text-slate-400 shrink-0" fill="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                                    <path fill-rule="evenodd" d="M12 2C6.477 2 2 6.484 2 12.017c0 4.425 2.865 8.18 6.839 9.504.5.092.682-.217.682-.483 0-.237-.008-.868-.013-1.703-2.782.605-3.369-1.343-3.369-1.343-.454-1.158-1.11-1.466-1.11-1.466-.908-.62.069-.608.069-.608 1.003.07 1.53 1.032 1.53 1.032.892 1.53 2.341 1.088 2.91.832.092-.647.35-1.088.636-1.338-2.22-.253-4.555-1.113-4.555-4.951 0-1.093.39-1.988 1.029-2.688-.103-.253-.446-1.272.098-2.65 0 0 .84-.27 2.75 1.026A9.564 9.564 0 0112 6.844c.85.004 1.705.115 2.504.337 1.909-1.296 2.747-1.027 2.747-1.027.546 1.379.202 2.398.1 2.651.64.7 1.028 1.595 1.028 2.688 0 3.848-2.339 4.695-4.566 4.943.359.309.678.92.678 1.855 0 1.338-.012 2.419-.012 2.747 0 .268.18.58.688.482A10.019 10.019 0 0022 12.017C22 6.484 17.522 2 12 2z" clip-rule="evenodd" />
                                                </svg>
                                                <span>GitHub</span>
                                            </a>
                                        @endif
                                    </div>
                                @endif
                            </div>
                        </div>
                    </article>
                @endforeach
            </div>
        @else
            <div class="dt-reveal p-6 rounded-2xl bg-[#111622] border border-white/[0.08]">
                <p class="text-sm text-slate-400 leading-relaxed">
                    No projects have been published yet.
                </p>
            </div>
        @endif
    </div>
</section>
