@props([
    'skills',
    'sectionTitle' => 'Skills',
    'sectionId' => 'skills',
])

<section id="{{ $sectionId }}" class="py-14 sm:py-16 border-t border-white/[0.08] bg-[#0D111A]/60 scroll-mt-20">
    <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 space-y-8">
        <div class="dt-reveal flex flex-col sm:flex-row sm:items-end sm:justify-between gap-2">
            <div class="space-y-1.5">
                <p class="font-mono text-[11px] uppercase tracking-[0.18em] text-[#C5A059]">Capabilities</p>
                <h2 class="text-2xl sm:text-3xl font-semibold text-white tracking-tight">{{ $sectionTitle }}</h2>
            </div>

            @if ($skills->isNotEmpty())
                <p class="font-mono text-xs text-slate-400">
                    {{ $skills->count() }} {{ \Illuminate\Support\Str::plural('skill', $skills->count()) }}
                </p>
            @endif
        </div>

        <div class="dt-reveal p-6 sm:p-7 rounded-2xl bg-[#111622] border border-white/[0.08]">
            @if ($skills->isNotEmpty())
                <ul class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 gap-3">
                    @foreach ($skills as $index => $skill)
                        <li class="flex items-center gap-2.5 px-3.5 py-2.5 rounded-xl bg-[#090C12] border border-white/[0.08] hover:border-[#C5A059]/45 transition-colors">
                            <span class="w-1.5 h-1.5 rounded-full bg-[#C5A059] shrink-0" aria-hidden="true"></span>
                            <span class="text-xs sm:text-sm font-medium text-slate-100 truncate">{{ $skill->name }}</span>
                        </li>
                    @endforeach
                </ul>
            @else
                <p class="text-sm text-slate-400 leading-relaxed">
                    No skills have been added yet.
                </p>
            @endif
        </div>
    </div>
</section>
