<?php

use App\Http\Controllers\Admin\AccountController;
use App\Http\Controllers\Admin\ImpersonateController;
use App\Http\Controllers\Admin\SettingsController;
use App\Http\Controllers\Admin\UpdateController;
use App\Http\Controllers\Admin\VerifyController;
use App\Http\Controllers\AccountSettingsController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\ImageProxyController;
use App\Http\Controllers\InboundController;
use App\Http\Controllers\MailboxController;
use App\Http\Controllers\SignupController;
use App\Http\Controllers\TwoFactorController;
use App\Http\Controllers\TranslateController;
use Illuminate\Support\Facades\Route;

Route::post('/hooks/inbound', [InboundController::class, 'store'])->name('inbound');

Route::middleware('guest')->group(function () {
    Route::get('/forgot', [AuthController::class, 'showForgot'])->name('password.request');
    Route::post('/forgot', [AuthController::class, 'sendReset'])->middleware('throttle:5,1')->name('password.email');
    Route::get('/reset/{token}', [AuthController::class, 'showReset'])->name('password.reset');
    Route::post('/reset', [AuthController::class, 'reset'])->middleware('throttle:5,1')->name('password.update');
});

// Every install is somebody's webmail: the sign-in page IS the root and nothing about the
// project shows. Only openmeru.com itself (config updates.source) keeps the landing page at
// the root, the webmail under /mail, the installer and the version feed.
$webmail = config('updates.source') ? '/mail' : '/';
Route::get($webmail, [MailboxController::class, 'entry'])->name('login');
if (config('updates.source')) {
    // On mail.<domain> the webmail is the root; this comes before the landing page.
    foreach (['mail'] as $sub) {
        Route::domain($sub.'.'.config('inbound.domain'))->get('/', [MailboxController::class, 'entry'])->name($sub.'.root');
    }
    // A server with a front page of its own shows it; without one, the sign-in page is all there is.
    view()->exists('landing')
        ? Route::view('/', 'landing')->name('home')
        : Route::get('/', fn () => redirect('/mail'))->name('home');
} else {
    // redirect() rather than Route::redirect(): it keeps the folder of an install under example.com/mail.
    Route::get('/mail', fn () => redirect('/', 301))->name('home');
}
Route::middleware('source.only')->group(function () {
    // One-line installer: curl -fsSL https://openmeru.com/install | bash
    Route::get('/install', fn () => response(file_get_contents(base_path('install.sh')), 200, [
        'Content-Type' => 'text/plain; charset=utf-8',
        'Cache-Control' => 'public, max-age=300',
    ]))->name('install');
    // What other installs ask to know whether an update is out.
    // A person opening it in a browser is sent to the changelog.
    Route::get('/version', fn (\Illuminate\Http\Request $request) => str_contains((string) $request->header('Accept'), 'text/html')
        ? redirect()->route('changelog')->withHeaders(['Cache-Control' => 'no-store', 'Vary' => 'Accept'])
        : response()->json([
        'version' => \App\Support\Version::current(),
        'commit' => \App\Support\Version::commit(),
        'released_at' => \App\Support\Version::releasedAt(),
        'repo' => 'https://github.com/WeslleyHarakawa/OpenMeru',
        'url' => 'https://github.com/WeslleyHarakawa/OpenMeru/commits/main',
        'tarball' => 'https://github.com/WeslleyHarakawa/OpenMeru/archive/refs/heads/main.tar.gz',
        'install' => url('/install'),
    ])->withHeaders(['Cache-Control' => 'public, max-age=300', 'Vary' => 'Accept']))->name('version');
    Route::get('/docs', [\App\Http\Controllers\DocsController::class, 'show'])->name('docs');
    // MCP server for AI coding agents (Streamable HTTP, stateless): codex mcp add openmeru --url https://openmeru.com/mcp
    Route::post('/mcp', [\App\Http\Controllers\McpController::class, 'handle'])->middleware('throttle:120,1')->name('mcp');
    Route::get('/mcp', [\App\Http\Controllers\McpController::class, 'describe']);
});
// A webmail is private: it asks not to be indexed.
Route::get('/robots.txt', fn () => response("User-agent: *\nDisallow: /\n", 200, ['Content-Type' => 'text/plain; charset=utf-8']))->name('robots');
Route::get('/brand/{asset}', [SettingsController::class, 'asset'])->where('asset', 'logo|icon|favicon|background')->name('brand.asset');
// Terms and Privacy are OpenMeru's and live on openmeru.com; installs send people there.
foreach (['privacy', 'terms'] as $page) {
    Route::get('/'.$page, fn () => config('updates.source') ? view('legal.'.$page) : redirect()->away('https://openmeru.com/'.$page))->name($page);
}
Route::view('/changelog', 'changelog')->middleware('source.only')->name('changelog');
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1')->name('login.attempt');
// Self-service mailboxes, when Settings → Security allows them.
Route::middleware('guest')->group(function () {
    Route::get('/signup', [SignupController::class, 'show'])->name('signup');
    Route::post('/signup', [SignupController::class, 'store'])->middleware('throttle:5,1')->name('signup.store');
});

// Usual webmail addresses lead to the sign-in page.
foreach (['webmail', 'email'] as $alias) {
    Route::get('/'.$alias, fn () => redirect($webmail, 301));
}

Route::middleware(['auth', 'mailbox.active'])->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    // Two-factor: the code screen after the password, and the account's own setup.
    Route::get('/two-factor', [TwoFactorController::class, 'challenge'])->name('two-factor.challenge');
    Route::post('/two-factor', [TwoFactorController::class, 'verify'])->middleware('throttle:10,1')->name('two-factor.verify');
    Route::get('/api/account/2fa', [TwoFactorController::class, 'status'])->name('two-factor.status');
    Route::post('/api/account/2fa/enable', [TwoFactorController::class, 'enable'])->name('two-factor.enable');
    Route::post('/api/account/2fa/confirm', [TwoFactorController::class, 'confirm'])->middleware('throttle:10,1')->name('two-factor.confirm');
    Route::post('/api/account/2fa/disable', [TwoFactorController::class, 'disable'])->middleware('throttle:10,1')->name('two-factor.disable');
    Route::post('/api/account/2fa/recovery', [TwoFactorController::class, 'recovery'])->middleware('throttle:10,1')->name('two-factor.recovery');
    // API tokens for connectors (Settings → Security); a token itself may not manage tokens.
    Route::get('/api/account/tokens', [\App\Http\Controllers\ApiTokenController::class, 'index'])->name('tokens.index');
    Route::post('/api/account/tokens', [\App\Http\Controllers\ApiTokenController::class, 'store'])->middleware('throttle:10,1')->name('tokens.store');
    Route::delete('/api/account/tokens/{id}', [\App\Http\Controllers\ApiTokenController::class, 'destroy'])->whereNumber('id')->name('tokens.destroy');
    Route::post('/impersonate/stop', [ImpersonateController::class, 'stop'])->name('impersonate.stop');

    Route::get('/api/me', [MailboxController::class, 'me']);
    Route::get('/api/messages', [MailboxController::class, 'index']);
    Route::get('/api/messages/{id}', [MailboxController::class, 'show'])->whereNumber('id');
    Route::patch('/api/messages/{id}', [MailboxController::class, 'update'])->whereNumber('id');
    Route::delete('/api/messages/{id}', [MailboxController::class, 'destroy'])->whereNumber('id');
    Route::post('/api/send', [MailboxController::class, 'send'])->middleware('throttle:30,1');
    Route::post('/api/drafts', [MailboxController::class, 'saveDraft']);
    Route::post('/api/schedule', [MailboxController::class, 'schedule'])->middleware('throttle:30,1');
    Route::post('/api/messages/{id}/unschedule', [MailboxController::class, 'unschedule'])->whereNumber('id');
    Route::get('/attachments/{attachment}', [MailboxController::class, 'attachment'])->name('attachments.show');
    Route::get('/img', [ImageProxyController::class, 'show'])->middleware('throttle:600,1')->name('img.proxy');

    Route::get('/settings', [AccountSettingsController::class, 'page'])->name('settings');
    Route::get('/account/avatar', [AccountSettingsController::class, 'avatar'])->name('account.avatar');
    Route::get('/api/avatar', [AccountSettingsController::class, 'gravatar'])->middleware('throttle:600,1,avatar')->name('gravatar');
    Route::post('/api/account/avatar', [AccountSettingsController::class, 'uploadAvatar']);
    Route::delete('/api/account/avatar', [AccountSettingsController::class, 'removeAvatar']);
    Route::delete('/api/account', [AccountSettingsController::class, 'destroy'])->middleware('throttle:5,1');
    Route::put('/api/account/profile', [AccountSettingsController::class, 'profile']);
    Route::put('/api/account/password', [AccountSettingsController::class, 'password'])->middleware('throttle:5,1');
    Route::put('/api/account/forwarding', [AccountSettingsController::class, 'forwarding']);
    Route::post('/api/translate', [TranslateController::class, 'translate'])->middleware('throttle:60,1')->name('translate');
    Route::get('/api/ai', [\App\Http\Controllers\AiController::class, 'status'])->name('ai.status');
    Route::post('/api/ai', [\App\Http\Controllers\AiController::class, 'run'])->middleware('throttle:30,1')->name('ai.run');
    Route::get('/api/notifications', [AccountSettingsController::class, 'notifications']);
    Route::post('/api/push/subscribe', [AccountSettingsController::class, 'subscribe']);
    Route::post('/api/push/unsubscribe', [AccountSettingsController::class, 'unsubscribe']);
    Route::post('/api/push/test', [AccountSettingsController::class, 'testPush'])->middleware('throttle:5,1');
});

Route::middleware(['auth', 'mailbox.active', 'throttle:10,1'])->group(function () {
    Route::post('/admin/verify', [VerifyController::class, 'verify'])->name('admin.verify');
    Route::post('/admin/verify/resend', [VerifyController::class, 'resend'])->name('admin.verify.resend');
});

Route::prefix('admin')->middleware('admin.area')->name('admin.')->group(function () {
    Route::get('/', [AccountController::class, 'index'])->name('accounts');
    Route::post('/accounts', [AccountController::class, 'store'])->name('accounts.store');
    Route::put('/accounts/{account}', [AccountController::class, 'update'])->name('accounts.update');
    Route::delete('/accounts/{account}', [AccountController::class, 'destroy'])->name('accounts.destroy');
    Route::post('/accounts/{account}/impersonate', [ImpersonateController::class, 'start'])->name('accounts.impersonate');
    Route::get('/settings', [SettingsController::class, 'show'])->name('settings');
    Route::put('/settings', [SettingsController::class, 'update'])->name('settings.update');
    Route::put('/settings/translate', [SettingsController::class, 'translate'])->name('settings.translate');
    Route::post('/settings/test', [SettingsController::class, 'test'])->name('settings.test');
    Route::post('/settings/vapid', [SettingsController::class, 'generateVapid'])->name('settings.vapid');
    Route::put('/settings/brand', [SettingsController::class, 'brand'])->name('settings.brand');
    Route::put('/settings/security', [SettingsController::class, 'security'])->name('settings.security');
    Route::put('/settings/updates', [SettingsController::class, 'updates'])->name('settings.updates');
    Route::put('/settings/ai', [SettingsController::class, 'ai'])->name('settings.ai');
    Route::post('/accounts/{account}/two-factor/reset', [AccountController::class, 'resetTwoFactor'])->name('accounts.2fa.reset');
    Route::get('/update', [UpdateController::class, 'status'])->name('update.status');
    Route::post('/update', [UpdateController::class, 'start'])->name('update.start');
    Route::post('/update/check', [UpdateController::class, 'check'])->name('update.check');
    Route::post('/update/dismiss', [UpdateController::class, 'dismiss'])->name('update.dismiss');
});

