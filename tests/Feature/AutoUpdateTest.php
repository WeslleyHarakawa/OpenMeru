<?php

namespace Tests\Feature;

use App\Support\Updates;
use App\Support\Version;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AutoUpdateTest extends TestCase
{
    use RefreshDatabase;

    public function test_an_unread_notice_does_not_stop_the_nightly_update(): void
    {
        Storage::fake('local');
        config(['updates.url' => 'https://updates.test/version', 'updates.source' => false]);
        Http::fake(['updates.test/*' => Http::response(['version' => Version::current()])]);
        Updates::writeStatus(['state' => 'done']);

        // It gets as far as asking for the version, which here is the current one.
        $this->artisan('openmeru:update', ['--auto' => true])->expectsOutputToContain('Up to date')->assertSuccessful();

        Updates::writeStatus(['state' => 'failed']);
        $this->artisan('openmeru:update', ['--auto' => true])->expectsOutputToContain('nothing started')->assertSuccessful();
    }
}
