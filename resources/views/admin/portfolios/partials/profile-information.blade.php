@php
    $currentPhotoUrl = isset($portfolio) ? $portfolio->profile?->photoUrl() : null;
    $hasPhotoError = isset($errors) && $errors->has('profile_photo');
@endphp

<div class="rounded-xl bg-surface border border-line p-6 sm:p-7 space-y-6">

    <!-- Section header -->
    <div class="flex items-start gap-3 pb-5 border-b border-line">
        <div class="w-9 h-9 rounded-md bg-brass-wash text-brass-ink flex items-center justify-center flex-shrink-0">
            <svg class="w-[18px] h-[18px]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                <path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
            </svg>
        </div>
        <div class="min-w-0">
            <h3 class="text-sm font-medium text-ink">Owner Profile Information</h3>
            <p class="text-xs text-ink-mute mt-0.5 leading-relaxed">
                Bio and contact details shown within this portfolio.
            </p>
        </div>
    </div>

    <!-- Notice -->
    <div class="p-3.5 rounded-lg bg-brass-wash/60 border border-[#E7DCC1] text-xs flex items-start gap-2.5">
        <svg class="w-4 h-4 text-brass-ink flex-shrink-0 mt-px" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
            <path stroke-linecap="round" stroke-linejoin="round" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
        </svg>
        <p class="min-w-0 leading-relaxed text-ink-soft">
            @if (auth()->user()?->isSuperAdmin())
                <span class="font-medium text-ink">Admin managed.</span>
                Portfolio owners do not have login access. Profile data is edited here by the Super Admin.
            @else
                <span class="font-medium text-ink">Public portfolio profile.</span>
                Update the public contact and biography details displayed on this portfolio.
            @endif
        </p>
    </div>

    <div class="space-y-4">
        <x-admin.form.input
            label="Owner full name"
            name="full_name"
            id="owner-fullname-input"
            :value="isset($portfolio) ? $portfolio->profile?->full_name : null"
            placeholder="Individual or studio name"
            :required="true"
            helper="Displayed as the portfolio owner."
        />

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <x-admin.form.input
                label="Professional title"
                name="professional_title"
                id="owner-title-input"
                :value="isset($portfolio) ? $portfolio->profile?->professional_title : null"
                placeholder="Principal architect"
                helper="Headline or specialization."
            />

            <x-admin.form.input
                label="Public contact email"
                name="email"
                type="email"
                id="owner-email-input"
                :value="isset($portfolio) ? $portfolio->profile?->email : null"
                placeholder="contact@studio.com"
                helper="Used for public inquiries."
            />
        </div>

        <!-- Profile Photo Upload (immediately before Location) -->
        <div class="space-y-2"
             data-profile-photo-upload
             data-saved-url="{{ $currentPhotoUrl ?? '' }}"
             @if($hasPhotoError) data-server-error="1" @endif>
            <div class="flex items-center justify-between text-xs font-medium text-ink-soft">
                <label for="owner-profile-photo-input" class="cursor-pointer">Profile photo</label>
                <span class="text-[11px] font-normal text-ink-mute">Optional</span>
            </div>

            <div data-photo-dropzone
                 tabindex="0"
                 role="group"
                 aria-label="Profile photo upload"
                 class="group rounded-xl border border-dashed {{ $hasPhotoError ? 'border-[#B4553F]' : 'border-line-strong' }} bg-paper-sunk/40 p-4 transition-colors hover:border-brass focus:outline-none focus:border-brass focus:ring-2 focus:ring-brass/20 focus-within:border-brass focus-within:ring-2 focus-within:ring-brass/20 cursor-pointer">
                <input type="file"
                       id="owner-profile-photo-input"
                       name="profile_photo"
                       accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"
                       aria-describedby="owner-profile-photo-guidance{{ $hasPhotoError ? ' owner-profile-photo-error' : '' }}"
                       aria-invalid="{{ $hasPhotoError ? 'true' : 'false' }}"
                       data-photo-input
                       class="sr-only" />

                <div class="flex flex-col sm:flex-row sm:items-center gap-4">
                    <!-- Square Avatar Preview -->
                    <div class="w-20 h-20 rounded-xl overflow-hidden border border-line bg-surface flex items-center justify-center shrink-0 relative">
                        <img src="{{ $currentPhotoUrl ?? '' }}"
                             alt="Profile photo preview"
                             data-photo-preview-img
                             class="{{ $currentPhotoUrl ? '' : 'hidden' }} w-full h-full object-cover" />
                        <div data-photo-placeholder
                             class="{{ $currentPhotoUrl ? 'hidden' : '' }} flex flex-col items-center justify-center text-ink-mute">
                            <svg class="w-7 h-7" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0zM4.501 20.118a7.5 7.5 0 0114.998 0A17.933 17.933 0 0112 21.75c-2.676 0-5.216-.584-7.499-1.632z" />
                            </svg>
                        </div>
                    </div>

                    <!-- Dropzone Prompt & Controls -->
                    <div class="min-w-0 flex-1 space-y-2.5">
                        <div class="space-y-0.5">
                            <p class="text-xs font-medium text-ink" data-photo-status>
                                {{ $currentPhotoUrl ? 'Current profile photo' : 'Click to upload or drag and drop' }}
                            </p>
                            <p class="text-[11px] text-ink-mute truncate hidden" data-photo-file-meta></p>
                        </div>

                        <div class="flex flex-wrap items-center gap-2">
                            <button type="button"
                                    data-photo-trigger
                                    class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-medium bg-surface text-ink border border-line hover:border-brass hover:bg-paper transition-colors cursor-pointer focus:outline-none focus-visible:ring-2 focus-visible:ring-brass">
                                <svg class="w-3.5 h-3.5 text-brass-ink" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5m-13.5-9L12 3m0 0l4.5 4.5M12 3v13.5" />
                                </svg>
                                <span>{{ $currentPhotoUrl ? 'Replace photo' : 'Choose photo' }}</span>
                            </button>

                            <button type="button"
                                    data-photo-clear
                                    class="hidden inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg text-xs font-medium text-ink-soft hover:text-[#9C4A3E] hover:bg-[#FBF1EF] border border-transparent hover:border-[#E9D2CC] transition-colors cursor-pointer focus:outline-none focus-visible:ring-2 focus-visible:ring-brass">
                                <span>Clear selection</span>
                            </button>
                        </div>

                        @if (isset($portfolio) && $currentPhotoUrl)
                            <label class="inline-flex items-center gap-2 text-[11px] text-ink-soft cursor-pointer select-none pt-0.5">
                                <input type="checkbox"
                                       name="remove_profile_photo"
                                       value="1"
                                       data-photo-remove-checkbox
                                       @checked(old('remove_profile_photo'))
                                       class="rounded border-line-strong text-[#9C4A3E] focus:ring-brass/30">
                                <span>Remove saved photo</span>
                            </label>
                        @endif
                    </div>
                </div>
            </div>

            <!-- Upload Guidance (clear in idle, hover, and focused states) -->
            <div id="owner-profile-photo-guidance"
                 class="rounded-lg bg-paper-sunk/55 border border-line px-3.5 py-2.5 text-[11px] text-ink-soft space-y-1.5 transition-colors">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-x-4 gap-y-1">
                    <p><span class="font-medium text-ink">Allowed formats:</span> JPG, JPEG, PNG, WebP</p>
                    <p><span class="font-medium text-ink">Maximum file size:</span> 5 MB</p>
                    <p><span class="font-medium text-ink">Recommended dimensions:</span> 800 &times; 800 pixels</p>
                    <p><span class="font-medium text-ink">Recommended aspect ratio:</span> 1:1 (Square)</p>
                </div>
                <p class="text-ink-mute pt-0.5 border-t border-line/70">
                    <span class="font-medium text-ink-soft">Image processing:</span> Images are automatically optimized for profile display.
                </p>
            </div>

            <!-- Client-side validation message -->
            <p data-photo-client-error
               role="alert"
               class="hidden text-[11px] text-[#9C4A3E] font-medium flex items-center gap-1">
                <svg class="w-3.5 h-3.5 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                </svg>
                <span data-photo-client-error-text></span>
            </p>

            @if($hasPhotoError)
                <p id="owner-profile-photo-error" role="alert" class="text-[11px] text-[#9C4A3E] font-medium flex items-center gap-1">
                    <svg class="w-3.5 h-3.5 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                    </svg>
                    <span>{{ $errors->first('profile_photo') }}</span>
                </p>
            @endif
        </div>

        <x-admin.form.input
            label="Location"
            name="location"
            id="owner-location-input"
            :value="isset($portfolio) ? $portfolio->profile?->location : null"
            placeholder="City, country"
            helper="Base city or remote availability."
        />

        <x-admin.form.textarea
            label="Professional biography"
            name="bio"
            id="owner-bio-input"
            :value="isset($portfolio) ? $portfolio->profile?->bio : null"
            rows="4"
            placeholder="Background, design philosophy, notable clients, accolades"
            maxlength="5000"
            helper="Shown in the About section of the portfolio."
        />
    </div>
</div>
