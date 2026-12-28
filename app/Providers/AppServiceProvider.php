<?php

namespace App\Providers;

use App\Models\User;
use App\Support\DomainAwareLoader;
use App\Support\Updates;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Support\Facades\Gate;
use Illuminate\Translation\FileLoader;
use Illuminate\Translation\Translator;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Texts show this install's mail domain instead of the shipped openmeru.com.
        $this->app->extend('translation.loader', fn (FileLoader $loader, $app) => DomainAwareLoader::fromExisting(
            $loader,
            [dirname((new \ReflectionClass(Translator::class))->getFileName()).'/lang', $app['path.lang']],
        ));
    }

    public function boot(): void
    {
        Gate::define('admin', fn (User $user) => $user->is_admin);

        // The reset link goes to this install, whatever address the request claimed to be for.
        ResetPassword::createUrlUsing(function (User $user, string $token) {
            $values = ['token' => $token, 'email' => $user->getEmailForPasswordReset()];
            $base = rtrim((string) config('app.url'), '/');
            $configured = ! in_array((string) parse_url($base, PHP_URL_HOST), ['', 'localhost', '127.0.0.1'], true);
            if (! $configured || \App\Http\Middleware\TrustProxies::ownHost(request()->getHost())) {
                return route('password.reset', $values);
            }
            $path = route('password.reset', $values, false);
            $folder = rtrim((string) parse_url($base, PHP_URL_PATH), '/');

            return $base.($folder !== '' && str_starts_with($path, $folder.'/') ? substr($path, strlen($folder)) : $path);
        });

        if ($this->app->environment('production')) {
            URL::forceScheme('https');
        }

        // Additions that live only on one server (git ignores the folder, updates leave it alone).
        if (is_file($local = base_path('private/boot.php'))) {
            require $local;
        }

        // openmeru.com: on mail. every link to the webmail points at the root.
        URL::formatPathUsing(fn (string $path) => $path === '/mail' && \App\Http\Middleware\SourceHosts::onOwnHost() ? '/' : $path);

        // Installed under a folder (APP_URL=https://example.com/mail): every url(), route() and asset()
        // carries the folder, whatever the web server tells PHP about the script path.
        $appUrl = (string) config('app.url');
        if (trim((string) parse_url($appUrl, PHP_URL_PATH), '/') !== '') {
            URL::forceRootUrl(rtrim($appUrl, '/'));
        }

        // Installs update themselves: after any web response, start the update when one is out.
        // The check is cached for a day, so this costs one cache read per request.
        if (! $this->app->runningInConsole() && ! $this->app->runningUnitTests()) {
            $this->app->terminating(function () {
                try {
                    Updates::maybeAutoStart();
                } catch (\Throwable) {
                    // Never let the updater break a page.
                }
                try {
                    \App\Support\ScheduledSends::maybeRun();
                } catch (\Throwable) {
                    // A failed scheduled send is logged by the dispatcher itself.
                }
            });
        }
    }
}
