<?php

declare(strict_types=1);

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Services\CodeLoginService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Auth;

class CodeLoginController extends Controller
{
    public function login(Request $request): RedirectResponse
    {
        $request->validate([
            // 8-character codes; older numeric and KH- formats stay within max:12.
            'code' => ['required', 'string', 'min:4', 'max:12'],
        ]);

        $code   = (string) $request->input('code', '');
        $logins = app(CodeLoginService::class);

        if ($seconds = $logins->lockoutSeconds($code, (string) $request->ip())) {
            return back()->withErrors(['code' => __('auth.lockout', ['seconds' => $seconds])]);
        }

        $user = $logins->attempt($code, (string) $request->ip());

        if (! $user) {
            return back()->withErrors(['code' => __('auth.invalid_code')]);
        }

        Auth::login($user); // No remember-me; sessions expire on browser close for security.
        $request->session()->regenerate();

        $user->update(['last_login_at' => now()]);

        App::setLocale($user->locale ?? 'ar');

        return redirect()->route($user->homeRoute());
    }
}
