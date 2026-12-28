<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class GravatarTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_photo_comes_through_the_server_and_is_asked_for_once(): void
    {
        Http::fake(['www.gravatar.com/*' => Http::response('PNGDATA', 200, ['Content-Type' => 'image/png'])]);
        $user = User::factory()->create(['is_active' => true]);
        $url = route('gravatar', ['email' => ' Someone@Example.com ']);

        $this->actingAs($user)->get($url)->assertOk()->assertHeader('Content-Type', 'image/png');
        $this->actingAs($user)->get($url)->assertOk();

        Http::assertSentCount(1);
        Http::assertSent(fn ($request) => str_contains($request->url(), hash('sha256', 'someone@example.com')));
    }

    public function test_a_changed_photo_is_picked_up_after_an_hour(): void
    {
        Http::fake(['www.gravatar.com/*' => Http::sequence()
            ->push('OLD', 200, ['Content-Type' => 'image/png'])
            ->push('NEW', 200, ['Content-Type' => 'image/png'])]);
        $user = User::factory()->create(['is_active' => true]);
        $url = route('gravatar', ['email' => 'someone@example.com']);

        $this->assertSame('OLD', $this->actingAs($user)->get($url)->getContent());
        $this->travel(61)->minutes();
        $this->assertSame('NEW', $this->actingAs($user)->get($url)->getContent());
    }

    public function test_no_photo_or_switched_off_answers_404(): void
    {
        Http::fake(['www.gravatar.com/*' => Http::response('', 404)]);
        $user = User::factory()->create(['is_active' => true]);

        $this->actingAs($user)->get(route('gravatar', ['email' => 'nobody@example.com']))->assertNotFound();

        config(['avatars.gravatar' => false]);
        $this->actingAs($user)->get(route('gravatar', ['email' => 'other@example.com']))->assertNotFound();
        Http::assertSentCount(1);
    }

    public function test_visitors_cannot_use_it(): void
    {
        Http::fake();
        $this->getJson(route('gravatar', ['email' => 'a@example.com']))->assertUnauthorized();
        Http::assertNothingSent();
    }
}
