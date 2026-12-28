<?php

namespace Tests\Feature;

use App\Models\ApiToken;
use App\Models\Message;
use App\Models\Setting;
use App\Models\User;
use App\Support\ScheduledSends;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class HardeningTest extends TestCase
{
    use RefreshDatabase;

    public function test_push_notifications_are_never_posted_inside_the_network(): void
    {
        $user = User::factory()->create();
        $keys = ['p256dh' => 'key', 'auth' => 'auth'];
        foreach (['http://8.8.8.8/push', 'https://127.0.0.1/push', 'https://10.0.0.5/push', 'https://169.254.169.254/latest', 'https://[::1]/push', 'https://localhost/push'] as $endpoint) {
            $this->actingAs($user)->postJson('/api/push/subscribe', ['endpoint' => $endpoint, 'keys' => $keys])->assertStatus(422);
        }
        $this->actingAs($user)->postJson('/api/push/subscribe', ['endpoint' => 'https://8.8.8.8/push', 'keys' => $keys])->assertOk();
        $this->assertSame(1, $user->pushSubscriptions()->count());
    }

    public function test_the_addresses_that_speak_for_the_domain_cannot_be_self_registered(): void
    {
        Setting::put('allow_signup', '1');
        $this->withoutMiddleware(\Illuminate\Routing\Middleware\ThrottleRequests::class);
        foreach (['admin', 'postmaster', 'hostmaster', 'webmaster', 'administrator', 'no.reply'] as $local) {
            $this->postJson('/signup', ['name' => 'X', 'local' => $local, 'password' => 'a-long-password', 'password_confirmation' => 'a-long-password'])
                ->assertStatus(422)->assertJsonPath('message', 'taken');
        }
        $this->assertSame(0, User::count());
        $this->postJson('/signup', ['name' => 'Ana', 'local' => 'ana', 'password' => 'a-long-password', 'password_confirmation' => 'a-long-password'])->assertOk();
    }

    public function test_a_scheduled_message_already_taken_is_not_sent_again(): void
    {
        $user = User::factory()->create();
        $draft = new Message;
        $draft->user_id = $user->id;
        $draft->forceFill(['folder' => 'drafts', 'from_email' => $user->email, 'to' => ['a@example.com'], 'cc' => [], 'bcc' => [], 'subject' => 'S', 'text_body' => 'B', 'date' => now(), 'scheduled_at' => now()->subMinute()])->save();
        // Another run takes it between this run reading the list and sending.
        Message::retrieved(function (Message $message) {
            Message::query()->whereKey($message->id)->update(['scheduled_at' => null]);
        });

        $this->assertSame(0, ScheduledSends::run());
        $this->assertSame('drafts', Message::query()->whereKey($draft->id)->value('folder'));
        // Had it been tried, the failure (no SMTP here) would be written into the draft.
        $this->assertStringNotContainsString('not sent', (string) Message::query()->whereKey($draft->id)->value('snippet'));
    }

    public function test_an_attachment_with_a_slash_in_its_name_downloads(): void
    {
        Storage::fake('local');
        $user = User::factory()->create();
        $message = new Message;
        $message->user_id = $user->id;
        $message->forceFill(['folder' => 'inbox', 'to' => [], 'cc' => [], 'bcc' => [], 'date' => now()])->save();
        Storage::disk('local')->put('attachments/x', 'hello');
        $attachment = $message->attachments()->create(['filename' => 'in/voice\\1.pdf', 'mime' => 'application/pdf', 'size' => 5, 'path' => 'attachments/x']);

        $this->actingAs($user)->get('/attachments/'.$attachment->id)->assertOk()
            ->assertHeader('Content-Disposition', 'attachment; filename=in-voice-1.pdf');
    }

    public function test_a_new_password_ends_the_api_tokens(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $user = User::factory()->create();
        ApiToken::issue($user, 'mine');
        $this->actingAs($user)->putJson('/api/account/password', ['password' => 'another-password', 'password_confirmation' => 'another-password'])->assertOk();
        $this->assertSame(0, $user->apiTokens()->count());

        ApiToken::issue($user, 'mine');
        $this->actingAs($admin)->withSession(['admin_verified' => $admin->id])
            ->put('/admin/accounts/'.$user->id, ['name' => 'U', 'password' => 'set-by-admin-1', 'is_active' => 1])->assertRedirect();
        $this->assertSame(0, $user->apiTokens()->count());
    }

    public function test_a_visitor_cannot_choose_the_address_the_limits_count(): void
    {
        Route::get('/_ip', fn (\Illuminate\Http\Request $request) => $request->ip())->middleware('web');
        $headers = ['X-Forwarded-For' => '1.2.3.4'];

        $this->withServerVariables(['REMOTE_ADDR' => '8.8.8.8'])->get('/_ip', $headers)->assertSee('8.8.8.8');
        foreach (['127.0.0.1', '104.16.0.1'] as $proxy) {
            $this->withServerVariables(['REMOTE_ADDR' => $proxy])->get('/_ip', $headers)->assertSee('1.2.3.4');
        }
    }

    public function test_deleting_a_mailbox_removes_its_photo(): void
    {
        Storage::fake('local');
        $admin = User::factory()->create(['is_admin' => true]);
        $user = User::factory()->create();
        Storage::disk('local')->put('avatars/p.png', 'x');
        $user->forceFill(['avatar_path' => 'avatars/p.png'])->save();

        $this->actingAs($admin)->withSession(['admin_verified' => $admin->id])->delete('/admin/accounts/'.$user->id)->assertRedirect();
        Storage::disk('local')->assertMissing('avatars/p.png');
    }
}
