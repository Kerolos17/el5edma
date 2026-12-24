<!DOCTYPE html>
<html dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}" lang="{{ app()->getLocale() }}">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ __('registration.title') }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link
        href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:ital,wght@0,300;0,400;0,500;0,600;0,700;1,400&display=swap"
        rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        *,
        *::before,
        *::after { box-sizing: border-box; margin: 0; padding: 0; }

        :root {
            --brand: #0073A3;
            --brand-dark: #005880;
            --brand-light: #e0f2fc;
            --panel-bg: #03243A;
            --radius-sm: 8px;
            --radius-md: 12px;
            --radius-lg: 20px;
            --ease-out: cubic-bezier(0.22, 1, 0.36, 1);
        }

        html, body { min-height: 100%; font-family: 'Plus Jakarta Sans', sans-serif; background: #f0f4f8; color: #1a2332; }

        .page-wrapper { display: flex; min-height: 100vh; align-items: stretch; }

        .brand-panel {
            display: none; flex-direction: column; justify-content: space-between;
            padding: 3rem 2.5rem; background: var(--panel-bg); position: relative;
            overflow: hidden; flex: 0 0 400px;
        }

        @media (min-width: 900px) { .brand-panel { display: flex; } }

        .brand-panel::before { content: ''; position: absolute; width: 420px; height: 420px; border-radius: 50%; border: 1.5px solid rgba(0,115,163,.22); top: -120px; right: -130px; }
        .brand-panel::after  { content: ''; position: absolute; width: 280px; height: 280px; border-radius: 50%; border: 1.5px solid rgba(0,115,163,.15); bottom: 60px; left: -80px; }

        .brand-dot-grid { position: absolute; inset: 0; background-image: radial-gradient(rgba(0,115,163,.18) 1px, transparent 1px); background-size: 28px 28px; }

        .brand-logo { position: relative; z-index: 1; display: flex; align-items: center; gap: .75rem; }
        .brand-logo-icon { width: 40px; height: 40px; border-radius: 10px; background: var(--brand); display: flex; align-items: center; justify-content: center; }
        .brand-logo-icon svg { width: 22px; height: 22px; }
        .brand-logo-name { font-size: 1.05rem; font-weight: 700; color: #fff; letter-spacing: -.3px; }

        .brand-body { position: relative; z-index: 1; }
        .brand-body h2 { font-size: 1.75rem; font-weight: 700; line-height: 1.3; color: #fff; margin-bottom: .75rem; letter-spacing: -.5px; }
        .brand-body p { font-size: .9rem; color: rgba(255,255,255,.55); line-height: 1.65; }

        .brand-group { position: relative; z-index: 1; display: inline-flex; align-items: center; gap: .5rem; background: rgba(255,255,255,.1); border: 1px solid rgba(255,255,255,.15); border-radius: 100px; padding: .4rem 1rem; font-size: .82rem; color: rgba(255,255,255,.8); }

        .form-panel { flex: 1; display: flex; align-items: center; justify-content: center; padding: 2rem 1.5rem; }

        .form-card { width: 100%; max-width: 460px; animation: slideUp .5s var(--ease-out) both; }

        @keyframes slideUp { from { opacity: 0; transform: translateY(18px); } to { opacity: 1; transform: translateY(0); } }

        .form-header { margin-bottom: 2rem; }
        .form-header h1 { font-size: 1.5rem; font-weight: 700; color: #0f1e2d; letter-spacing: -.5px; margin-bottom: .3rem; }
        .form-header p { font-size: .875rem; color: #64748b; }

        .group-badge { display: inline-flex; align-items: center; gap: .4rem; background: var(--brand-light); border: 1px solid rgba(0,115,163,.2); border-radius: 100px; padding: .3rem .875rem; font-size: .8rem; font-weight: 600; color: #00557a; margin-bottom: .75rem; }

        .alert { display: flex; gap: .75rem; align-items: flex-start; padding: .875rem 1rem; border-radius: var(--radius-md); font-size: .84rem; margin-bottom: 1.5rem; }
        .alert-error { background: #fef2f2; border: 1px solid #fecaca; color: #991b1b; }
        .alert svg { flex-shrink: 0; margin-top: 1px; }

        .field { position: relative; margin-bottom: 1.1rem; }
        .field label { display: block; font-size: .8rem; font-weight: 600; color: #374151; margin-bottom: .4rem; letter-spacing: .01em; }
        .field label .req { color: var(--brand); margin-inline-start: 2px; }

        .field-input { width: 100%; height: 46px; padding: 0 .875rem; border-radius: var(--radius-sm); border: 1.5px solid #d1d9e0; background: #fff; font-family: inherit; font-size: .9rem; color: #1a2332; outline: none; transition: border-color .18s, box-shadow .18s; }
        .field-input:focus { border-color: var(--brand); box-shadow: 0 0 0 3.5px rgba(0,115,163,.12); }
        .field-input.is-error { border-color: #ef4444; box-shadow: 0 0 0 3px rgba(239,68,68,.1); }

        .field-error { font-size: .78rem; line-height: 1.6; color: #dc2626; margin-top: .3rem; display: flex; align-items: center; gap: .3rem; }

        .field-hint { font-size: .78rem; line-height: 1.6; color: #64748b; margin-top: .3rem; }

        .consent-row { display: flex; gap: .6rem; align-items: flex-start; font-size: .84rem; font-weight: 400; color: #374151; line-height: 1.65; cursor: pointer; }
        .consent-row input[type="checkbox"] { width: 18px; height: 18px; margin-top: 2px; flex-shrink: 0; accent-color: var(--brand); cursor: pointer; }
        .consent-row a { color: var(--brand); font-weight: 600; }

        .password-wrap { position: relative; }
        .password-wrap .field-input { padding-inline-end: 2.75rem; }
        .pw-toggle { position: absolute; inset-inline-end: .35rem; top: 50%; transform: translateY(-50%); background: none; border: none; cursor: pointer; width: 44px; height: 44px; min-width: 44px; min-height: 44px; display: inline-flex; align-items: center; justify-content: center; padding: 0; color: #64748b; line-height: 0; transition: color .15s; }
        .pw-toggle:hover { color: var(--brand); }
        .pw-toggle svg { width: 18px; height: 18px; }

        .btn-submit { width: 100%; height: 48px; margin-top: .5rem; border: none; border-radius: var(--radius-sm); background: var(--brand); color: #fff; font-family: inherit; font-size: .92rem; font-weight: 600; letter-spacing: .01em; cursor: pointer; transition: background .18s, transform .1s, box-shadow .18s; }
        .btn-submit:hover { background: var(--brand-dark); box-shadow: 0 4px 18px rgba(0,115,163,.3); }
        .btn-submit:active { transform: scale(.98); }

        .form-footer { margin-top: 1.5rem; text-align: center; font-size: .84rem; color: #64748b; }
        .form-footer a { color: var(--brand); font-weight: 600; text-decoration: none; transition: color .15s; }
        .form-footer a:hover { color: var(--brand-dark); text-decoration: underline; }

        /* ─── Dark Mode ─────────────────────────────────────────── */
        @media (prefers-color-scheme: dark) {
            body { background: #0c1824; color: #e2e8f0; }
            .form-header h1 { color: #f1f5f9; }
            .form-header p, .form-footer { color: #94a3b8; }
            .field label { color: #94a3b8; }
            .field-input { background: #111f2e; border-color: #1e3448; color: #e2e8f0; }
            .field-hint { color: #94a3b8; }
            .field-error { color: #f87171; }
            .pw-toggle { color: #94a3b8; }
            .group-badge { background: rgba(0,115,163,.15); color: #7ab8db; }
            .alert-error { background: #2d0a0a; border-color: #7f1d1d; color: #fca5a5; }
        }

        /* ─── Reduced Motion ────────────────────────────────────── */
        @media (prefers-reduced-motion: reduce) {
            .form-card { animation: none; }
            .btn-submit:active { transform: none; }
            * { transition-duration: 0.01ms !important; }
        }
    </style>
</head>

<body>
    <div class="page-wrapper">

        {{-- ─── Brand Panel ─── --}}
        <aside class="brand-panel">
            <div class="brand-dot-grid"></div>

            <div class="brand-logo">
                <div class="brand-logo-icon">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="#fff">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M18 18.72a9.094 9.094 0 0 0 3.741-.479 3 3 0 0 0-4.682-2.72m.94 3.198.001.031c0 .225-.012.447-.037.666A11.944 11.944 0 0 1 12 21c-2.17 0-4.207-.576-5.963-1.584A6.062 6.062 0 0 1 6 18.719m12 0a5.971 5.971 0 0 0-.941-3.197m0 0A5.995 5.995 0 0 0 12 12.75a5.995 5.995 0 0 0-5.058 2.772m0 0a3 3 0 0 0-4.681 2.72 8.986 8.986 0 0 0 3.74.477m.94-3.197a5.971 5.971 0 0 0-.94 3.197M15 6.75a3 3 0 1 1-6 0 3 3 0 0 1 6 0Zm6 3a2.25 2.25 0 1 1-4.5 0 2.25 2.25 0 0 1 4.5 0Zm-13.5 0a2.25 2.25 0 1 1-4.5 0 2.25 2.25 0 0 1 4.5 0Z" />
                    </svg>
                </div>
                <span class="brand-logo-name">{{ __('registration.panel_headline') }}</span>
            </div>

            <div class="brand-body">
                <h2>{{ __('registration.panel_headline') }}</h2>
                <p>{{ __('registration.panel_sub') }}</p>
            </div>

            <div class="brand-group">
                <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 19.128a9.38 9.38 0 0 0 2.625.372 9.337 9.337 0 0 0 4.121-.952 4.125 4.125 0 0 0-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 0 1 8.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0 1 11.964-3.07M12 6.375a3.375 3.375 0 1 1-6.75 0 3.375 3.375 0 0 1 6.75 0Zm8.25 2.25a2.625 2.625 0 1 1-5.25 0 2.625 2.625 0 0 1 5.25 0Z" />
                </svg>
                {{ $serviceGroup->name }}
            </div>
        </aside>

        {{-- ─── Form Panel ─── --}}
        <main class="form-panel">
            <div class="form-card">

                <div class="form-header">
                    <div class="group-badge">
                        <svg xmlns="http://www.w3.org/2000/svg" width="12" height="12" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 19.128a9.38 9.38 0 0 0 2.625.372 9.337 9.337 0 0 0 4.121-.952 4.125 4.125 0 0 0-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 0 1 8.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0 1 11.964-3.07M12 6.375a3.375 3.375 0 1 1-6.75 0 3.375 3.375 0 0 1 6.75 0Zm8.25 2.25a2.625 2.625 0 1 1-5.25 0 2.625 2.625 0 0 1 5.25 0Z" />
                        </svg>
                        {{ $serviceGroup->name }}
                    </div>
                    <h1>{{ __('registration.title') }}</h1>
                    <p>{{ __('registration.welcome') }}</p>
                </div>

                @if (session('error'))
                    <div class="alert alert-error" role="alert">
                        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126ZM12 15.75h.007v.008H12v-.008Z" />
                        </svg>
                        <span>{{ session('error') }}</span>
                    </div>
                @endif

                <form method="POST" action="{{ route('registration.store', ['token' => $token]) }}" novalidate>
                    @csrf

                    <div class="field">
                        <label for="name">{{ __('registration.name') }}<span class="req">*</span></label>
                        <input type="text" id="name" name="name" value="{{ old('name') }}" required
                            autocomplete="name" class="field-input @error('name') is-error @enderror"
                            placeholder="{{ __('registration.name_placeholder') }}">
                        @error('name')
                            <p class="field-error" role="alert">
                                <svg width="12" height="12" viewBox="0 0 24 24" fill="currentColor"><path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm1 15h-2v-2h2v2zm0-4h-2V7h2v6z"/></svg>
                                {{ $message }}
                            </p>
                        @enderror
                    </div>

                    <div class="field">
                        <label for="email">{{ __('registration.email') }}<span class="req">*</span></label>
                        <input type="email" id="email" name="email" value="{{ old('email') }}" required
                            autocomplete="email" inputmode="email" dir="ltr" class="field-input @error('email') is-error @enderror"
                            placeholder="{{ __('registration.email_placeholder') }}">
                        @error('email')
                            <p class="field-error" role="alert">
                                <svg width="12" height="12" viewBox="0 0 24 24" fill="currentColor"><path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm1 15h-2v-2h2v2zm0-4h-2V7h2v6z"/></svg>
                                {{ $message }}
                            </p>
                        @enderror
                    </div>

                    <div class="field">
                        <label for="phone">{{ __('registration.phone') }}<span class="req">*</span></label>
                        <input type="tel" id="phone" name="phone" value="{{ old('phone') }}" required
                            autocomplete="tel" inputmode="tel" dir="ltr" class="field-input @error('phone') is-error @enderror"
                            placeholder="{{ __('registration.phone_placeholder') }}">
                        @error('phone')
                            <p class="field-error" role="alert">
                                <svg width="12" height="12" viewBox="0 0 24 24" fill="currentColor"><path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm1 15h-2v-2h2v2zm0-4h-2V7h2v6z"/></svg>
                                {{ $message }}
                            </p>
                        @enderror
                    </div>

                    <div class="field">
                        <label for="desired_role">{{ __('registration.desired_role') }}<span class="req">*</span></label>
                        <select id="desired_role" name="desired_role" required
                            class="field-input @error('desired_role') is-error @enderror">
                            <option value="servant" {{ old('desired_role', 'servant') === 'servant' ? 'selected' : '' }}>
                                {{ __('users.roles.servant') }}
                            </option>
                            <option value="family_leader" {{ old('desired_role') === 'family_leader' ? 'selected' : '' }}>
                                {{ __('users.roles.family_leader') }}
                            </option>
                            <option value="service_leader" {{ old('desired_role') === 'service_leader' ? 'selected' : '' }}>
                                {{ __('users.roles.service_leader') }}
                            </option>
                        </select>
                        <p class="field-hint">{{ __('registration.role_hint') }}</p>
                        @error('desired_role')
                            <p class="field-error" role="alert">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="field">
                        <label for="password">{{ __('registration.password') }}<span class="req">*</span></label>
                        <div class="password-wrap">
                            <input type="password" id="password" name="password" required minlength="8"
                                autocomplete="new-password" dir="ltr" aria-describedby="pw-hint"
                                class="field-input @error('password') is-error @enderror"
                                placeholder="{{ __('registration.password_placeholder') }}">
                            <button type="button" class="pw-toggle" aria-label="{{ __('registration.toggle_pw') }}" aria-pressed="false" data-toggle-pw="password">
                                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178Z" />
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
                                </svg>
                            </button>
                        </div>
                        <p class="field-hint" id="pw-hint">{{ __('registration.password_hint') }}</p>
                        @error('password')
                            <p class="field-error" role="alert">
                                <svg width="12" height="12" viewBox="0 0 24 24" fill="currentColor"><path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm1 15h-2v-2h2v2zm0-4h-2V7h2v6z"/></svg>
                                {{ $message }}
                            </p>
                        @enderror
                    </div>

                    <div class="field">
                        <label for="password_confirmation">{{ __('registration.password_confirmation') }}<span class="req">*</span></label>
                        <div class="password-wrap">
                            <input type="password" id="password_confirmation" name="password_confirmation"
                                required minlength="8" autocomplete="new-password" class="field-input"
                                placeholder="{{ __('registration.password_confirmation_placeholder') }}">
                        </div>
                    </div>

                    <div class="field">
                        <label class="consent-row">
                            <input type="checkbox" id="privacy_consent" name="privacy_consent" value="1"
                                required @checked(old('privacy_consent'))>
                            <span>
                                {{ __('registration.privacy_consent') }}
                                <a href="{{ route('privacy.show') }}" target="_blank" rel="noopener">
                                    {{ __('registration.privacy_link') }}
                                </a>
                            </span>
                        </label>
                        @error('privacy_consent')
                            <p class="field-error" role="alert">{{ $message }}</p>
                        @enderror
                    </div>

                    <button type="submit" class="btn-submit">
                        {{ __('registration.submit') }}
                    </button>
                </form>

                <p class="form-footer">
                    <a href="{{ route('filament.admin.auth.login') }}">{{ __('registration.already_have_account') }}</a>
                </p>

            </div>
        </main>

    </div>

    <script nonce="{{ request()->attributes->get('_csp_nonce', '') }}">
        document.querySelectorAll('[data-toggle-pw]').forEach(function (btn) {
            btn.addEventListener('click', function () { togglePw(btn.dataset.togglePw, btn); });
        });

        function togglePw(id, btn) {
            var input = document.getElementById(id);
            var isText = input.type === 'text';
            input.type = isText ? 'password' : 'text';
            btn.setAttribute('aria-pressed', isText ? 'false' : 'true');
        }
    </script>
</body>

</html>
