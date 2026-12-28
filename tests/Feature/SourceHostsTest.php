<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** openmeru.com: the site on the domain, real mailboxes on mail., nothing else in the public code. */
class SourceHostsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        // The routes are read at boot: start as openmeru.com does.
        putenv('OPENMERU_SOURCE=true');
        parent::setUp();
        config(['updates.source' => true]);
        // The public rules: without what a server adds for itself (private/).
        \App\Http\Middleware\SourceHosts::$apexKeeps = [];
    }

    protected function tearDown(): void
    {
        putenv('OPENMERU_SOURCE');
        parent::tearDown();
    }

    public function test_each_address_opens_its_own_part(): void
    {
        $this->assertContains($this->get('https://example.test/')->status(), [200, 302]);
        $this->get('https://example.test/mail')->assertRedirect('https://mail.example.test/');
        $this->get('https://example.test/admin')->assertRedirect('https://mail.example.test/admin');
        $this->get('https://mail.example.test/')->assertOk()->assertSee('<meta name="webmail" content="/">', false);
        $this->get('https://mail.example.test/mail')->assertRedirect('https://mail.example.test/');
        $this->get('https://mail.example.test/mail?open=5')->assertRedirect('https://mail.example.test/?open=5');
    }

    public function test_other_installs_keep_their_own_addresses(): void
    {
        config(['updates.source' => false]);
        $this->get('https://example.test/mail')->assertDontSee('https://mail.example.test');
        $this->assertNotSame('https://mail.example.test/admin', $this->get('https://example.test/admin')->headers->get('Location'));
    }
}
