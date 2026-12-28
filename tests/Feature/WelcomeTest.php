<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\Welcome;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WelcomeTest extends TestCase
{
    use RefreshDatabase;

    public function test_an_admin_gets_the_welcome_once(): void
    {
        $admin = User::factory()->create(['is_admin' => true, 'is_active' => true]);

        $this->actingAs($admin)->get(route('login'))->assertOk();
        $this->actingAs($admin)->get(route('login'))->assertOk();
        $this->assertSame(1, $admin->messages()->count());

        $message = $admin->messages()->first();
        $this->assertSame(Welcome::EMAIL, $message->from_email);
        $this->assertFalse($message->is_read);

        $message->delete();
        $this->actingAs($admin)->get(route('login'))->assertOk();
        $this->assertSame(0, $admin->messages()->count());
    }

    public function test_other_mailboxes_get_nothing(): void
    {
        $user = User::factory()->create(['is_admin' => false, 'is_active' => true]);

        $this->actingAs($user)->get(route('login'))->assertOk();
        $this->assertSame(0, $user->messages()->count());
    }

    public function test_every_language_has_the_text_the_address_and_the_coffee_link(): void
    {
        foreach (array_keys(\App\Support\Locales::ALL) as $locale) {
            $text = Welcome::content($locale);
            $this->assertNotSame('founderSubject', $text['subject'], $locale);
            $this->assertStringContainsString(Welcome::EMAIL, $text['text'], $locale);
            $this->assertStringContainsString(Welcome::COFFEE, $text['html'], $locale);
            $this->assertStringContainsString('<a href="'.Welcome::LINKEDIN.'" target="_blank" rel="noopener">Weslley Harakawa</a>', $text['html'], $locale);
            $this->assertStringContainsString('<a href="'.Welcome::SITE.'" target="_blank" rel="noopener">OpenMeru</a>', $text['html'], $locale);
        }
    }
}
