<?php

namespace App\Filament\Pages\Auth;

use App\Services\CodeLoginService;
use DanHarrin\LivewireRateLimiting\WithRateLimiting;
use Filament\Auth\Http\Responses\Contracts\LoginResponse;
use Filament\Auth\Pages\Login as BaseLogin;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

class Login extends BaseLogin
{
    use WithRateLimiting {
        rateLimit as filamentRateLimit;
    }

    private const ACCOUNT_MAX_FAILURES = 10;

    // الـ Tab النشط: email أو code
    public string $activeTab = 'email';

    // كود الخادم — بديل كامل لتسجيل الدخول بالبريد: الكود وحده كافٍ
    public string $personalCode = '';

    public function getView(): string
    {
        return 'filament.pages.auth.login';
    }

    // تسجيل الدخول بالكود الشخصي
    public function loginWithCode(): ?LoginResponse
    {
        $logins = app(CodeLoginService::class);
        $ip     = (string) request()->ip();

        if ($seconds = $logins->lockoutSeconds($this->personalCode, $ip)) {
            throw ValidationException::withMessages([
                'personalCode' => [__('auth.lockout', ['seconds' => $seconds])],
            ]);
        }

        $user = $logins->attempt($this->personalCode, $ip);

        if (! $user) {
            throw ValidationException::withMessages([
                'personalCode' => [__('auth.invalid_code')],
            ]);
        }

        Auth::login($user); // No "remember me" — sessions expire on browser close for security
        session()->regenerate();
        $user->update(['last_login_at' => now()]);
        App::setLocale($user->locale ?? 'ar');
        session(['locale' => $user->locale ?? 'ar']);

        $this->personalCode = '';

        return app(LoginResponse::class);
    }

    // تسجيل الدخول بالإيميل: الحد الأساسي على الحساب نفسه لا على الشبكة
    public function authenticate(): ?LoginResponse
    {
        $key = 'email-login|' . mb_strtolower(trim((string) ($this->data['email'] ?? '')));

        if (RateLimiter::tooManyAttempts($key, self::ACCOUNT_MAX_FAILURES)) {
            throw ValidationException::withMessages([
                'data.email' => [__('auth.lockout', ['seconds' => RateLimiter::availableIn($key)])],
            ]);
        }

        try {
            $response = parent::authenticate();
        } catch (ValidationException $exception) {
            RateLimiter::hit($key, 900);

            throw $exception;
        }

        if ($response) {
            RateLimiter::clear($key);
        }

        return $response;
    }

    // الحزمة تحدد 5 محاولات/دقيقة لكل IP، وشبكة الكنيسة كلها IP واحد
    protected function rateLimit($maxAttempts, $decaySeconds = 60, $method = null, $component = null)
    {
        $method ??= debug_backtrace(DEBUG_BACKTRACE_IGNORE_ARGS, limit: 2)[1]['function'];

        $this->filamentRateLimit($maxAttempts === 5 ? 30 : $maxAttempts, $decaySeconds, $method, $component);
    }

    public function switchTab(string $tab): void
    {
        $this->activeTab    = $tab;
        $this->personalCode = '';
    }

    /**
     * إضافة رابط التسجيل أسفل نموذج تسجيل الدخول
     */
    protected function getFooterWidgetsData(): array
    {
        return [
            'registerUrl' => route('register.public'),
        ];
    }

    protected function hasFooter(): bool
    {
        return true;
    }
}
