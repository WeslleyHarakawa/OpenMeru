<?php

namespace App\Console\Commands;

use App\Support\Git;
use App\Support\Updates;
use App\Support\Version;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Symfony\Component\Process\Process;
use Throwable;

/**
 * Updates this install in place: database backup, new code, composer install,
 * migrations, caches. The code comes from git when this user can run it, and
 * from the release package (a tarball) otherwise, so a zip install or a PHP-FPM
 * without git in its PATH updates all the same. Progress goes to the status
 * file that /admin watches.
 */
class UpdateCommand extends Command
{
    protected $signature = 'openmeru:update
        {--no-backup : Skip the database dump}
        {--package : Download the release package even when git is available}
        {--auto : Only run when automatic updates are on and a newer version is out}';

    protected $description = 'Update this install to the latest published version';

    private string $log = '';

    public function handle(): int
    {
        if ($this->option('auto')) {
            if (! Updates::autoEnabled()) {
                $this->line('Automatic updates are off (Settings → Updates).');

                return self::SUCCESS;
            }
            $status = Updates::status()['state'];
            // "done" is only the notice waiting for an admin to read it: it must not stop the next release.
            if (! in_array($status, ['idle', 'done'], true)) {
                $this->line('An update is '.$status.'; nothing started.');

                return self::SUCCESS;
            }
            if (! Updates::check(force: true)['available']) {
                $this->line('Up to date ('.Version::current().').');

                return self::SUCCESS;
            }
        }

        $from = Version::current();
        Updates::writeStatus(['state' => 'running', 'log' => '', 'started_at' => now()->toIso8601String(), 'finished_at' => null, 'from' => $from, 'to' => null]);

        try {
            $useGit = ! $this->option('package') && Git::available();

            if ($useGit) {
                $this->step('Checking the working tree');
                $dirty = trim($this->sh(Git::command('status --porcelain --untracked-files=no')));
                if ($dirty !== '') {
                    throw new \RuntimeException("Local changes would be overwritten by the update:\n".$dirty."\nCommit them (php artisan openmeru:publish) or discard them (git checkout -- .) first.");
                }
            }

            if (! $this->option('no-backup')) {
                $this->backup();
            }

            if ($useGit) {
                $this->step('Fetching the latest code');
                $branch = trim($this->sh(Git::command('rev-parse --abbrev-ref HEAD')));
                // Commits of this server's own, counted before fetching: they are never thrown away.
                $own = (int) trim($this->sh(Git::command('rev-list --count '.escapeshellarg('origin/'.$branch).'..HEAD')));
                $this->sh(Git::command('fetch --quiet origin'));
                $this->clearUntrackedCopies('origin/'.$branch);
                $ahead = (int) trim($this->sh(Git::command('rev-list --count '.escapeshellarg('origin/'.$branch).'..HEAD')));
                if ($own === 0 && $ahead > 0) {
                    $this->note('The published history was rewritten; moving to it.');
                    $this->sh(Git::command('reset --quiet --hard '.escapeshellarg('origin/'.$branch)));
                } else {
                    $this->sh(Git::command('pull --ff-only --quiet origin '.escapeshellarg($branch)));
                }
            } else {
                $this->package();
            }

            $this->step('Installing PHP dependencies');
            $composer = $this->composer();
            // The web server's PHP has no HOME; composer refuses to run without one.
            $home = storage_path('app/private/composer');
            if (! is_dir($home)) {
                mkdir($home, 0750, true);
            }
            $this->sh(escapeshellarg(PHP_BINARY).' '.escapeshellarg($composer).' install --no-dev --optimize-autoloader --no-interaction --no-progress 2>&1', [
                'COMPOSER_HOME' => $home,
                'HOME' => getenv('HOME') ?: $home,
                'COMPOSER_ALLOW_SUPERUSER' => '1',
                'COMPOSER_NO_INTERACTION' => '1',
            ]);

            $this->step('Migrating the database');
            $this->artisanStep('migrate --force');

            $this->step('Rebuilding caches');
            foreach (['optimize:clear', 'config:cache', 'route:cache', 'view:cache'] as $command) {
                $this->artisanStep($command);
            }

            $to = Version::current();
            $this->note("Updated from {$from} to {$to}.");
            Updates::writeStatus(['state' => 'done', 'log' => $this->log, 'finished_at' => now()->toIso8601String(), 'to' => $to]);
            $this->components->info("Updated from {$from} to {$to}.");

            return self::SUCCESS;
        } catch (Throwable $e) {
            $this->note('FAILED: '.$e->getMessage());
            Updates::writeStatus(['state' => 'failed', 'log' => $this->log, 'finished_at' => now()->toIso8601String()]);
            $this->components->error($e->getMessage());

            return self::FAILURE;
        }
    }

    /**
     * A new process for every step: this one still holds the libraries from before
     * composer replaced them, and calling into the new ones from here breaks.
     */
    private function artisanStep(string $command): void
    {
        $this->sh(escapeshellarg(PHP_BINARY).' artisan '.$command.' --no-interaction 2>&1');
    }

    /** Downloads the release package and copies it over this install, keeping its own data. */
    private function package(): void
    {
        $url = Updates::tarballUrl();
        $this->step('Downloading the package');
        if (Git::binary() === null) {
            $this->note('git is not available to this user, so the release package is used instead.');
        }
        $work = storage_path('app/private/update');
        $this->removeDir($work);
        mkdir($work, 0750, true);
        $archive = $work.'/release.tar.gz';
        $response = Http::timeout(600)->withOptions(['sink' => $archive])->get($url);
        if (! $response->successful() || ! is_file($archive) || filesize($archive) < 1024) {
            throw new \RuntimeException('Download failed ('.$response->status().'): '.$url);
        }
        $this->note('Downloaded '.$url);

        $this->step('Unpacking');
        $extracted = $work.'/tree';
        mkdir($extracted, 0750, true);
        $tar = trim($this->sh('command -v tar || true'));
        if ($tar !== '') {
            $this->sh(escapeshellarg($tar).' -xzf '.escapeshellarg($archive).' -C '.escapeshellarg($extracted));
        } else {
            $phar = new \PharData($archive);
            $plain = $phar->decompress();
            $plain->extractTo($extracted, null, true);
        }
        $roots = array_values(array_filter(glob($extracted.'/*') ?: [], 'is_dir'));
        $root = count($roots) === 1 ? $roots[0] : $extracted;
        if (! is_file($root.'/artisan') || ! is_file($root.'/VERSION')) {
            throw new \RuntimeException('The package does not look like OpenMeru (no artisan/VERSION).');
        }
        $incoming = trim((string) file_get_contents($root.'/VERSION'));

        $this->step('Copying the new files');
        $written = Updates::applyTree($root, base_path());
        $this->note($written.' files written (version '.$incoming.').');
        $this->removeDir($work);
    }

    private function removeDir(string $dir): void
    {
        if (! is_dir($dir)) {
            return;
        }
        $items = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($dir, \FilesystemIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::CHILD_FIRST
        );
        foreach ($items as $item) {
            $item->isDir() ? @rmdir($item->getPathname()) : @unlink($item->getPathname());
        }
        @rmdir($dir);
    }

    /**
     * Files the new version adds that already exist here untracked (Laravel creates the
     * storage .gitignore files on its own) would make the pull refuse. When the local copy
     * is identical to the incoming one it is just dropped; anything different stops the update.
     */
    private function clearUntrackedCopies(string $target): void
    {
        $incoming = array_filter(explode("\n", trim($this->sh(Git::command('diff --name-only --diff-filter=A HEAD '.escapeshellarg($target))))));
        $tracked = array_flip(array_filter(explode("\n", trim($this->sh(Git::command('ls-files'))))));
        $blocking = [];
        foreach ($incoming as $path) {
            if (isset($tracked[$path]) || ! file_exists(base_path($path))) {
                continue;
            }
            $theirs = $this->sh(Git::command('show '.escapeshellarg($target.':'.$path)));
            if ($theirs === (string) file_get_contents(base_path($path))) {
                unlink(base_path($path));
                $this->note('Dropped untracked copy of '.$path.' (identical to the update)');
            } else {
                $blocking[] = $path;
            }
        }
        if ($blocking) {
            throw new \RuntimeException("These untracked files differ from the ones the update brings:\n".implode("\n", $blocking)."\nMove them away and run the update again.");
        }
    }

    private function backup(): void
    {
        $this->step('Backing up the database');
        $connection = config('database.default');
        if ($connection !== 'mysql' && $connection !== 'mariadb') {
            $this->note('Skipped: not MySQL ('.$connection.').');

            return;
        }
        $dump = trim($this->sh('command -v mariadb-dump || command -v mysqldump || true'));
        if ($dump === '') {
            $this->note('Skipped: mysqldump not found.');

            return;
        }
        $cfg = config('database.connections.'.$connection);
        $dir = storage_path('backups');
        if (! is_dir($dir)) {
            mkdir($dir, 0750, true);
        }
        $file = $dir.'/'.$cfg['database'].'-'.date('Ymd-His').'.sql.gz';
        $cmd = sprintf('%s --single-transaction --quick --no-tablespaces -h %s -P %s -u %s %s | gzip > %s',
            escapeshellarg($dump), escapeshellarg($cfg['host']), escapeshellarg((string) $cfg['port']),
            escapeshellarg($cfg['username']), escapeshellarg($cfg['database']), escapeshellarg($file));
        $process = Process::fromShellCommandline($cmd, base_path(), ['MYSQL_PWD' => (string) $cfg['password']], null, 600);
        $process->run();
        if (! $process->isSuccessful() || ! is_file($file) || filesize($file) < 100) {
            throw new \RuntimeException('Database backup failed: '.trim($process->getErrorOutput()));
        }
        $this->note('Saved to '.$file);
        // Keep the last five.
        $old = glob($dir.'/*.sql.gz') ?: [];
        rsort($old);
        foreach (array_slice($old, 5) as $stale) {
            @unlink($stale);
        }
        DB::disconnect();
    }

    private function composer(): string
    {
        foreach ([getenv('COMPOSER_BINARY') ?: null, '/usr/local/bin/composer', '/usr/bin/composer', trim($this->sh('command -v composer || true'))] as $candidate) {
            if ($candidate && is_file($candidate)) {
                return $candidate;
            }
        }
        throw new \RuntimeException('composer not found.');
    }

    private function sh(string $command, array $env = []): string
    {
        $process = Process::fromShellCommandline($command, base_path(), $env ?: null, null, 900);
        $process->run();
        if (! $process->isSuccessful()) {
            throw new \RuntimeException(trim($process->getErrorOutput() ?: $process->getOutput()) ?: 'command failed: '.$command);
        }

        return $process->getOutput();
    }

    private function step(string $text): void
    {
        $this->note('▶ '.$text);
    }

    private function note(string $text): void
    {
        $this->log .= $text."\n";
        $this->line($text);
        Updates::writeStatus(['log' => $this->log]);
    }
}
