@php
    $errors ??= new \Illuminate\Support\ViewErrorBag();
    $actionUrl = is_string($action ?? null) ? trim($action) : '';
    $isPreviewMode = ! empty($isPreview);
    $themeVariant = in_array(($variant ?? 'default'), ['default', 'rifah-modern'], true)
        ? $variant
        : 'default';
    $prefix = is_string($idPrefix ?? null) && trim($idPrefix) !== ''
        ? trim($idPrefix)
        : 'portfolio-contact';
    $formHeading = $heading ?? null;
    $formSubheading = $subheading ?? null;
    $submitText = is_string($submitLabel ?? null) && trim($submitLabel) !== ''
        ? trim($submitLabel)
        : 'Send Message';

    $presets = [
        'default' => [
            'wrapper' => 'rounded-xl bg-[#131720] border border-white/10 p-6 sm:p-8 space-y-6',
            'heading' => 'text-lg font-semibold text-white tracking-tight',
            'subheading' => 'text-xs sm:text-sm text-slate-400 mt-1',
            'form' => 'space-y-5',
            'label' => 'block text-xs font-medium text-slate-300 mb-1.5',
            'input' => 'w-full rounded-lg bg-[#0D0F14] border border-white/10 px-3.5 py-2.5 text-sm text-white placeholder-slate-500 transition-colors focus:outline-none focus:border-[#C5A059] focus:ring-2 focus:ring-[#C5A059]/25',
            'inputError' => 'border-rose-500/60 focus:border-rose-400 focus:ring-rose-500/20',
            'textarea' => 'w-full rounded-lg bg-[#0D0F14] border border-white/10 px-3.5 py-2.5 text-sm text-white placeholder-slate-500 transition-colors focus:outline-none focus:border-[#C5A059] focus:ring-2 focus:ring-[#C5A059]/25 resize-y min-h-[130px]',
            'error' => 'mt-1.5 text-xs text-rose-400',
            'button' => 'inline-flex items-center justify-center gap-2 rounded-lg bg-[#C5A059] hover:bg-[#B69149] px-5 py-2.5 text-xs sm:text-sm font-semibold text-[#0D0F14] transition-colors focus:outline-none focus:ring-2 focus:ring-[#C5A059]/40 disabled:opacity-50 disabled:cursor-not-allowed cursor-pointer',
            'alertSuccess' => 'rounded-lg bg-emerald-500/10 border border-emerald-500/25 px-4 py-3 text-xs sm:text-sm text-emerald-300',
            'alertError' => 'rounded-lg bg-rose-500/10 border border-rose-500/25 px-4 py-3 text-xs sm:text-sm text-rose-300',
            'previewNote' => 'rounded-lg bg-amber-500/10 border border-amber-500/25 px-4 py-2.5 text-xs text-amber-300',
        ],
        'rifah-modern' => [
            'wrapper' => 'rounded-2xl bg-surface border border-ink/10 p-6 sm:p-8 space-y-6',
            'heading' => 'font-display text-xl font-bold text-ink tracking-tight',
            'subheading' => 'text-sm text-muted mt-1',
            'form' => 'space-y-5',
            'label' => 'block text-xs sm:text-sm font-medium text-ink mb-1.5',
            'input' => 'w-full rounded-lg bg-paper border border-ink/15 px-3.5 py-2.5 text-sm text-ink placeholder-muted/70 transition-colors focus:outline-none focus:border-[#C2542D] focus:ring-2 focus:ring-[#C2542D]/20',
            'inputError' => 'border-red-500/60 focus:border-red-500 focus:ring-red-500/20',
            'textarea' => 'w-full rounded-lg bg-paper border border-ink/15 px-3.5 py-2.5 text-sm text-ink placeholder-muted/70 transition-colors focus:outline-none focus:border-[#C2542D] focus:ring-2 focus:ring-[#C2542D]/20 resize-y min-h-[130px]',
            'error' => 'mt-1.5 text-xs text-[#C2542D]',
            'button' => 'inline-flex items-center justify-center gap-2 rounded-lg bg-[#C2542D] hover:bg-[#C2542D]/90 px-6 py-3 text-sm font-medium text-white shadow-sm transition-all active:scale-[0.98] focus:outline-none focus:ring-2 focus:ring-[#C2542D]/35 disabled:opacity-50 disabled:cursor-not-allowed cursor-pointer',
            'alertSuccess' => 'rounded-xl bg-emerald-500/10 border border-emerald-500/30 px-4 py-3 text-sm text-emerald-700 dark:text-emerald-300',
            'alertError' => 'rounded-xl bg-[#C2542D]/10 border border-[#C2542D]/30 px-4 py-3 text-sm text-[#C2542D]',
            'previewNote' => 'rounded-xl bg-[#C79A45]/12 border border-[#C79A45]/30 px-4 py-2.5 text-xs text-ink',
        ],
    ];

    $styles = array_merge($presets[$themeVariant], is_array($classes ?? null) ? $classes : []);
    $isFormDisabled = $isPreviewMode || $actionUrl === '';
@endphp

<div class="{{ $styles['wrapper'] }}" data-contact-form-container>
    @if ($formHeading || $formSubheading)
        <div>
            @if ($formHeading)
                <h3 class="{{ $styles['heading'] }}">{{ $formHeading }}</h3>
            @endif
            @if ($formSubheading)
                <p class="{{ $styles['subheading'] }}">{{ $formSubheading }}</p>
            @endif
        </div>
    @endif

    @if (session('contact_success'))
        <div role="status" aria-live="polite" class="{{ $styles['alertSuccess'] }}">
            {{ session('contact_success') }}
        </div>
    @endif

    @if (session('contact_error'))
        <div role="alert" aria-live="assertive" class="{{ $styles['alertError'] }}">
            {{ session('contact_error') }}
        </div>
    @endif

    @error('website')
        <div role="alert" aria-live="assertive" class="{{ $styles['alertError'] }}">
            {{ $message }}
        </div>
    @enderror

    @if ($isPreviewMode)
        <div role="status" class="{{ $styles['previewNote'] }}">
            Preview mode is active. Sending messages is disabled until viewed on the live portfolio.
        </div>
    @endif

    <form method="POST"
          action="{{ $actionUrl !== '' ? $actionUrl : '#contact' }}"
          class="{{ $styles['form'] }}"
          novalidate>
        @csrf

        {{-- Honeypot trap: accessible to automated bots while hidden from visual and assistive users --}}
        <div aria-hidden="true" style="position:absolute;left:-10000px;top:auto;width:1px;height:1px;overflow:hidden;">
            <label for="{{ $prefix }}-website">Website</label>
            <input type="text"
                   id="{{ $prefix }}-website"
                   name="website"
                   value=""
                   tabindex="-1"
                   autocomplete="off">
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 sm:gap-5">
            <div>
                <label for="{{ $prefix }}-name" class="{{ $styles['label'] }}">
                    Name <span aria-hidden="true">*</span>
                </label>
                <input type="text"
                       id="{{ $prefix }}-name"
                       name="name"
                       value="{{ old('name') }}"
                       maxlength="100"
                       required
                       autocomplete="name"
                       placeholder="Your name"
                       aria-invalid="{{ $errors->has('name') ? 'true' : 'false' }}"
                       @if ($errors->has('name')) aria-describedby="{{ $prefix }}-name-error" @endif
                       @disabled($isFormDisabled)
                       class="{{ $styles['input'] }} {{ $errors->has('name') ? $styles['inputError'] : '' }}">
                @error('name')
                    <p id="{{ $prefix }}-name-error" role="alert" class="{{ $styles['error'] }}">
                        {{ $message }}
                    </p>
                @enderror
            </div>

            <div>
                <label for="{{ $prefix }}-email" class="{{ $styles['label'] }}">
                    Email <span aria-hidden="true">*</span>
                </label>
                <input type="email"
                       id="{{ $prefix }}-email"
                       name="email"
                       value="{{ old('email') }}"
                       maxlength="255"
                       required
                       autocomplete="email"
                       placeholder="you@example.com"
                       aria-invalid="{{ $errors->has('email') ? 'true' : 'false' }}"
                       @if ($errors->has('email')) aria-describedby="{{ $prefix }}-email-error" @endif
                       @disabled($isFormDisabled)
                       class="{{ $styles['input'] }} {{ $errors->has('email') ? $styles['inputError'] : '' }}">
                @error('email')
                    <p id="{{ $prefix }}-email-error" role="alert" class="{{ $styles['error'] }}">
                        {{ $message }}
                    </p>
                @enderror
            </div>
        </div>

        <div>
            <label for="{{ $prefix }}-subject" class="{{ $styles['label'] }}">
                Subject <span aria-hidden="true">*</span>
            </label>
            <input type="text"
                   id="{{ $prefix }}-subject"
                   name="subject"
                   value="{{ old('subject') }}"
                   maxlength="200"
                   required
                   placeholder="What is this regarding?"
                   aria-invalid="{{ $errors->has('subject') ? 'true' : 'false' }}"
                   @if ($errors->has('subject')) aria-describedby="{{ $prefix }}-subject-error" @endif
                   @disabled($isFormDisabled)
                   class="{{ $styles['input'] }} {{ $errors->has('subject') ? $styles['inputError'] : '' }}">
            @error('subject')
                <p id="{{ $prefix }}-subject-error" role="alert" class="{{ $styles['error'] }}">
                    {{ $message }}
                </p>
            @enderror
        </div>

        <div>
            <label for="{{ $prefix }}-message" class="{{ $styles['label'] }}">
                Message <span aria-hidden="true">*</span>
            </label>
            <textarea id="{{ $prefix }}-message"
                      name="message"
                      rows="5"
                      maxlength="5000"
                      required
                      placeholder="Write your message here..."
                      aria-invalid="{{ $errors->has('message') ? 'true' : 'false' }}"
                      @if ($errors->has('message')) aria-describedby="{{ $prefix }}-message-error" @endif
                      @disabled($isFormDisabled)
                      class="{{ $styles['textarea'] }} {{ $errors->has('message') ? $styles['inputError'] : '' }}">{{ old('message') }}</textarea>
            @error('message')
                <p id="{{ $prefix }}-message-error" role="alert" class="{{ $styles['error'] }}">
                    {{ $message }}
                </p>
            @enderror
        </div>

        <div class="pt-1 flex flex-wrap items-center justify-between gap-3">
            <button type="submit"
                    @disabled($isFormDisabled)
                    class="{{ $styles['button'] }}">
                <span>{{ $submitText }}</span>
                <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 12L3.269 3.126A59.768 59.768 0 0121.485 12 59.77 59.77 0 013.27 20.876L5.999 12zm0 0h7.5" />
                </svg>
            </button>
        </div>
    </form>
</div>
