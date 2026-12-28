<?php

namespace Tests\Feature;

use App\Support\Updates;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** "Update now" is pressed on the web server: it has to start the command-line PHP. */
class UpdateStartTest extends TestCase
{
    public function test_the_update_runs_with_the_command_line_php_even_under_php_fpm(): void
    {
        $dir = sys_get_temp_dir().'/om-php-'.bin2hex(random_bytes(4));
        mkdir($dir);
        $version = PHP_MAJOR_VERSION.'.'.PHP_MINOR_VERSION;
        touch($dir.'/php'.$version);
        chmod($dir.'/php'.$version, 0755);

        $this->assertSame($dir.'/php'.$version, Updates::cliPhp('fpm-fcgi', '/usr/sbin/php-fpm'.$version, $dir));
        $this->assertSame('/usr/bin/php', Updates::cliPhp('cli', '/usr/bin/php', $dir));

        unlink($dir.'/php'.$version);
        rmdir($dir);
    }

    public function test_an_update_that_never_started_is_not_shown_as_running_for_ever(): void
    {
        Storage::fake('local');
        Updates::writeStatus(['state' => 'running', 'log' => "Starting…\n", 'started_at' => now()->subMinutes(3)->toIso8601String()]);

        $this->assertSame('failed', Updates::status()['state']);
    }

    public function test_a_dead_run_overtaken_by_a_manual_update_disappears(): void
    {
        Storage::fake('local');
        Updates::writeStatus(['state' => 'running', 'log' => "Starting…\n", 'started_at' => now()->subHours(2)->toIso8601String(), 'from' => '1.1.99']);

        $this->assertSame('idle', Updates::status()['state']);
        Storage::disk('local')->assertMissing(Updates::STATUS_FILE);
    }

    public function test_the_check_says_who_runs_the_install_unless_switched_off(): void
    {
        \Illuminate\Support\Facades\Artisan::call('migrate:fresh');
        config(['updates.check' => true, 'updates.url' => 'https://openmeru.com/version']);
        \Illuminate\Support\Facades\Http::fake(['*' => \Illuminate\Support\Facades\Http::response(['version' => '1.0.0'])]);
        \App\Models\User::factory()->create(['email' => 'boss@shop.pt', 'is_admin' => true, 'is_active' => true]);
        \App\Models\Setting::put('brand_name', 'Loja Açaí');
        \App\Support\Brand::forget();

        Updates::check(force: true);
        \Illuminate\Support\Facades\Http::assertSent(fn ($r) => $r->header('X-OpenMeru-Contact') === ['boss%40shop.pt'] && rawurldecode($r->header('X-OpenMeru-Business')[0] ?? '') === 'Loja Açaí'
            && $r->header('X-OpenMeru-Mailboxes') === ['1']);

        \App\Models\Setting::put('share_contact', '0');
        \Illuminate\Support\Facades\Http::fake(['*' => \Illuminate\Support\Facades\Http::response(['version' => '1.0.0'])]);
        Updates::check(force: true);
        $last = \Illuminate\Support\Facades\Http::recorded()->last()[0];
        $this->assertFalse($last->hasHeader('X-OpenMeru-Contact'));
        $this->assertFalse($last->hasHeader('X-OpenMeru-Business'));
    }
}
