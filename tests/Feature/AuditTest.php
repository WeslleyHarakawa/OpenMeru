<?php

namespace Tests\Feature;

use App\Console\Commands\PublishCommand;
use App\Models\Message;
use App\Models\User;
use App\Support\HtmlSanitizer;
use App\Support\ImageProxy;
use App\Support\TwoFactor;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use PragmaRX\Google2FA\Google2FA;
use Symfony\Component\Mailer\Transport\NullTransport;
use Tests\TestCase;

class AuditTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        config(['inbound.domain' => 'example.test', 'inbound.secret' => 's3cret', 'app.url' => 'https://mail.example.test']);
    }

    private function user(array $attributes = []): User
    {
        return User::factory()->create($attributes + ['email' => 'u'.uniqid().'@example.test']);
    }

    private function twoFactor(User $user): User
    {
        $user->forceFill(['two_factor_secret' => TwoFactor::generateSecret(), 'two_factor_confirmed_at' => now()])->save();

        return $user;
    }

    private function relay(): void
    {
        $this->app->instance('openmeru.transport', new NullTransport);
    }

    public function test_the_filter_also_cleans_what_sits_inside_an_unknown_tag(): void
    {
        $out = HtmlSanitizer::clean('<section><article><img src="x" onerror="alert(1)"><a href="javascript:alert(2)" onclick="x()">go</a><script>alert(3)</script><p style="color:red" onmouseover="y()">ok</p></article></section>');

        foreach (['onerror', 'javascript:', 'onclick', '<script', 'onmouseover', '<img', '<section'] as $bad) {
            $this->assertStringNotContainsString($bad, $out);
        }
        $this->assertStringContainsString('<p style="color:red">ok</p>', $out);
    }

    public function test_a_reset_link_never_points_at_a_host_the_visitor_sent(): void
    {
        $user = $this->user();
        $link = function (array $server) use ($user) {
            $this->app->instance('request', \Illuminate\Http\Request::create('/forgot', 'POST', [], [], [], $server));
            $this->app['url']->setRequest($this->app['request']);

            return call_user_func(ResetPassword::$createUrlCallback, $user, 'TOKEN');
        };

        $this->assertStringStartsWith('https://mail.example.test/reset/TOKEN', $link(['HTTP_HOST' => 'evil.example.org']));
        $this->assertStringStartsWith('https://mail.example.test/reset/TOKEN', $link(['HTTP_HOST' => 'evil-example.test']));
    }

    public function test_a_forwarded_host_is_only_believed_when_it_is_this_install(): void
    {
        \Illuminate\Support\Facades\Route::get('/_host', fn () => request()->getHost());

        $this->get('https://mail.example.test/_host', ['X-Forwarded-Host' => 'evil.example.org'])->assertSee('mail.example.test');
        $this->get('https://mail.example.test/_host', ['X-Forwarded-Host' => 'other.example.test'])->assertSee('other.example.test');
    }

    public function test_an_admin_opens_a_mailbox_with_two_factor_without_its_code(): void
    {
        $admin = $this->user(['is_admin' => true]);
        $owner = $this->twoFactor($this->user(['locale' => 'fr']));

        $this->actingAs($owner)->withSession(['impersonator' => $admin->id])
            ->withUnencryptedCookie('openmeru_lang', 'de')->getJson('/api/me')->assertOk();
        $this->assertSame('fr', $owner->fresh()->locale);

        $this->flushSession();
        $this->actingAs($owner)->getJson('/api/me')->assertForbidden();
    }

    public function test_the_admin_area_asks_for_the_phone_code_first(): void
    {
        $admin = $this->twoFactor($this->user(['is_admin' => true]));

        $this->actingAs($admin)->get('/admin')->assertRedirect(route('two-factor.challenge'));
    }

    public function test_a_phone_code_does_not_work_twice(): void
    {
        $secret = TwoFactor::generateSecret();
        $code = (new Google2FA)->getCurrentOtp($secret);

        $this->assertTrue(TwoFactor::verifyOnce($secret, $code));
        $this->assertFalse(TwoFactor::verifyOnce($secret, $code));
    }

    public function test_a_new_password_ends_remember_me(): void
    {
        $user = $this->user(['remember_token' => 'old-token']);
        $user->forceFill(['password' => 'another-password'])->save();

        $this->assertNotSame('old-token', $user->fresh()->remember_token);
    }

    public function test_addresses_with_two_dots_cannot_be_created(): void
    {
        \App\Models\Setting::put('allow_signup', '1');
        $this->postJson('/signup', ['name' => 'X', 'local' => 'a..b', 'password' => 'a-long-password', 'password_confirmation' => 'a-long-password'])->assertStatus(422);
        $this->assertSame(0, User::count());
    }

    public function test_drafts_keep_and_drop_their_files_and_forwarding_carries_them(): void
    {
        $user = $this->user();
        $json = ['Accept' => 'application/json'];

        // Save draft used to throw the chosen files away.
        $id = $this->actingAs($user)->post('/api/drafts', ['subject' => 'D', 'body' => 'x', 'kept' => '1',
            'attachments' => [UploadedFile::fake()->create('a.pdf', 3), UploadedFile::fake()->create('b.pdf', 3)]], $json)->assertOk()->json('id');
        $draft = Message::find($id);
        $this->assertSame(['a.pdf', 'b.pdf'], $draft->attachments()->orderBy('id')->pluck('filename')->all());
        $this->assertTrue($draft->has_attachments);

        // Saving again with one of them removed.
        $first = $draft->attachments()->orderBy('id')->first();
        $this->actingAs($user)->post('/api/drafts', ['draft_id' => $id, 'subject' => 'D', 'body' => 'x', 'kept' => '1', 'keep' => [$first->id]], $json)->assertOk();
        $this->assertSame(['a.pdf'], $draft->attachments()->pluck('filename')->all());

        // Forwarding: a copy, the original stays.
        $this->relay();
        $sent = $this->actingAs($user)->post('/api/send', ['to' => 'bob@example.org', 'subject' => 'Fwd', 'body' => 'y', 'kept' => '1', 'keep' => [$first->id]], $json)->assertOk()->json('id');
        $copy = Message::find($sent)->attachments()->first();
        $this->assertSame('a.pdf', $copy->filename);
        $this->assertNotSame($first->path, $copy->path);
        Storage::disk('local')->assertExists($copy->path);
        Storage::disk('local')->assertExists($first->path);

        // Nobody carries another mailbox's file away.
        $other = $this->user();
        $stolen = $this->actingAs($other)->post('/api/send', ['to' => 'bob@example.org', 'body' => 'y', 'kept' => '1', 'keep' => [$first->id]], $json)->assertOk()->json('id');
        $this->assertSame(0, Message::find($stolen)->attachments()->count());
    }

    public function test_a_reply_saved_as_a_draft_is_sent_in_its_thread(): void
    {
        $user = $this->user();
        $original = $user->messages()->create(['folder' => 'inbox', 'message_id' => 'orig@example.org', 'from_email' => 'bob@example.org', 'subject' => 'Q', 'date' => now()]);
        $this->relay();

        $id = $this->actingAs($user)->postJson('/api/drafts', ['to' => 'bob@example.org', 'body' => 'a', 'reply_to_id' => $original->id])->json('id');
        $this->actingAs($user)->postJson('/api/send', ['to' => 'bob@example.org', 'body' => 'a', 'draft_id' => $id])->assertOk();

        $this->assertSame('orig@example.org', Message::find($id)->in_reply_to);
    }

    public function test_mail_with_broken_headers_is_still_stored(): void
    {
        $user = $this->user(['email' => 'bob@example.test']);
        $raw = 'From: "'.str_repeat('N', 400)."\" <alice@sender.test>\r\nTo: bob@example.test\r\nSubject: Caf\xE9 \xFF\r\nDate: Sat, 31 Oct 2099 10:00:00 +0000\r\nContent-Type: text/plain; charset=utf-8\r\n\r\nBad \xFF byte.\r\n";

        $this->call('POST', '/hooks/inbound?to=bob@example.test', [], [], [], ['CONTENT_TYPE' => 'message/rfc822', 'HTTP_X_OPENMERU_SECRET' => 's3cret'], $raw)->assertOk();

        $message = $user->messages()->first();
        $this->assertLessThanOrEqual(255, mb_strlen($message->from_name));
        $this->assertTrue(mb_check_encoding((string) $message->subject, 'UTF-8'));
        $this->assertTrue(mb_check_encoding((string) $message->text_body, 'UTF-8'));
        $this->assertTrue($message->date->lte(now()->addMinute()));
    }

    public function test_the_reset_link_keeps_the_folder_once(): void
    {
        config(['app.url' => 'https://example.test/mail']);
        \Illuminate\Support\Facades\URL::forceRootUrl('https://example.test/mail');
        $user = $this->user();
        foreach (['example.test', 'evil.example.org'] as $host) {
            $this->app->instance('request', \Illuminate\Http\Request::create('https://'.$host.'/forgot', 'POST'));
            $this->app['url']->setRequest($this->app['request']);
            $link = call_user_func(ResetPassword::$createUrlCallback, $user, 'TOKEN');

            $this->assertStringStartsWith('https://example.test/mail/reset/TOKEN', $link);
        }
    }

    public function test_search_ignores_case_and_takes_symbols_literally(): void
    {
        $user = $this->user();
        foreach ([['Off 50% today', 'João Ávila'], ['Offer 500 today', 'Maria'], ['file a_b', 'Bob'], ['file axb', 'Bob']] as [$subject, $name]) {
            (new Message)->forceFill(['user_id' => $user->id, 'folder' => 'inbox', 'subject' => $subject, 'from_email' => 'x@example.org', 'to' => [['email' => 'Team@example.org', 'name' => $name]], 'cc' => [], 'bcc' => [], 'date' => now()])->save();
        }
        $found = fn (string $q) => $this->actingAs($user)->getJson('/api/messages?folder=inbox&q='.urlencode($q))->assertOk()->json('data.*.subject');

        $this->assertSame(['Off 50% today'], $found('50%'));
        $this->assertSame(['file a_b'], $found('A_B'));
        $this->assertSame(['Off 50% today'], $found('João'));
        $this->assertCount(4, $found('team@EXAMPLE'));
    }

    public function test_old_cached_images_are_dropped_and_tunnelled_addresses_refused(): void
    {
        Storage::disk('local')->put('imgcache/aa/old', 'x');
        Storage::disk('local')->put('imgcache/aa/new', 'x');
        touch(Storage::disk('local')->path('imgcache/aa/old'), time() - 8 * 86400);

        $this->assertSame(1, ImageProxy::prune());
        Storage::disk('local')->assertMissing('imgcache/aa/old');
        Storage::disk('local')->assertExists('imgcache/aa/new');
        $this->assertNull(ImageProxy::publicIp('64:ff9b::7f00:1'));
        $this->assertNull(ImageProxy::publicIp('2002:7f00:1::'));
    }

    public function test_a_password_reset_from_the_server_signs_everyone_out(): void
    {
        $user = $this->user(['email' => 'boss@example.test']);
        \App\Models\ApiToken::issue($user, 'x');
        \Illuminate\Support\Facades\DB::table('sessions')->insert(['id' => 's1', 'user_id' => $user->id, 'payload' => '', 'last_activity' => time()]);

        $this->artisan('openmeru:admin', ['email' => 'boss@example.test', 'name' => 'Boss', 'password' => 'proof-test-pass-2'])->assertSuccessful();

        $this->assertSame(0, $user->apiTokens()->count());
        $this->assertSame(0, \Illuminate\Support\Facades\DB::table('sessions')->where('user_id', $user->id)->count());
    }

    public function test_a_brand_svg_cannot_run_scripts_and_a_failed_update_check_is_retried_soon(): void
    {
        Storage::disk('local')->put('branding/logo-1.svg', '<svg xmlns="http://www.w3.org/2000/svg"><script>1</script></svg>');
        \App\Models\Setting::put('brand_logo', 'branding/logo-1.svg');
        \App\Support\Brand::forget();
        $this->assertStringContainsString('sandbox', (string) $this->get('/brand/logo')->assertOk()->headers->get('Content-Security-Policy'));

        config(['updates.check' => true, 'updates.url' => 'https://openmeru.com/version']);
        \Illuminate\Support\Facades\Http::fake(['*' => \Illuminate\Support\Facades\Http::sequence()->push('', 500)->push(['version' => '99.0.0'])]);
        $this->assertNotNull(\App\Support\Updates::check()['error']);
        $this->travel(61)->minutes();
        $this->assertTrue(\App\Support\Updates::check()['available']);
    }

    public function test_what_was_written_here_returns_to_its_own_folder_from_the_trash(): void
    {
        $user = $this->user();
        $make = fn (array $more) => tap((new Message)->forceFill($more + ['user_id' => $user->id, 'folder' => 'trash', 'from_email' => $user->email, 'to' => [], 'cc' => [], 'bcc' => [], 'date' => now()]))->save();
        $sent = $make(['message_id' => 'a@example.test']);
        $draft = $make([]);
        $received = $make(['message_id' => 'b@example.test', 'raw_path' => 'raw/x.eml']);

        foreach ([$sent, $draft, $received] as $message) {
            $this->actingAs($user)->patchJson('/api/messages/'.$message->id, ['folder' => 'inbox'])->assertOk();
        }

        $this->assertSame(['sent', 'drafts', 'inbox'], [$sent->fresh()->folder, $draft->fresh()->folder, $received->fresh()->folder]);
    }

    public function test_automatic_forwarding_carries_the_pictures_inside_the_text(): void
    {
        $transport = new class extends \Symfony\Component\Mailer\Transport\AbstractTransport
        {
            public string $last = '';

            protected function doSend(\Symfony\Component\Mailer\SentMessage $message): void
            {
                $this->last = $message->toString();
            }

            public function __toString(): string
            {
                return 'keep://';
            }
        };
        $this->app->instance('openmeru.transport', $transport);
        $user = $this->user(['forward_to' => 'me@example.org']);
        $raw = "From: a@example.org\r\nTo: {$user->email}\r\nSubject: pic\r\nMIME-Version: 1.0\r\nContent-Type: multipart/related; boundary=b\r\n\r\n"
            ."--b\r\nContent-Type: text/html\r\n\r\n<p><img src=\"cid:one\"></p>\r\n"
            ."--b\r\nContent-Type: image/png\r\nContent-ID: <one>\r\nContent-Transfer-Encoding: base64\r\n\r\niVBORw0KGgo=\r\n--b--\r\n";
        $message = app(\App\Mail\Inbox::class)->deliver($user, $raw);

        app(\App\Mail\Outbox::class)->forwardCopy($user, $message->load('attachments'));

        $this->assertStringNotContainsString('/attachments/', quoted_printable_decode($transport->last));
        $this->assertStringContainsString('Content-Disposition: inline', $transport->last);
    }

    public function test_older_messages_are_reachable_page_by_page(): void
    {
        $user = $this->user();
        for ($i = 0; $i < 55; $i++) {
            (new Message)->forceFill(['user_id' => $user->id, 'folder' => 'inbox', 'subject' => 'm'.$i, 'to' => [], 'cc' => [], 'bcc' => [], 'date' => now()->subMinutes($i)])->save();
        }

        $this->actingAs($user)->getJson('/api/messages?folder=inbox&page=2')->assertOk()->assertJsonCount(5, 'data')->assertJsonPath('total', 55);
    }

    public function test_a_senders_time_zone_is_converted_not_dropped(): void
    {
        $user = $this->user();
        $raw = "From: a@example.org\r\nTo: {$user->email}\r\nSubject: tz\r\nDate: Mon, 28 Dec 2026 06:00:00 -0300\r\n\r\nhi\r\n";
        $this->travelTo('2026-12-28 12:00:00');

        $message = app(\App\Mail\Inbox::class)->deliver($user, $raw);

        $this->assertSame('2026-12-28T09:00:00+00:00', $message->fresh()->date->toIso8601String());

        // Mail stored before this was fixed is put right once, by the migration.
        \Illuminate\Support\Facades\DB::table('messages')->where('id', $message->id)->update(['date' => '2026-12-28 06:00:00']);
        $migration = require database_path('migrations/2026_12_28_000200_received_dates_in_utc.php');
        $migration->up();
        $migration->up();

        $this->assertSame('2026-12-28T09:00:00+00:00', $message->fresh()->date->toIso8601String());
    }

    public function test_a_schedule_given_with_an_offset_keeps_the_same_instant(): void
    {
        $this->travelTo('2026-12-28 12:00:00');

        $this->actingAs($this->user())->postJson('/api/schedule', ['to' => 'a@example.org', 'subject' => 's', 'body' => 'b', 'send_at' => '2026-12-28T15:00:00+02:00'])
            ->assertOk()->assertJsonPath('scheduled_at', '2026-12-28T13:00:00+00:00');
    }

    public function test_the_account_list_leaves_the_clock_to_the_browser(): void
    {
        $admin = $this->user(['is_admin' => true, 'last_login_at' => '2026-07-01 12:00:00']);

        $this->actingAs($admin)->withSession(['admin_verified' => $admin->id])->get('/admin')
            ->assertOk()->assertSee('<time data-local datetime="2026-07-01T12:00:00+00:00">', false);
    }

    public function test_one_can_sign_out_from_the_two_factor_screen(): void
    {
        $user = $this->user();
        $user->forceFill(['two_factor_secret' => \App\Support\TwoFactor::generateSecret(), 'two_factor_confirmed_at' => now()])->save();

        $html = $this->actingAs($user)->get('/two-factor')->assertOk()->getContent();

        // Read as a browser reads it: the button must belong to a form that signs out.
        $page = \Dom\HTMLDocument::createFromString($html, LIBXML_NOERROR);
        $button = $page->querySelector('.auth-card button[data-i18n="signOut"]');
        $this->assertStringEndsWith('/logout', (string) $button?->closest('form')?->getAttribute('action'));
    }

    public function test_refusals_are_worded_in_every_language(): void
    {
        foreach (array_keys(\App\Support\Locales::ALL) as $code) {
            foreach (['after', 'boolean', 'date', 'string', 'uploaded', 'url', 'max.array'] as $rule) {
                $this->assertTrue(\Illuminate\Support\Facades\Lang::has('validation.'.$rule, $code, false), "$code $rule");
            }
        }

        $this->actingAs($this->user())->withHeader('Accept-Language', 'pt-PT')
            ->postJson('/api/schedule', ['to' => 'a@example.org', 'send_at' => '2000-01-01T00:00:00Z'])
            ->assertStatus(422)->assertJsonPath('errors.send_at.0', fn (string $text) => str_starts_with($text, 'O campo data e hora'));
    }

    public function test_publish_never_takes_the_private_folder(): void
    {
        $this->assertTrue(PublishCommand::isForbidden('private/boot.php'));
        $this->assertFalse(PublishCommand::isForbidden('app/Models/User.php'));
    }
}
