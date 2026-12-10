<?php

namespace Tests\Feature;

use App\Models\ApiToken;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Per-mailbox API tokens: created by the owner, used by connectors with a Bearer header. */
class ApiTokenTest extends TestCase
{
    use RefreshDatabase;

    private function owner(): User
    {
        return User::factory()->create(['email' => 'ana@example.test']);
    }

    public function test_owner_creates_lists_and_revokes_tokens(): void
    {
        $ana = $this->owner();
        $created = $this->actingAs($ana)->postJson('/api/account/tokens', ['name' => 'ORYKSA connector'])->assertCreated();
        $plain = $created->json('token');
        $this->assertStringStartsWith('omk_', $plain);
        $this->assertSame(44, strlen($plain));
        $this->assertDatabaseHas('api_tokens', ['user_id' => $ana->id, 'name' => 'ORYKSA connector', 'token_hash' => hash('sha256', $plain)]);

        $list = $this->actingAs($ana)->getJson('/api/account/tokens')->assertOk()->json('tokens');
        $this->assertCount(1, $list);
        $this->assertSame(substr($plain, 0, 12).'…', $list[0]['prefix']);
        $this->assertArrayNotHasKey('token_hash', $list[0]);

        $this->actingAs($ana)->deleteJson('/api/account/tokens/'.$list[0]['id'])->assertOk();
        $this->assertDatabaseCount('api_tokens', 0);
        $this->withHeader('Authorization', 'Bearer '.$plain)->getJson('/api/me')->assertUnauthorized();
    }

    public function test_a_token_reads_and_sends_as_the_mailbox_without_session_or_csrf(): void
    {
        $ana = $this->owner();
        [, $plain] = ApiToken::issue($ana, 'script');

        $me = $this->withHeader('Authorization', 'Bearer '.$plain)->getJson('/api/me')->assertOk();
        $this->assertSame('ana@example.test', $me->json('email'));
        $this->withHeader('Authorization', 'Bearer '.$plain)->getJson('/api/messages?folder=inbox')->assertOk()->assertJsonStructure(['data', 'total', 'page']);
        // A POST with no CSRF token and no cookie: the Bearer header is the whole credential.
        $this->withHeader('Authorization', 'Bearer '.$plain)->postJson('/api/drafts', ['to' => 'bob@example.org', 'subject' => 'Hi', 'body' => 'From a script'])->assertOk();
        $this->assertNotNull(ApiToken::first()->fresh()->last_used_at);
    }

    public function test_a_token_cannot_touch_the_account_or_other_tokens(): void
    {
        $ana = $this->owner();
        [, $plain] = ApiToken::issue($ana, 'script');
        $h = ['Authorization' => 'Bearer '.$plain];

        $this->withHeaders($h)->putJson('/api/account/password', ['password' => 'new-password-123', 'password_confirmation' => 'new-password-123'])->assertForbidden()->assertJsonPath('message', 'token_scope');
        $this->withHeaders($h)->deleteJson('/api/account')->assertForbidden();
        $this->withHeaders($h)->postJson('/api/account/tokens', ['name' => 'another'])->assertForbidden();
        $this->withHeaders($h)->getJson('/api/account/tokens')->assertForbidden();
        $this->withHeaders($h)->postJson('/api/account/2fa/enable')->assertForbidden();
        $this->withHeaders($h)->get('/admin')->assertForbidden();
        $this->assertDatabaseCount('api_tokens', 1);
    }

    public function test_bad_inactive_and_demo_tokens_are_refused(): void
    {
        $this->withHeader('Authorization', 'Bearer omk_'.str_repeat('x', 40))->getJson('/api/me')->assertUnauthorized();
        $this->withHeader('Authorization', 'Bearer nonsense')->getJson('/api/me')->assertUnauthorized();

        $off = User::factory()->create(['email' => 'off@example.test']);
        [, $plain] = ApiToken::issue($off, 'x');
        $off->forceFill(['is_active' => false])->save();
        $this->withHeader('Authorization', 'Bearer '.$plain)->getJson('/api/me')->assertUnauthorized();

        $this->flushHeaders();
        $demo = User::factory()->create(['email' => 'demo@example.test']);
        $demo->forceFill(['is_demo' => true])->save();
        $this->actingAs($demo)->postJson('/api/account/tokens', ['name' => 'x'])->assertForbidden();
    }

    public function test_two_factor_gates_do_not_apply_to_token_requests(): void
    {
        $ana = $this->owner();
        \App\Support\TwoFactor::setRequired(true);
        [, $plain] = ApiToken::issue($ana, 'script');
        $this->withHeader('Authorization', 'Bearer '.$plain)->getJson('/api/me')->assertOk();
    }

    public function test_the_web_group_runs_token_auth_before_the_token_aware_csrf_check(): void
    {
        // CSRF is not enforced while testing, so the stack itself is asserted; the real-HTTP proof covers the behaviour.
        $this->app->make(\Illuminate\Contracts\Http\Kernel::class);
        $web = app('router')->getMiddlewareGroups()['web'];
        $this->assertSame(\App\Http\Middleware\AuthenticateApiToken::class, $web[0]);
        $this->assertContains(\App\Http\Middleware\PreventRequestForgery::class, $web);
        $this->assertNotContains(\Illuminate\Foundation\Http\Middleware\PreventRequestForgery::class, $web);
    }

    public function test_tokens_are_capped_per_mailbox(): void
    {
        $ana = $this->owner();
        for ($i = 0; $i < 20; $i++) {
            ApiToken::issue($ana, 't'.$i);
        }
        $this->actingAs($ana)->postJson('/api/account/tokens', ['name' => 'one more'])->assertStatus(422);
    }
}
