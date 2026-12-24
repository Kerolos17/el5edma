@php
    $visitTypes = [
        'home_visit'     => ['label' => __('visits.home_visit'),     'icon' => 'ph-house-simple',   'var' => 'var(--wizard-type-home)'],
        'phone_call'     => ['label' => __('visits.phone_call'),    'icon' => 'ph-phone',          'var' => 'var(--wizard-type-phone)'],
        'church_meeting' => ['label' => __('visits.church_meeting'),   'icon' => 'ph-church',         'var' => 'var(--wizard-type-church)'],
    ];
    $statuses = [
        'great'        => ['label' => __('visits.great'),        'class' => 'is-success'],
        'good'         => ['label' => __('visits.good'),         'class' => 'is-info'],
        'needs_follow' => ['label' => __('visits.needs_follow'), 'class' => 'is-warning'],
        'critical'     => ['label' => __('visits.critical'),     'class' => 'is-error'],
    ];
@endphp

{{-- Single Livewire root --}}
{{-- open is one-way synced from the server via the wizard-open-state event:
     $wire.entangle() here caused a commit ping-pong (~6/s) on every morph. --}}
<div x-data="{
        open: false,
        showConfirmDiscard: false,
        saving: false,
        offlineCount: 0,
        lastFocused: null,
        init() {
            // Listen for offline queue count from the shared module
            window.addEventListener('offlineQueueCount', (e) => {
                this.offlineCount = e.detail?.count ?? 0;
            });
            // Ask the queue for current count on init
            if (window.offlineQueue) {
                window.offlineQueue.count().then(c => { this.offlineCount = c; });
            }
            // Return focus to the opener when the wizard closes
            this.$watch('open', (value) => {
                document.documentElement.classList.toggle('wizard-is-open', value);
                if (!value) {
                    this.showConfirmDiscard = false;
                    this.saving = false;
                    this.restoreFocus();
                }
            });
        },
        openWizard() {
            this.lastFocused = document.activeElement;
            this.showConfirmDiscard = false;
            this.open = true;
            this.$nextTick(() => this.focusFirst());
        },
        focusFirst() {
            const target = this.$el.querySelector('.wizard-sheet-inner button, .wizard-sheet-inner input, .wizard-sheet-inner [tabindex]');
            if (target) target.focus();
        },
        focusables() {
            return Array.from(this.$el.querySelectorAll(
                'button:not([disabled]), input:not([disabled]), select:not([disabled]), textarea:not([disabled]), a[href], [tabindex]:not([tabindex=\'-1\'])'
            )).filter((el) => el.offsetParent !== null);
        },
        trapFocus(event) {
            const items = this.focusables();
            if (items.length === 0) return;
            const first = items[0];
            const last = items[items.length - 1];
            if (event.shiftKey && document.activeElement === first) {
                event.preventDefault();
                last.focus();
            } else if (!event.shiftKey && document.activeElement === last) {
                event.preventDefault();
                first.focus();
            }
        },
        restoreFocus() {
            if (this.lastFocused && document.contains(this.lastFocused)) {
                this.lastFocused.focus();
            }
            this.lastFocused = null;
        },
        trapModal(event, modalId) {
            const root = document.getElementById(modalId);
            if (!root) return;
            const items = Array.from(root.querySelectorAll('button:not([disabled])'))
                .filter((el) => el.getClientRects().length > 0);
            if (items.length === 0) return;
            const first = items[0];
            const last = items[items.length - 1];
            if (event.shiftKey && document.activeElement === first) {
                event.preventDefault();
                last.focus();
            } else if (!event.shiftKey && document.activeElement === last) {
                event.preventDefault();
                first.focus();
            }
        },
        restoreDraftFromStorage() {
            let saved = null;
            try { saved = localStorage.getItem('wizard_draft'); } catch (err) { return; }
            if (!saved) return;
            let draft = null;
            try { draft = JSON.parse(saved); } catch (err) { return; }
            if (draft && draft.hasDraft) this.$wire.call('restoreDraft', draft);
        },
        applyDraft(event) {
            const draft = event && event.detail ? event.detail.draft : null;
            if (draft && draft.hasDraft) this.$wire.call('restoreDraft', draft);
        },
        persistDraft(event) {
            const draft = event && event.detail ? event.detail.draft : null;
            if (!draft) return;
            try { localStorage.setItem('wizard_draft', JSON.stringify(draft)); } catch (err) {}
            this.$wire.set('hasDraft', !!draft.hasDraft);
        },
        clearStoredDraft() {
            try { localStorage.removeItem('wizard_draft'); } catch (err) {}
        },
        requestClose() {
            if (this.$wire.hasDraft) {
                this.showConfirmDiscard = true;
                this.$nextTick(() => document.querySelector('#confirm-discard-modal button')?.focus());
                return;
            }
            this.$wire.forceClose();
        },
        scrollOpts(block) {
            const reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
            return { behavior: reduce ? 'auto' : 'smooth', block: block || 'center' };
        },
        async submitVisit() {
            if (this.saving) return;
            this.saving = true;
            if (!navigator.onLine) {
                const queue = window.__servantOfflineQueue || window.offlineQueue;
                if (queue) {
                    await queue.enqueue({
                        beneficiary_id:     this.$wire.selectedBeneficiaryId,
                        visitType:          this.$wire.visitType,
                        beneficiaryStatus:  this.$wire.beneficiaryStatus,
                        durationMinutes:    this.$wire.durationMinutes,
                        feedback:           this.$wire.feedback,
                        isCritical:         this.$wire.isCritical,
                        needsFamilyLeader:  this.$wire.needsFamilyLeader,
                        needsServiceLeader: this.$wire.needsServiceLeader,
                        queuedAt:           Date.now(),
                        clientUuid:         (window.crypto && window.crypto.randomUUID)
                            ? window.crypto.randomUUID()
                            : ('fallback-' + Date.now() + '-' + Math.floor(Math.random() * 1000000)),
                    });
                    await this.$wire.forceClose();
                    this.$dispatch('toast', { message: '{{ __('web_app.forms.wizard.offline_queued') }}', type: 'warning' });
                }
                this.saving = false;
            } else {
                try {
                    await this.$wire.submit();
                } finally {
                    this.saving = false;
                }
            }
        }
    }"
     @open-wizard.window="openWizard()"
     @open-wizard-for.window="openWizard()"
     @wizard-open.window="restoreDraftFromStorage()"
     @wizard-open-state.window="open = $event.detail.open"
     @confirm-close.window="showConfirmDiscard = true"
     @save-wizard-draft.window="persistDraft($event)"
     @clear-wizard-draft.window="clearStoredDraft()"
     @restore-draft.window="applyDraft($event)"
     @offlineSyncConflict.window="$dispatch('toast', { message: '{{ __('web_app.forms.wizard.offline_conflict') }}', type: 'warning' })"
     @keydown.escape.window="if (showConfirmDiscard) { showConfirmDiscard = false } else if (open) { requestClose() }"
     role="dialog" aria-modal="true" aria-label="{{ __('web_app.actions.record_visit') }}">
    <div class="wizard-container">

    {{-- Overlay (decorative: dialog already labelled + ESC + cancel button dismiss) --}}
    <div x-show="open"
         x-cloak
         aria-hidden="true"
         :inert="!open"
         x-transition:enter="transition ease-out duration-200"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100"
         x-transition:leave="transition ease-in duration-150"
         x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0"
         wire:click="close"
         class="fixed inset-0 z-[150] wizard-overlay">
    </div>

    {{-- Bottom Sheet --}}
    <div x-show="open"
         x-cloak
         class="fixed inset-x-0 z-[160] wizard-sheet-outer"
         :style="{ transform: open ? 'translateY(0)' : 'translateY(100%)' }"
         style="transform: translateY(100%);"
         :inert="!open"
         :aria-hidden="(!open).toString()"
         @keydown.tab="trapFocus($event)"
         @wizard-validation-failed.window="$el.querySelector('.wizard-error-text')?.scrollIntoView(scrollOpts())">

        <div class="rounded-t-[28px] overflow-y-auto overscroll-contain wizard-sheet-inner">

            {{-- Drag Handle --}}
            <div class="flex justify-center pt-3 pb-1">
                <div class="w-10 h-1 rounded-full wizard-drag-handle"></div>
            </div>

            {{-- Step Indicator --}}
            <div class="px-5 pt-2 pb-4" aria-live="polite">
                <div class="flex items-center gap-1 mb-2" role="group" aria-label="{{ __('web_app.forms.wizard.steps') }}">
                    @for($i = 1; $i <= 4; $i++)
                        <div class="w-7 h-7 rounded-full flex items-center justify-center text-xs font-bold flex-shrink-0 transition-all duration-300 wizard-step-dot {{ $step >= $i ? 'is-active' : '' }}"
                             @if($step === $i) aria-current="step" @endif>
                            @if($step > $i)
                                <i class="ph-bold ph-check" aria-hidden="true"></i>
                            @else
                                {{ $i }}
                            @endif
                        </div>
                        @if($i < 4)
                            <div class="step-connector {{ $step > $i ? 'completed' : '' }}"></div>
                        @endif
                    @endfor
                </div>
                <p class="text-xs font-semibold wizard-text-muted mb-1">
                    {{ __('web_app.forms.wizard.step_of', ['current' => $step, 'total' => 4]) }}
                </p>

                {{-- Step Title --}}
                <div class="flex items-center justify-between">
                    <h3 class="font-bold text-lg wizard-step-title">
                        {{ match($step) {
                            1 => __('web_app.forms.wizard.step_beneficiary'),
                            2 => __('web_app.forms.wizard.step_type'),
                            3 => __('web_app.forms.wizard.step_details'),
                            default => __('web_app.forms.wizard.step_summary'),
                        } }}
                    </h3>
                    @if ($offlineCount > 0)
                        <span class="min-w-[20px] min-h-[20px] inline-flex items-center justify-center rounded-full bg-amber-100 text-amber-800 text-xs font-bold px-1.5"
                              aria-label="{{ __('web_app.forms.wizard.pending_offline', ['count' => $offlineCount]) }}"
                              x-text="$wire.offlineCount"></span>
                    @endif
                </div>
            </div>

            {{-- ══════════════════ STEP 1: Select Beneficiary ══════════════════ --}}
            @if($step === 1)
                <div class="px-5 pb-6 space-y-4">

                    @if($selectedBeneficiary)
                        {{-- Selected beneficiary card --}}
                        <div class="wizard-card rounded-2xl px-4 py-3 flex items-center gap-3">
                            <div class="w-11 h-11 rounded-xl overflow-hidden flex-shrink-0">
                                @if($selectedBeneficiary->photo_url)
                                    <img src="{{ $selectedBeneficiary->photo_url }}" class="w-full h-full object-cover" alt="{{ $selectedBeneficiary->full_name }}" loading="lazy" decoding="async" x-data x-on:error="$el.remove()">
                                @else
                                    <div class="w-full h-full flex items-center justify-center font-bold wizard-avatar-fallback">
                                        {{ mb_substr($selectedBeneficiary->full_name, 0, 1) }}
                                    </div>
                                @endif
                            </div>
                            <div class="flex-1 min-w-0">
                                <p class="font-bold text-sm truncate wizard-text-strong">{{ $selectedBeneficiary->full_name }}</p>
                                <p class="text-xs wizard-text-muted">{{ $selectedBeneficiary->code }}</p>
                            </div>
                            <button wire:click="clearBeneficiary"
                                    class="w-11 h-11 rounded-full flex items-center justify-center flex-shrink-0 transition-colors wizard-icon-button"
                                    aria-label="{{ __('web_app.actions.clear_selection') }}">
                                <i class="ph ph-x text-sm wizard-text-muted" aria-hidden="true"></i>
                            </button>
                        </div>
                    @else
                        {{-- Search --}}
                        <div class="relative">
                            <i class="ph ph-magnifying-glass absolute top-1/2 -translate-y-1/2 text-lg pointer-events-none wizard-search-icon" aria-hidden="true"></i>
                            <input wire:model.live.debounce.250ms="beneficiarySearch"
                                   type="search"
                                   enterkeyhint="search"
                                   x-on:focus="$el.scrollIntoView(scrollOpts())"
                                   placeholder="{{ __('web_app.forms.placeholders.search_beneficiary') }}"
                                   class="search-input wizard-search-input"
                                   aria-label="{{ __('web_app.forms.placeholders.search_beneficiary') }}">
                        </div>

                        {{-- Beneficiary List --}}
                        <div class="space-y-2 max-h-64 overflow-y-auto" role="group" aria-label="{{ __('web_app.forms.placeholders.search_beneficiary') }}" tabindex="0">
                            @forelse($beneficiaries as $b)
                                <button wire:click="selectBeneficiary({{ $b->id }})"
                                        class="w-full text-start wizard-card rounded-2xl px-4 py-3 flex items-center gap-3 hover:shadow-md transition-all duration-200 active:scale-[0.98]">
                                    <div class="w-10 h-10 rounded-xl overflow-hidden flex-shrink-0">
                                        @if($b->photo_url)
                                            <img src="{{ $b->photo_url }}" class="w-full h-full object-cover" alt="{{ $b->full_name }}" loading="lazy" decoding="async" x-data x-on:error="$el.remove()">
                                        @else
                                            <div class="w-full h-full flex items-center justify-center font-bold text-sm wizard-avatar-fallback">
                                                {{ mb_substr($b->full_name, 0, 1) }}
                                            </div>
                                        @endif
                                    </div>
                                    <div class="flex-1 min-w-0">
                                        <p class="font-semibold text-sm truncate wizard-text-strong">{{ $b->full_name }}</p>
                                        <p class="text-xs wizard-text-muted">{{ $b->code }}</p>
                                    </div>
                                </button>
                            @empty
                                <div class="text-center py-8">
                                    <i class="ph ph-users text-4xl block mb-2 wizard-text-muted" aria-hidden="true"></i>
                                    <p class="text-sm wizard-text-muted">
                                        {{ $beneficiarySearch ? __('visits.no_records') : __('web_app.forms.placeholders.search_beneficiary') }}
                                    </p>
                                </div>
                            @endforelse
                        </div>
                    @endif

                    @error('selectedBeneficiaryId')
                        <p class="text-sm flex items-center gap-1 wizard-error-text">
                            <i class="ph ph-warning-circle" aria-hidden="true"></i> {{ $message }}
                        </p>
                    @enderror
                </div>
            @endif

            {{-- ══════════════════ STEP 2: Visit Type ══════════════════ --}}
            @if($step === 2)
                <div class="px-5 pb-6 space-y-3" role="radiogroup" aria-label="{{ __('web_app.forms.wizard.step_type') }}">
                    @foreach($visitTypes as $key => $type)
                        <button wire:click="$set('visitType', '{{ $key }}')"
                                role="radio" aria-checked="{{ $visitType === $key ? 'true' : 'false' }}"
                                class="w-full text-start rounded-2xl px-5 py-4 flex items-center gap-4 transition-all duration-200 border-2 wizard-type-card {{ $visitType === $key ? 'is-selected' : '' }}">
                            <div class="w-11 h-11 rounded-xl flex items-center justify-center flex-shrink-0 wizard-type-icon {{ $visitType === $key ? 'is-selected' : '' }}"
                                 style="--type-color: {{ $type['var'] }}">
                                <i class="ph-bold {{ $type['icon'] }} text-xl"></i>
                            </div>
                            <span class="font-bold text-base wizard-type-label {{ $visitType === $key ? 'is-selected' : '' }}">
                                {{ $type['label'] }}
                            </span>
                            @if($visitType === $key)
                                <span class="ms-auto w-5 h-5 rounded-full flex items-center justify-center flex-shrink-0 wizard-check-mark">
                                    <i class="ph-bold ph-check text-white text-xs" aria-hidden="true"></i>
                                </span>
                            @endif
                        </button>
                    @endforeach

                    @error('visitType')
                        <p class="text-sm flex items-center gap-1 wizard-error-text">
                            <i class="ph ph-warning-circle" aria-hidden="true"></i> {{ $message }}
                        </p>
                    @enderror
                </div>
            @endif

            {{-- ══════════════════ STEP 3: Details ══════════════════ --}}
            @if($step === 3)
                <div class="px-5 pb-6 space-y-5">

                    {{-- Beneficiary Status --}}
                    <fieldset>
                        <legend class="text-sm font-bold mb-3 wizard-text-strong">{{ __('visits.beneficiary_status') }}</legend>
                        <div class="grid grid-cols-2 gap-2">
                            @foreach($statuses as $key => $status)
                                <button wire:click="$set('beneficiaryStatus', '{{ $key }}')"
                                        type="button" aria-pressed="{{ $beneficiaryStatus === $key ? 'true' : 'false' }}"
                                        class="py-3 rounded-2xl text-center font-bold text-sm transition-all duration-200 border-2 wizard-status-chip {{ $beneficiaryStatus === $key ? 'is-selected ' . $status['class'] : '' }}">
                                    {{ $status['label'] }}
                                </button>
                            @endforeach
                        </div>
                        @error('beneficiaryStatus')
                            <p class="text-sm mt-1 flex items-center gap-1 wizard-error-text">
                                <i class="ph ph-warning-circle" aria-hidden="true"></i> {{ $message }}
                            </p>
                        @enderror
                    </fieldset>

                    {{-- Duration --}}
                    <div>
                        <label class="text-sm font-bold mb-2 block wizard-text-strong">{{ __('visits.duration_minutes') }}</label>
                        <div class="flex gap-2 flex-wrap">
                            @foreach([15, 30, 45, 60, 90] as $min)
                                <button wire:click="$set('durationMinutes', {{ $min }})"
                                        type="button" aria-pressed="{{ $durationMinutes == $min ? 'true' : 'false' }}"
                                        class="px-4 min-h-[44px] rounded-xl text-sm font-bold transition-all duration-200 border-2 wizard-duration-chip {{ $durationMinutes == $min ? 'is-selected' : '' }}">
                                    {{ $min }}{{ __('visits.minute_suffix') }}
                                </button>
                            @endforeach
                            <input wire:model.live.debounce.150ms="durationMinutes"
                                   type="number" inputmode="numeric" min="1" max="480" placeholder="{{ __('visits.other') }}"
                                   x-on:focus="$el.scrollIntoView(scrollOpts())"
                                   class="w-20 min-h-[44px] px-3 rounded-xl border-2 text-sm text-center font-bold outline-none transition-colors wizard-duration-input"
                                   aria-label="{{ __('visits.duration_minutes') }}">
                        </div>
                    </div>

                    {{-- Notes --}}
                    <div>
                        <label class="text-sm font-bold mb-2 block wizard-text-strong">{{ __('visits.feedback') }}</label>
                        <textarea wire:model.lazy="feedback"
                                  class="form-textarea"
                                  rows="4"
                                  enterkeyhint="done"
                                  x-on:focus="$el.scrollIntoView(scrollOpts())"
                                  placeholder="{{ __('visits.feedback') }}"></textarea>
                    </div>

                    {{-- Critical + Escalation Flags --}}
                    <fieldset class="space-y-2">
                        <legend class="sr-only">{{ __('visits.follow_up_flags') }}</legend>
                        <label class="flex items-center gap-3 wizard-card rounded-2xl px-4 py-3 cursor-pointer wizard-flag-card {{ $isCritical ? 'is-critical' : '' }}">
                            <input wire:model="isCritical" type="checkbox"
                                   class="w-6 h-6 rounded cursor-pointer flex-shrink-0 wizard-checkbox-critical">
                            <div>
                                <p class="font-bold text-sm {{ $isCritical ? 'wizard-error-text' : 'wizard-text-strong' }}">{{ __('visits.is_critical') }}</p>
                                <p class="text-xs wizard-text-muted">{{ __('visits.critical_case_help') }}</p>
                            </div>
                        </label>

                        <label class="flex items-center gap-3 wizard-card rounded-2xl px-4 py-3 cursor-pointer wizard-flag-card {{ $needsFamilyLeader ? 'is-family-leader' : '' }}">
                            <input wire:model="needsFamilyLeader" type="checkbox"
                                   class="w-6 h-6 rounded cursor-pointer flex-shrink-0 wizard-checkbox-warning">
                            <div>
                                <p class="font-bold text-sm {{ $needsFamilyLeader ? 'wizard-text-warning' : 'wizard-text-strong' }}">{{ __('visits.needs_family_leader') }}</p>
                                <p class="text-xs wizard-text-muted">{{ __('visits.needs_family_leader_help') }}</p>
                            </div>
                        </label>

                        <label class="flex items-center gap-3 wizard-card rounded-2xl px-4 py-3 cursor-pointer wizard-flag-card {{ $needsServiceLeader ? 'is-service-leader' : '' }}">
                            <input wire:model="needsServiceLeader" type="checkbox"
                                   class="w-6 h-6 rounded cursor-pointer flex-shrink-0 wizard-checkbox-info">
                            <div>
                                <p class="font-bold text-sm {{ $needsServiceLeader ? 'wizard-text-primary-emph' : 'wizard-text-strong' }}">{{ __('visits.needs_service_leader') }}</p>
                                <p class="text-xs wizard-text-muted">{{ __('visits.needs_service_leader_help') }}</p>
                            </div>
                        </label>
                    </fieldset>

                    {{-- Fellow servants joining this visit (optional) --}}
                    @if ($servantOptions->isNotEmpty())
                        <div>
                            <p class="text-sm font-bold mb-2 block wizard-text-strong">{{ __('visits.participants') }}</p>
                            <p class="text-xs wizard-text-muted mb-2">{{ __('visits.participants_help') }}</p>
                            <fieldset class="space-y-2 max-h-44 overflow-y-auto">
                                <legend class="sr-only">{{ __('visits.participants') }}</legend>
                                @foreach ($servantOptions as $servant)
                                    <label class="flex items-center gap-3 wizard-card rounded-2xl px-4 py-2.5 cursor-pointer">
                                        <input wire:model="participantServants" type="checkbox"
                                            value="{{ $servant->id }}"
                                            class="w-5 h-5 rounded cursor-pointer flex-shrink-0 wizard-checkbox-info">
                                        <span class="font-bold text-sm wizard-text-strong">{{ $servant->name }}</span>
                                    </label>
                                @endforeach
                            </fieldset>
                        </div>
                    @endif
                </div>
            @endif

            {{-- ══════════════════ STEP 4: Summary & Confirm ══════════════════ --}}
            @if($step === 4)
                <div class="px-5 pb-6 space-y-4">

                    {{-- Beneficiary --}}
                    @if($selectedBeneficiary)
                        <div class="wizard-card rounded-2xl px-4 py-3 flex items-center gap-3">
                            <div class="w-10 h-10 rounded-xl overflow-hidden flex-shrink-0">
                                @if($selectedBeneficiary->photo_url)
                                    <img src="{{ $selectedBeneficiary->photo_url }}" class="w-full h-full object-cover" alt="{{ $selectedBeneficiary->full_name }}" loading="lazy" decoding="async" x-data x-on:error="$el.remove()">
                                @else
                                    <div class="w-full h-full flex items-center justify-center font-bold wizard-avatar-fallback">
                                        {{ mb_substr($selectedBeneficiary->full_name, 0, 1) }}
                                    </div>
                                @endif
                            </div>
                            <div>
                                <p class="text-xs wizard-text-muted">{{ __('visits.beneficiary') }}</p>
                                <p class="font-bold text-sm wizard-text-strong">{{ $selectedBeneficiary->full_name }}</p>
                            </div>
                        </div>
                    @endif

                    {{-- Summary Grid --}}
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div class="wizard-card rounded-2xl p-3 text-center">
                             <i class="ph-bold {{ $visitTypes[$visitType]['icon'] ?? 'ph-calendar' }} text-xl mb-1 block wizard-primary-text" aria-hidden="true"></i>
                            <p class="text-xs wizard-text-muted">{{ __('visits.visit_type') }}</p>
                            <p class="font-bold text-sm wizard-text-strong">{{ $visitTypes[$visitType]['label'] ?? '' }}</p>
                        </div>

                        <div class="wizard-card rounded-2xl p-3 text-center">
                            <div class="w-5 h-5 rounded-full mx-auto mb-1 wizard-status-dot {{ $statuses[$beneficiaryStatus]['class'] ?? '' }}"></div>
                            <p class="text-xs wizard-text-muted">{{ __('visits.status') }}</p>
                            <p class="font-bold text-sm wizard-text-strong">{{ $statuses[$beneficiaryStatus]['label'] ?? '' }}</p>
                        </div>

                        @if($durationMinutes)
                            <div class="wizard-card rounded-2xl p-3 text-center">
                                <i class="ph ph-clock text-xl mb-1 block wizard-primary-text" aria-hidden="true"></i>
                                <p class="text-xs wizard-text-muted">{{ __('visits.duration') }}</p>
                                <p class="font-bold text-sm wizard-text-strong">{{ $durationMinutes }} {{ __('visits.minutes') }}</p>
                            </div>
                        @endif

                        <div class="wizard-card rounded-2xl p-3 text-center">
                            <i class="ph ph-calendar-check text-xl mb-1 block wizard-primary-text" aria-hidden="true"></i>
                            <p class="text-xs wizard-text-muted">{{ __('visits.date') }}</p>
                            <p class="font-bold text-sm wizard-text-strong">{{ now()->locale(app()->getLocale())->isoFormat('D MMM') }}</p>
                        </div>
                    </div>

                    @if($feedback)
                        <div class="wizard-card rounded-2xl px-4 py-3">
                            <p class="text-xs wizard-text-muted mb-1">{{ __('visits.notes') }}</p>
                            <p class="text-sm wizard-text-body leading-relaxed">{{ $feedback }}</p>
                        </div>
                    @endif

                    @if($isCritical || $needsFamilyLeader || $needsServiceLeader)
                        <div class="flex flex-wrap gap-2">
                            @if($isCritical)
                                <span class="badge-pill badge-critical text-xs">
                                    <i class="ph-fill ph-warning" aria-hidden="true"></i> {{ __('visits.is_critical') }}
                                </span>
                            @endif
                            @if($needsFamilyLeader)
                                <span class="badge-pill badge-warning text-xs">
                                    <i class="ph ph-user-gear" aria-hidden="true"></i> {{ __('visits.needs_family_leader') }}
                                </span>
                            @endif
                            @if($needsServiceLeader)
                                <span class="badge-pill badge-info text-xs">
                                    <i class="ph ph-user-crown" aria-hidden="true"></i> {{ __('visits.needs_service_leader') }}
                                </span>
                            @endif
                        </div>
                    @endif
                </div>
            @endif

            {{-- Navigation Buttons --}}
            <div class="px-5 pb-8 flex gap-3 wizard-nav-actions" role="group" aria-label="{{ __('web_app.forms.wizard.navigation') }}">

                @if($step > 1)
                    <button wire:click="prevStep"
                            type="button"
                            class="flex-1 min-h-12 py-3.5 rounded-2xl font-bold text-sm border-2 transition-all duration-200 wizard-btn-secondary">
                        {{ __('web_app.actions.back') }}
                    </button>
                @else
                    <button wire:click="close"
                            type="button"
                            class="flex-1 min-h-12 py-3.5 rounded-2xl font-bold text-sm border-2 transition-all duration-200 wizard-btn-secondary">
                        {{ __('web_app.actions.cancel') }}
                    </button>
                @endif

                @if($step < 4)
                    <button wire:click="nextStep"
                            type="button"
                            class="flex-[2] min-h-12 py-3.5 rounded-2xl font-bold text-sm text-white btn-ripple transition-all duration-200 wizard-btn-primary">
                        {{ __('web_app.actions.next') }}
                    </button>
                @else
                    <button
                        @click.prevent="submitVisit()"
                        wire:loading.attr="disabled"
                        type="button"
                        class="flex-[2] min-h-12 py-3.5 rounded-2xl font-bold text-sm text-white btn-ripple transition-all duration-200 disabled:opacity-60 wizard-btn-save">
                        <span wire:loading.remove wire:target="submit">{{ __('web_app.forms.wizard.confirm_save') }}</span>
                        <span wire:loading wire:target="submit">{{ __('web_app.actions.saving') }}</span>
                    </button>
                @endif
            </div>
        </div>
    </div>
</div>

    {{-- Confirm discard draft modal (inside root to keep single Livewire root) --}}
    <div x-show="open && showConfirmDiscard" x-cloak
         id="confirm-discard-modal"
         @keydown.tab="trapModal($event, 'confirm-discard-modal')"
         @keydown.escape.stop="showConfirmDiscard = false"
         x-transition:enter="transition ease-out duration-200"
         x-transition:enter-start="opacity-0 scale-95"
         x-transition:enter-end="opacity-100 scale-100"
         x-transition:leave="transition ease-in duration-150"
         x-transition:leave-start="opacity-100 scale-100"
         x-transition:leave-end="opacity-0 scale-95"
         class="fixed inset-0 z-[170] flex items-center justify-center p-4"
         style="display: none;"
         role="alertdialog" aria-modal="true" aria-labelledby="confirm-discard-title">
        <div class="fixed inset-0 bg-black/40 backdrop-blur-sm" @click="showConfirmDiscard = false"></div>
        <div class="relative bg-white dark:bg-gray-900 rounded-2xl p-6 w-full max-w-sm shadow-xl">
            <h3 id="confirm-discard-title" class="text-lg font-bold text-teal-900 dark:text-teal-100 mb-2">
                {{ __('web_app.forms.wizard.confirm_discard_title') }}
            </h3>
            <p class="text-sm text-gray-600 dark:text-gray-300 mb-6">
                {{ __('web_app.forms.wizard.confirm_discard') }}
            </p>
            <div class="flex gap-3">
                <button @click="showConfirmDiscard = false; $wire.forceClose()"
                        class="flex-1 py-3 rounded-2xl font-bold text-sm bg-red-50 text-red-700 hover:bg-red-100 transition-colors">
                    {{ __('web_app.forms.wizard.discard') }}
                </button>
                <button @click="showConfirmDiscard = false"
                        class="flex-1 py-3 rounded-2xl font-bold text-sm border-2 border-teal-500 text-teal-700 hover:bg-teal-50 transition-colors">
                    {{ __('web_app.forms.wizard.keep_editing') }}
                </button>
            </div>
        </div>
    </div>
</div>
