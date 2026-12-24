<?php

namespace App\Services;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Support\Facades\RateLimiter;

/**
 * الدخول بالكود الشخصي — للخدام فقط. المديرون والأمناء يدخلون بالإيميل وكلمة المرور.
 *
 * كل حدود التخمين هنا حتى يطبّقها المساران (/login-code وتبويب الكود في Filament)
 * بنفس الشكل. لا يُسجَّل الكود في أي سجل.
 */
class CodeLoginService
{
    /**
     * Failed attempts allowed per IP. A whole church shares one IP, so this
     * is deliberately generous; only failures count.
     */
    public const IP_MAX_FAILURES = 30;

    public const IP_DECAY_SECONDS = 900;

    /**
     * Old 4-6 digit codes have at most 1M values, so failures on that format
     * are also capped across all IPs. It never blocks the long codes.
     */
    public const LEGACY_MAX_FAILURES = 30;

    public const LEGACY_DECAY_SECONDS = 3600;

    public const LEGACY_LIMITER_KEY = 'code-login-legacy';

    /** Seconds to wait if this attempt is locked out, otherwise null. */
    public function lockoutSeconds(string $code, string $ip): ?int
    {
        if (RateLimiter::tooManyAttempts($this->ipKey($ip), self::IP_MAX_FAILURES)) {
            return RateLimiter::availableIn($this->ipKey($ip));
        }

        if ($this->isLegacyNumeric($code) && RateLimiter::tooManyAttempts(self::LEGACY_LIMITER_KEY, self::LEGACY_MAX_FAILURES)) {
            return RateLimiter::availableIn(self::LEGACY_LIMITER_KEY);
        }

        return null;
    }

    public function attempt(string $code, string $ip): ?User
    {
        $user = $this->findServant($code);

        if (! $user) {
            RateLimiter::hit($this->ipKey($ip), self::IP_DECAY_SECONDS);

            if ($this->isLegacyNumeric($code)) {
                RateLimiter::hit(self::LEGACY_LIMITER_KEY, self::LEGACY_DECAY_SECONDS);
            }

            return null;
        }

        // The legacy counter is never cleared: a valid login must not reset it.
        RateLimiter::clear($this->ipKey($ip));

        return $user;
    }

    private function findServant(string $code): ?User
    {
        $code = trim($code);

        // As typed first (older formats keep their dashes), then the form the
        // long codes are stored in: upper case, no spaces or dashes.
        $candidates = array_unique([$code, strtoupper(str_replace([' ', '-'], '', $code))]);

        $user = User::query()
            ->whereIn('personal_code_hash', array_map(User::hashPersonalCode(...), array_values(array_filter($candidates))))
            ->first();

        if (! $user || $user->role !== UserRole::Servant) {
            return null;
        }

        return ($user->is_active || $user->hasPendingJoinRequest()) ? $user : null;
    }

    private function isLegacyNumeric(string $code): bool
    {
        return preg_match('/^\d{4,6}$/', trim($code)) === 1;
    }

    private function ipKey(string $ip): string
    {
        return 'code-login|' . $ip;
    }
}
