<?php

namespace Tests\Feature;

use App\Models\ApiToken;
use App\Models\Setting;
use App\Models\User;
use App\Support\Assistant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class AssistantTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create(['email' => 'ana'.uniqid().'@example.test', 'is_admin' => true]);
    }

    public function test_without_a_provider_the_assistant_is_off(): void
    {
        $admin = $this->admin();
        $this->actingAs($admin)->getJson('/api/ai')->assertOk()->assertJson(['enabled' => false, 'provider' => '']);
        $this->actingAs($admin)->postJson('/api/ai', ['task' => 'write', 'instruction' => 'hi'])->assertStatus(503)->assertJson(['message' => 'ai_unconfigured']);
    }

    public function test_admin_saves_provider_and_key_encrypted_and_the_key_is_never_echoed(): void
    {
        $admin = $this->admin();
        $this->actingAs($admin)->withSession(['admin_verified' => $admin->id])->put('/admin/settings/ai', ['ai_provider' => 'openai', 'ai_key' => 'sk-test-123', 'ai_model' => ''])->assertRedirect();
        $this->assertSame('openai', Setting::get('ai_provider'));
        $this->assertSame('sk-test-123', Setting::get('ai_key'));
        $this->assertNotSame('sk-test-123', DB::table('settings')->where('key', 'ai_key')->value('value'));
        $this->assertTrue(Assistant::configured());
        $this->assertSame('gpt-4o-mini', Assistant::model());

        $page = $this->actingAs($admin)->withSession(['admin_verified' => $admin->id])->get('/admin/settings')->assertOk();
        $page->assertDontSee('sk-test-123');
        $page->assertSee('ai_provider');
        // ORYKSA leads the list, before "Off" and the own-key providers.
        preg_match_all('/<option value="([a-z]*)"/', substr($page->getContent(), strpos($page->getContent(), 'id="ai_provider"')), $m);
        $this->assertSame(['oryksa', '', 'openai', 'anthropic', 'xai', 'openrouter'], array_slice($m[1], 0, 6));

        // Saving again with an empty key keeps the stored one; changing provider drops it.
        $this->actingAs($admin)->withSession(['admin_verified' => $admin->id])->put('/admin/settings/ai', ['ai_provider' => 'openai', 'ai_key' => '', 'ai_model' => 'gpt-4.1']);
        $this->assertSame('sk-test-123', Setting::get('ai_key'));
        $this->assertSame('gpt-4.1', Assistant::model());
        $this->actingAs($admin)->withSession(['admin_verified' => $admin->id])->put('/admin/settings/ai', ['ai_provider' => 'anthropic', 'ai_key' => '']);
        $this->assertSame('', (string) Setting::get('ai_key'));
        $this->assertFalse(Assistant::configured());
    }

    public function test_oryksa_is_preselected_until_something_is_configured(): void
    {
        $admin = $this->admin();
        $page = $this->actingAs($admin)->withSession(['admin_verified' => $admin->id])->get('/admin/settings')->assertOk();
        $this->assertMatchesRegularExpression('/<option value="oryksa"[^>]*selected/', $page->getContent());
    }

    public function test_the_webmail_presents_oryksa_when_no_assistant_is_configured(): void
    {
        $user = User::factory()->create(['email' => 'plain@example.test', 'is_admin' => false]);
        $page = $this->actingAs($user)->get('/')->assertOk();
        $page->assertSee('id="aiPitch"', false);
        $page->assertSee('data-admin="0"', false);
        $page->assertSee('window.AI_ENABLED = false', false);
        $page->assertSee(config('ai.oryksa_signup'), false);
        $page->assertSee('class="oryksa-mark light"', false); // the official ORYKSA mark, not a generic icon
        $this->assertFileExists(public_path('assets/img/oryksa-mark-black.svg'));
        $this->assertFileExists(public_path('assets/img/oryksa-mark-white.svg'));

        $admin = $this->admin();
        $this->actingAs($admin)->get('/')->assertOk()->assertSee('data-admin="1"', false)->assertSee('/admin/settings#ai', false);

        // The reader's translate bar: with no translator the webmail presents ORYKSA instead of a dead end.
        $this->actingAs($user)->postJson('/api/translate', ['source' => 'fr', 'target' => 'en', 'segments' => ['Bonjour']])->assertJson(['message' => 'translate_unconfigured']);
        $js = file_get_contents(public_path('assets/js/mail.js'));
        $this->assertStringContainsString('t("trOryksa")', $js);
        $this->assertStringContainsString('data-action="ai-pitch"', $js);
        $this->assertStringContainsString('ORYKSA', __('trUnavailable'));
    }

    public function test_non_admins_cannot_change_ai_settings(): void
    {
        $user = User::factory()->create(['email' => 'u@example.test', 'is_admin' => false]);
        $this->actingAs($user)->put('/admin/settings/ai', ['ai_provider' => 'openai', 'ai_key' => 'x'])->assertForbidden();
        $this->assertSame('', (string) Setting::get('ai_provider'));
    }

    public function test_openai_compatible_providers_receive_the_prompt_and_return_text(): void
    {
        Setting::put('ai_provider', 'xai');
        Setting::put('ai_key', 'xai-key');
        Http::fake(['api.x.ai/*' => Http::response(['choices' => [['message' => ['content' => "Dear Bob,\n\nSee you Monday."]]]])]);

        $this->actingAs($this->admin())->postJson('/api/ai', ['task' => 'write', 'instruction' => 'tell Bob we meet Monday'])
            ->assertOk()->assertJson(['text' => "Dear Bob,\n\nSee you Monday.", 'usage' => ['provider' => 'xai', 'model' => 'grok-3-mini']]);

        Http::assertSent(function ($request) {
            return $request->url() === 'https://api.x.ai/v1/chat/completions'
                && $request->header('Authorization')[0] === 'Bearer xai-key'
                && $request['model'] === 'grok-3-mini'
                && str_contains($request['messages'][1]['content'], 'tell Bob we meet Monday');
        });
    }

    public function test_anthropic_uses_the_messages_api_and_reply_includes_the_original_message(): void
    {
        Setting::put('ai_provider', 'anthropic');
        Setting::put('ai_key', 'ant-key');
        $user = $this->admin();
        $msg = $user->messages()->create(['folder' => 'inbox', 'subject' => 'Invoice 42', 'from_email' => 'bob@example.org', 'text_body' => 'Please pay invoice 42 by Friday.']);
        Http::fake(['api.anthropic.com/*' => Http::response(['content' => [['type' => 'text', 'text' => 'Hi Bob, paid today.']]])]);

        $this->actingAs($user)->postJson('/api/ai', ['task' => 'reply', 'message_id' => $msg->id, 'draft' => 'say it is paid'])
            ->assertOk()->assertJson(['text' => 'Hi Bob, paid today.']);

        Http::assertSent(fn ($r) => $r->header('x-api-key')[0] === 'ant-key'
            && $r['model'] === 'claude-haiku-5-5'
            && str_contains($r['messages'][0]['content'], 'Please pay invoice 42 by Friday.')
            && str_contains($r['messages'][0]['content'], 'say it is paid'));
    }

    public function test_messages_of_other_mailboxes_are_not_readable_through_the_assistant(): void
    {
        Setting::put('ai_provider', 'openai');
        Setting::put('ai_key', 'k');
        $other = User::factory()->create(['email' => 'other@example.test']);
        $msg = $other->messages()->create(['folder' => 'inbox']);
        Http::fake();

        $this->actingAs($this->admin())->postJson('/api/ai', ['task' => 'summarize', 'message_id' => $msg->id])->assertNotFound();
        Http::assertNothingSent();
    }

    public function test_oryksa_contract_sends_task_and_context_and_maps_quota_and_bad_key(): void
    {
        Setting::put('ai_provider', 'oryksa');
        Setting::put('ai_key', 'ory-key');
        config(['ai.oryksa_url' => 'https://oryksa.test/api/v1/openmeru/ai']);
        $user = $this->admin();
        $msg = $user->messages()->create(['folder' => 'inbox', 'subject' => 'Hello', 'text_body' => 'Long text']);

        Http::fake(['oryksa.test/*' => Http::sequence()
            ->push(['text' => 'Resumo em três pontos', 'usage' => ['interactions' => 1, 'remaining' => 89, 'plan' => 'free']])
            ->push(['error' => 'quota_exceeded', 'upgrade_url' => 'https://oryksa.test/upgrade'], 402)
            ->push(['error' => 'invalid_key'], 401)]);

        $this->actingAs($user)->postJson('/api/ai', ['task' => 'summarize', 'message_id' => $msg->id])
            ->assertOk()->assertJson(['text' => 'Resumo em três pontos', 'usage' => ['provider' => 'oryksa', 'remaining' => 89, 'plan' => 'free']]);
        Http::assertSent(fn ($r) => $r->header('Authorization')[0] === 'Bearer ory-key'
            && $r->hasHeader('X-OpenMeru-Install') && $r->hasHeader('X-OpenMeru-Version')
            && $r['task'] === 'summarize' && $r['locale'] === 'en'
            && $r['context']['subject'] === 'Hello' && $r['context']['body'] === 'Long text');

        $this->actingAs($user)->postJson('/api/ai', ['task' => 'write', 'instruction' => 'x'])
            ->assertStatus(402)->assertJson(['message' => 'ai_quota', 'upgrade_url' => 'https://oryksa.test/upgrade']);
        $this->actingAs($user)->postJson('/api/ai', ['task' => 'write', 'instruction' => 'x'])
            ->assertStatus(502)->assertJson(['message' => 'ai_bad_key']);
    }

    public function test_api_tokens_may_use_the_assistant(): void
    {
        Setting::put('ai_provider', 'openai');
        Setting::put('ai_key', 'k');
        Http::fake(['api.openai.com/*' => Http::response(['choices' => [['message' => ['content' => 'ok']]]])]);
        [, $plain] = ApiToken::issue($this->admin(), 'connector');

        $this->withHeader('Authorization', 'Bearer '.$plain)->postJson('/api/ai', ['task' => 'write', 'instruction' => 'x'])->assertOk()->assertJson(['text' => 'ok']);
    }
}
