<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ComposeWindowTest extends TestCase
{
    use RefreshDatabase;

    public function test_settings_offers_compose_in_a_window(): void
    {
        $user = User::factory()->create(['is_admin' => false, 'is_active' => true]);

        $this->actingAs($user)->get(route('settings'))->assertOk()
            ->assertSee('data-action="compose-window"', false)
            ->assertSee(route('login', ['window' => 'compose']), false);
    }

    public function test_the_window_address_marks_the_mail_screen(): void
    {
        $user = User::factory()->create(['is_active' => true]);

        $this->actingAs($user)->get(route('login', ['window' => 'compose']))->assertOk()
            ->assertSee('data-window="compose"', false);
        $this->actingAs($user)->get(route('login'))->assertOk()
            ->assertDontSee('data-window="compose"', false);
    }

    public function test_admin_pages_carry_the_compose_button(): void
    {
        $this->assertStringContainsString(
            'data-action="compose-window"',
            file_get_contents(resource_path('views/admin/layout.blade.php'))
        );
    }
}
