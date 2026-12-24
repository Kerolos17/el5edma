<?php

use App\Enums\UserRole;
use App\Http\Controllers\Auth\CodeLoginController;
use App\Http\Controllers\Auth\GoogleAuthController;
use App\Http\Controllers\Auth\PasswordResetController;
use App\Http\Controllers\FcmTokenController;
use App\Http\Controllers\FileAccessController;
use App\Http\Controllers\FirebaseWebConfigController;
use App\Http\Controllers\LocaleController;
use App\Http\Controllers\MaintenancePingController;
use App\Http\Controllers\MedicalFileController;
use App\Http\Controllers\RegistrationController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\UiPreviewController;
use App\Livewire\WebApp\WaitingPage;
use Illuminate\Support\Facades\Route;

// The installed PWA starts here: servants go to their own dashboard, guests
// fall through to /app/dashboard and its login redirect.
Route::get('/', fn () => redirect(auth()->user()?->role === UserRole::Servant ? route('servant.dashboard') : '/app/dashboard'));

Route::get('/_pwa/ping', fn () => response()->noContent());

// Firebase's browser identifiers are public by design. Serving them at
// runtime prevents shared hosting deployments without Node from shipping a
// stale Vite bundle with empty push configuration. Server credentials are
// never included in this response.
Route::get('/firebase-config', FirebaseWebConfigController::class)
    ->middleware('throttle:600,1,firebase-config')
    ->name('firebase.config');

// Public privacy policy (linked from the registration consent checkbox).
Route::view('/privacy', 'registration.privacy')->name('privacy.show');

// External cron replacement (GitHub Actions → hPanel unavailable crontab).
// CSRF is waived for this path in bootstrap/app.php — the shared token in
// X-Maintenance-Token is the only gate.
Route::post('/maintenance/ping', MaintenancePingController::class)
    ->middleware('throttle:4,1,maintenance');

Route::get('/private-files/{path}', [FileAccessController::class, 'show'])
    ->name('private.file')
    ->middleware('auth', 'throttle:120,1,private-files');

Route::get('/beneficiary-photos/{beneficiary}', [FileAccessController::class, 'showPhoto'])
    ->name('beneficiary-photos.show')
    ->middleware('auth', 'throttle:600,1,photos');

Route::post('/language/{locale}', [LocaleController::class, 'switch'])
    ->name('language.switch');

Route::post('/language-guest/{locale}', [LocaleController::class, 'switchGuest'])
    ->name('language.switch.guest');

Route::post('/login-code', [CodeLoginController::class, 'login'])
    ->name('login.code')
    ->middleware('throttle:60,1,code-login');

// Self-service password reset (guest only, throttled).
Route::middleware('guest')->group(function () {
    Route::get('/forgot-password', [PasswordResetController::class, 'requestForm'])
        ->name('password.request');
    Route::post('/forgot-password', [PasswordResetController::class, 'sendResetLink'])
        ->name('password.email')
        ->middleware('throttle:10,1,password-email');
    Route::get('/reset-password/{token}', [PasswordResetController::class, 'resetForm'])
        ->name('password.reset');
    Route::post('/reset-password', [PasswordResetController::class, 'reset'])
        ->name('password.update')
        ->middleware('throttle:10,1,password-reset');
});

// Google OAuth: sign-in + the shared join-request path for new visitors.
// Credentials live in .env only; the callback URI must be registered in
// the Google Cloud Console for the current domain.
Route::get('/auth/google/redirect', [GoogleAuthController::class, 'redirect'])
    ->name('auth.google.redirect');
Route::get('/auth/google/callback', [GoogleAuthController::class, 'callback'])
    ->name('auth.google.callback');
Route::get('/register/google/{token}', [GoogleAuthController::class, 'showCompletionForm'])
    ->name('registration.google.form');
Route::post('/register/google/{token}', [GoogleAuthController::class, 'completeRegistration'])
    ->name('registration.google.complete')
    ->middleware('throttle:40,60,register');

Route::middleware(['web', 'auth'])->post('/logout', function () {
    auth()->guard('web')->logout();
    request()->session()->invalidate();
    request()->session()->regenerateToken();

    return redirect('/');
})->name('logout');

// Waiting page for join-request applicants: reachable only behind auth, and
// ConfineInactiveUsers confines open-request accounts to exactly this page.
Route::middleware(['web', 'auth'])->get('/registration/status', WaitingPage::class)
    ->name('registration.status');

Route::middleware(['web', 'auth', 'throttle:10,1,reports'])->prefix('reports')->name('reports.')->group(function () {
    Route::get('/beneficiaries-pdf', [ReportController::class, 'beneficiariesPdf'])
        ->name('beneficiaries.pdf');
    Route::get('/visits-pdf', [ReportController::class, 'visitsPdf'])
        ->name('visits.pdf');
    Route::get('/unvisited-pdf', [ReportController::class, 'unvisitedPdf'])
        ->name('unvisited.pdf');
    Route::get('/beneficiary/{beneficiary}', [ReportController::class, 'singleBeneficiaryPdf'])
        ->name('beneficiary.pdf');
    Route::get('/service-group/{serviceGroup}', [ReportController::class, 'serviceGroupPdf'])
        ->name('service-group.pdf');
    Route::get('/service-group/{serviceGroup}/beneficiaries', [ReportController::class, 'serviceGroupBeneficiariesPdf'])
        ->name('service-group.beneficiaries.pdf');
    Route::get('/beneficiaries-excel', [ReportController::class, 'beneficiariesExcel'])
        ->name('beneficiaries.excel');
    Route::get('/visits-excel', [ReportController::class, 'visitsExcel'])
        ->name('visits.excel');
});

Route::middleware(['web', 'auth'])->group(function () {
    Route::get('/medical-files/{medicalFile}/download', [MedicalFileController::class, 'download'])
        ->name('medical-files.download')
        ->middleware('throttle:60,1,medical-files');

    Route::post('/fcm-token', [FcmTokenController::class, 'store'])
        ->name('fcm-token.store')
        ->middleware('throttle:30,1,fcm-store');

    Route::get('/fcm-token/status', [FcmTokenController::class, 'status'])
        ->name('fcm-token.status')
        ->middleware('throttle:30,1,fcm-status');

    Route::delete('/fcm-token', [FcmTokenController::class, 'destroy'])
        ->name('fcm-token.destroy')
        ->middleware('throttle:30,1,fcm-destroy');
});

Route::middleware(['web', 'auth'])->get('/ui-preview/servant', [UiPreviewController::class, 'servant'])
    ->name('ui-preview.servant');

Route::middleware(['web', 'auth'])->get('/ui-preview/full-demo', [UiPreviewController::class, 'fullDemo'])
    ->name('ui-preview.full-demo');

Route::get('/register/{token}', [RegistrationController::class, 'show'])
    ->name('registration.show');
Route::post('/register/{token}', [RegistrationController::class, 'store'])
    ->name('registration.store')
    ->middleware('throttle:40,60,register');
Route::get('/register', [RegistrationController::class, 'showPublic'])
    ->name('registration.public');
Route::post('/register', [RegistrationController::class, 'storePublic'])
    ->name('registration.public.store')
    ->middleware('throttle:40,60,register');

require __DIR__ . '/servant.php';
require __DIR__ . '/app.php';
