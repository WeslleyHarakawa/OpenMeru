<?php

namespace Tests\Feature;

use App\Mail\Outbox;
use App\Models\Message;
use App\Models\Setting;
use App\Models\User;
use App\Support\ScheduledSends;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ScheduledSendTest extends TestCase
{
    use RefreshDatabase;

    private function user(bool $admin = false): User
    {
        return User::factory()->create(['email' => 'ana'.uniqid().'@example.test', 'is_admin' => $admin]);
    }

    public function test_send_later_stores_a_scheduled_draft_with_its_attachments(): void
    {
        Storage::fake('local');
        $user = $this->user();
        $at = now()->addHours(2)->startOfMinute();

        $res = $this->actingAs($user)->post('/api/schedule', [
            'to' => 'bob@example.org', 'subject' => 'Later', 'body' => 'See you', 'send_at' => $at->toIso8601String(),
            'attachments' => [UploadedFile::fake()->create('plan.pdf', 12, 'application/pdf')],
        ], ['Accept' => 'application/json'])->assertOk();

        $draft = Message::find($res->json('id'));
        $this->assertSame('drafts', $draft->folder);
        $this->assertTrue($draft->scheduled_at->equalTo($at));
        $this->assertTrue($draft->has_attachments);
        $this->assertSame('plan.pdf', $draft->attachments()->first()->filename);

        // The list shows when it goes out; the dispatcher leaves it alone before that.
        $this->actingAs($user)->getJson('/api/messages?folder=drafts')->assertJsonPath('data.0.scheduled_at', $at->toIso8601String());
        $this->assertSame(0, ScheduledSends::run());
        $this->assertNotNull($draft->fresh()->scheduled_at);
    }

    public function test_a_past_time_or_no_recipient_is_refused(): void
    {
        $user = $this->user();
        $this->actingAs($user)->postJson('/api/schedule', ['to' => 'bob@example.org', 'body' => 'x', 'send_at' => now()->subMinute()->toIso8601String()])->assertStatus(422);
        $this->actingAs($user)->postJson('/api/schedule', ['body' => 'x', 'send_at' => now()->addHour()->toIso8601String()])->assertStatus(422);
    }

    public function test_due_drafts_are_sent_by_the_dispatcher_and_failures_fall_back_to_the_drafts(): void
    {
        $user = $this->user();
        $due = $user->messages()->create(['folder' => 'drafts', 'to' => ['bob@example.org'], 'subject' => 'Due', 'text_body' => 'go', 'scheduled_at' => now()->subMinute(), 'date' => now()]);
        $later = $user->messages()->create(['folder' => 'drafts', 'to' => ['bob@example.org'], 'subject' => 'Later', 'text_body' => 'wait', 'scheduled_at' => now()->addDay(), 'date' => now()]);

        $this->mock(Outbox::class, function ($mock) use ($due) {
            $mock->shouldReceive('sendDraft')->once()->withArgs(fn (Message $m) => $m->id === $due->id)->andReturnUsing(function (Message $m) {
                $m->forceFill(['folder' => 'sent', 'scheduled_at' => null])->save();

                return $m;
            });
        });
        $this->assertSame(1, ScheduledSends::run());
        $this->assertSame('sent', $due->fresh()->folder);
        $this->assertSame('drafts', $later->fresh()->folder);

        // A relay failure: the draft is kept, unscheduled, with the reason in its snippet.
        $failing = $user->messages()->create(['folder' => 'drafts', 'to' => ['bob@example.org'], 'subject' => 'Fail', 'text_body' => 'x', 'scheduled_at' => now()->subMinute(), 'date' => now()]);
        $this->mock(Outbox::class, fn ($mock) => $mock->shouldReceive('sendDraft')->once()->andThrow(new \RuntimeException('SMTP is not configured')));
        $this->assertSame(0, ScheduledSends::run());
        $failing->refresh();
        $this->assertNull($failing->scheduled_at);
        $this->assertSame('drafts', $failing->folder);
        $this->assertStringContainsString('not sent', $failing->snippet);
    }

    public function test_the_owner_can_cancel_a_scheduled_send(): void
    {
        $user = $this->user();
        $draft = $user->messages()->create(['folder' => 'drafts', 'to' => ['bob@example.org'], 'subject' => 'Due', 'text_body' => 'go', 'scheduled_at' => now()->addHour(), 'date' => now()]);
        $other = $this->user();

        $this->actingAs($other)->postJson('/api/messages/'.$draft->id.'/unschedule')->assertNotFound();
        $this->actingAs($user)->postJson('/api/messages/'.$draft->id.'/unschedule')->assertOk()->assertJsonPath('item.scheduled_at', null);
        $this->assertNull($draft->fresh()->scheduled_at);
    }

    public function test_forward_note_and_styled_signature_go_through_the_assistant(): void
    {
        $user = $this->user();
        $msg = $user->messages()->create(['folder' => 'inbox', 'subject' => 'Contract', 'from_email' => 'legal@example.org', 'text_body' => 'Please review the attached contract.', 'date' => now()]);

        // Own key: forward works, the signature is ORYKSA's showcase and is refused.
        Setting::put('ai_provider', 'openai');
        Setting::put('ai_key', 'k');
        Http::fake(['api.openai.com/*' => Http::response(['choices' => [['message' => ['content' => 'Forwarding the contract for your review.']]]])]);
        $this->actingAs($user)->postJson('/api/ai', ['task' => 'forward', 'message_id' => $msg->id, 'instruction' => 'ask for a review by Friday'])
            ->assertOk()->assertJson(['text' => 'Forwarding the contract for your review.']);
        Http::assertSent(fn ($r) => str_contains($r['messages'][1]['content'], 'forwarded message') && str_contains($r['messages'][1]['content'], 'Please review the attached contract.'));
        $this->actingAs($user)->postJson('/api/ai', ['task' => 'signature'])->assertStatus(409)->assertJson(['message' => 'ai_oryksa_only']);

        // ORYKSA: the signature comes back as sanitized HTML.
        Setting::put('ai_provider', 'oryksa');
        Setting::put('ai_key', 'ory');
        config(['ai.oryksa_url' => 'https://oryksa.test/ai']);
        Http::fake(['oryksa.test/*' => Http::response(['text' => "```html\n<div style=\"color:#1b2230\"><strong>Ana</strong><br><a href=\"mailto:ana@example.test\">ana@example.test</a><script>alert(1)</script></div>\n```", 'usage' => ['remaining' => 80]])]);
        $res = $this->actingAs($user)->postJson('/api/ai', ['task' => 'signature', 'instruction' => 'Designer at Studio'])->assertOk();
        $this->assertStringContainsString('<strong>Ana</strong>', $res->json('html'));
        $this->assertStringNotContainsString('<script', $res->json('html'));
        Http::assertSent(fn ($r) => $r['task'] === 'signature' && $r['user']['email'] === $user->email);

        // Saved in the profile, sanitized again; the settings page shows the preview.
        $this->actingAs($user)->putJson('/api/account/profile', ['name' => 'Ana', 'signature' => '', 'signature_html' => $res->json('html').'<img src=x onerror=alert(1)>'])->assertOk();
        $this->assertStringContainsString('<strong>Ana</strong>', $user->fresh()->signature_html);
        $this->assertStringNotContainsString('onerror', $user->fresh()->signature_html);
        $this->actingAs($user)->get('/settings')->assertOk()->assertSee('id="sigPreview"', false)->assertSee('<strong>Ana</strong>', false);
    }

    public function test_the_translator_can_use_the_assistant(): void
    {
        Setting::put('ai_provider', 'openai');
        Setting::put('ai_key', 'k');
        Setting::put('translate_ai', '1');
        Http::fake(['api.openai.com/*' => Http::response(['choices' => [['message' => ['content' => "[[1]]\nOlá mundo\n[[2]]\nAté já"]]]])]);

        $this->actingAs($this->user())->postJson('/api/translate', ['source' => 'en', 'target' => 'pt', 'segments' => ['Hello world', 'See you soon']])
            ->assertOk()->assertJson(['translations' => ['Olá mundo', 'Até já']]);
        Http::assertSent(fn ($r) => str_contains($r['messages'][1]['content'], '[[2]]') && str_contains($r['messages'][1]['content'], 'Português'));
    }

    public function test_user_settings_show_the_assistant_tab_and_the_admin_can_switch_translation_to_the_assistant(): void
    {
        $plain = $this->user();
        $this->actingAs($plain)->get('/settings')->assertOk()->assertSee('data-pane="ai"', false)->assertSee(__('aiPitchAsk'))->assertSee('id="sigCreate"', false);

        $admin = $this->user(true);
        $this->actingAs($admin)->get('/settings')->assertOk()->assertSee('/admin/settings#ai', false);

        // Switch is disabled until an assistant exists, then saves.
        $s = $this->actingAs($admin)->withSession(['admin_verified' => $admin->id]);
        $s->get('/admin/settings')->assertOk()->assertSee('id="translate_ai"', false)->assertSee('name="translate_ai" value="1"  disabled', false);
        Setting::put('ai_provider', 'oryksa');
        Setting::put('ai_key', 'ory');
        $s->put('/admin/settings/translate', ['cf_account_id' => '', 'translate_ai' => '1'])->assertRedirect();
        $this->assertSame('1', Setting::get('translate_ai'));
        $this->assertTrue(\App\Support\Translator::viaAssistant());
    }
}
