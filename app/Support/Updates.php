<?php

namespace App\Support;

use App\Models\Setting;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\Process\Process;
use Throwable;

/**
 * Knows whether a newer OpenMeru is out, and runs the update in the background
 * (same steps as install.sh: new code, composer, migrate, caches) while /admin
 * watches the log. With automatic updates on (the default) it starts the run
 * itself the first time it sees a newer version.
 */
class Updates
{
    // On the "local" disk, whose root is storage/app/private.
    public const STATUS_FILE = 'openmeru-update.json';

    public const CACHE_KEY = 'openmeru:update-check';

    /** Everything the package update must leave alone: this install's own data. */
    public const KEEP = ['.env', '.git', 'storage', 'vendor', 'node_modules', 'bootstrap/cache', 'public_root/storage'];

    /** @return array{current: string, latest: ?string, available: bool, url: ?string, tarball: ?string, checked_at: ?string, error: ?string} */
    public static function check(bool $force = false): array
    {
        $current = Version::current();
        $empty = ['current' => $current, 'latest' => null, 'available' => false, 'url' => null, 'tarball' => null, 'checked_at' => null, 'error' => null];
        if (! config('updates.check') || ! config('updates.url')) {
            return $empty;
        }
        if ($force) {
            Cache::forget(self::CACHE_KEY);
        }

        if (is_array($cached = Cache::get(self::CACHE_KEY))) {
            return $cached;
        }
        $result = (function () use ($current, $empty) {
            try {
                // The check says which version runs where (see README, Updating).
                $response = Http::timeout(8)->acceptJson()
                    ->withHeaders(['X-OpenMeru-Version' => $current, 'X-OpenMeru-Domain' => (string) config('inbound.domain')] + self::contactHeaders())
                    ->get((string) config('updates.url'));
                $latest = (string) $response->json('version');
                if (! $response->successful() || $latest === '') {
                    return ['error' => 'bad response ('.$response->status().')', 'checked_at' => now()->toIso8601String()] + $empty;
                }

                return [
                    'current' => $current,
                    'latest' => Version::normalize($latest),
                    'available' => Version::newerAvailable($latest),
                    'url' => $response->json('url') ?: $response->json('repo'),
                    'tarball' => $response->json('tarball') ?: null,
                    'checked_at' => now()->toIso8601String(),
                    'error' => null,
                ];
            } catch (Throwable $e) {
                return ['error' => $e->getMessage(), 'checked_at' => now()->toIso8601String()] + $empty;
            }
        })();
        // A failed check is asked again within the hour, not a day later.
        Cache::put(self::CACHE_KEY, $result, now()->addHours($result['error'] ? 1 : (int) config('updates.ttl_hours', 24)));

        return $result;
    }

    /** Whether the daily check also says who runs this install (Settings → Updates). */
    public static function sharesContact(): bool
    {
        try {
            return Setting::get('share_contact', '1') !== '0';
        } catch (Throwable) {
            return false;
        }
    }

    /** @return array<string, string> Business name, admin e-mail and mailbox count; nothing when switched off. */
    private static function contactHeaders(): array
    {
        if (! self::sharesContact()) {
            return [];
        }
        try {
            $admin = User::query()->where('is_admin', true)->where('is_active', true)->orderBy('id')->value('email');

            return array_filter([
                'X-OpenMeru-Business' => Brand::isCustom() ? rawurlencode(Brand::name()) : '',
                'X-OpenMeru-Contact' => rawurlencode((string) $admin),
                // How many, never which.
                'X-OpenMeru-Mailboxes' => (string) User::query()->count(),
            ]);
        } catch (Throwable) {
            return [];
        }
    }

    /** The package every install can fall back to when git is not usable from PHP. */
    public static function tarballUrl(): string
    {
        return (string) (self::check()['tarball'] ?: config('updates.tarball'));
    }

    /** Whether "Update now" (and the automatic run) can do the work from inside the app. */
    public static function canSelfUpdate(): bool
    {
        return is_file(base_path('install.sh')) && is_file(base_path('artisan')) && ! app()->environment('testing');
    }

    public static function installCommand(): string
    {
        $url = (string) config('updates.url');
        $base = preg_replace('#/version/?$#', '', $url) ?: 'https://openmeru.com';

        return 'curl -fsSL '.$base.'/install | bash';
    }

    /** Settings → Updates: on unless the admin turned it off (or there is no database yet). */
    public static function autoEnabled(): bool
    {
        try {
            return Setting::get('auto_update', '1') !== '0';
        } catch (Throwable) {
            return false;
        }
    }

    public static function setAutoEnabled(bool $on): void
    {
        Setting::put('auto_update', $on ? '1' : '0');
    }

    /**
     * Starts the update by itself when one is out and nothing is in the way. A failed run
     * stays on screen until the admin closes it, so a broken server is not retried forever.
     */
    public static function maybeAutoStart(): bool
    {
        if (! self::autoEnabled() || ! self::canSelfUpdate()) {
            return false;
        }
        $state = self::status()['state'];
        if ($state === 'done') {
            // The "updated to X" notice waits for an admin to see it; it must not hold up the next release.
            if (! self::check()['available']) {
                return false;
            }
            self::clearStatus();
            Cache::forget(self::CACHE_KEY);
        } elseif ($state !== 'idle') {
            return false;
        }
        if (! self::check()['available']) {
            return false;
        }

        return self::start();
    }

    /** @return array{state: string, log: string, started_at: ?string, finished_at: ?string, from: ?string, to: ?string} */
    public static function status(): array
    {
        $idle = ['state' => 'idle', 'log' => '', 'started_at' => null, 'finished_at' => null, 'from' => null, 'to' => null];
        if (config('updates.hidden') || ! Storage::disk('local')->exists(self::STATUS_FILE)) {
            return $idle;
        }
        $data = json_decode((string) Storage::disk('local')->get(self::STATUS_FILE), true);
        if (! is_array($data)) {
            return $idle;
        }
        $data += $idle;
        // The command writes its first step at once: silence after two minutes means it never started.
        if ($data['state'] === 'running' && $data['log'] === "Starting…\n" && $data['started_at'] && Carbon::parse($data['started_at'])->diffInMinutes(now()) >= 2) {
            $data['state'] = 'failed';
            $data['log'] .= "FAILED: the update did not start. Run on the server: curl -fsSL https://openmeru.com/install | bash";
        }
        // A run that never finished and is older than an hour is a crash, not a run.
        if ($data['state'] === 'running' && ! ($data['started_at'] && Carbon::parse($data['started_at'])->diffInMinutes(now()) < 60)) {
            $data['state'] = 'failed';
            $data['log'] .= "\nFAILED: the update stopped without finishing.";
        }
        // A dead run from a version this server no longer has was overtaken (updated by hand): nothing to report.
        if ($data['state'] === 'failed' && $data['from'] && $data['from'] !== Version::current()) {
            self::clearStatus();

            return $idle;
        }

        return $data;
    }

    public static function writeStatus(array $status): void
    {
        $current = Storage::disk('local')->exists(self::STATUS_FILE)
            ? (json_decode((string) Storage::disk('local')->get(self::STATUS_FILE), true) ?: [])
            : [];
        Storage::disk('local')->put(self::STATUS_FILE, json_encode($status + $current, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
    }

    public static function clearStatus(): void
    {
        if (config('updates.hidden')) {
            return;
        }
        Storage::disk('local')->delete(self::STATUS_FILE);
    }

    public static function isRunning(): bool
    {
        return self::status()['state'] === 'running';
    }

    /** Starts `php artisan openmeru:update` detached; the status file tells how it goes. */
    public static function start(): bool
    {
        if (self::isRunning() || ! self::canSelfUpdate()) {
            return false;
        }
        self::writeStatus(['state' => 'running', 'log' => "Starting…\n", 'started_at' => now()->toIso8601String(), 'finished_at' => null, 'from' => Version::current(), 'to' => null]);

        $php = self::cliPhp();
        $cmd = sprintf('nohup %s artisan openmeru:update > /dev/null 2>&1 &', escapeshellarg($php));
        $process = Process::fromShellCommandline($cmd, base_path());
        $process->run();

        return $process->isSuccessful();
    }

    /** The command-line PHP. Under PHP-FPM, PHP_BINARY is php-fpm itself, which cannot run artisan. */
    public static function cliPhp(string $sapi = PHP_SAPI, string $binary = PHP_BINARY, string $bindir = PHP_BINDIR): string
    {
        if ($sapi === 'cli' && $binary !== '') {
            return $binary;
        }
        $version = PHP_MAJOR_VERSION.'.'.PHP_MINOR_VERSION;
        foreach ([$bindir.'/php'.$version, '/usr/bin/php'.$version, '/usr/local/bin/php'.$version, $bindir.'/php', '/usr/bin/php', '/usr/local/bin/php'] as $candidate) {
            if (@is_executable($candidate)) {
                return $candidate;
            }
        }

        return 'php';
    }

    /**
     * Copies a downloaded release over this install, leaving the install's own data
     * (KEEP) untouched. Returns how many files were written.
     */
    public static function applyTree(string $from, string $to): int
    {
        $from = rtrim($from, '/\\');
        $to = rtrim($to, '/\\');
        $written = 0;
        $iterator = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($from, \FilesystemIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::SELF_FIRST
        );
        foreach ($iterator as $item) {
            /** @var \SplFileInfo $item */
            $relative = str_replace('\\', '/', substr($item->getPathname(), strlen($from) + 1));
            if (self::kept($relative)) {
                continue;
            }
            $target = $to.'/'.$relative;
            if ($item->isDir()) {
                if (! is_dir($target)) {
                    mkdir($target, 0755, true);
                }

                continue;
            }
            if (is_file($target) && file_get_contents($target) === file_get_contents($item->getPathname())) {
                continue;
            }
            if (! copy($item->getPathname(), $target)) {
                throw new \RuntimeException('Could not write '.$relative);
            }
            if ($item->isExecutable()) {
                @chmod($target, 0755);
            }
            $written++;
        }

        return $written;
    }

    private static function kept(string $relative): bool
    {
        foreach (self::KEEP as $keep) {
            if ($relative === $keep || str_starts_with($relative, $keep.'/')) {
                return true;
            }
        }

        return false;
    }
}
