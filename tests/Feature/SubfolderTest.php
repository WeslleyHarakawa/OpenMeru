<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * An install served from a folder (https://example.com/mail): every link, asset,
 * form and script path must carry the folder, never assume the domain root.
 */
class SubfolderTest extends TestCase
{
    use RefreshDatabase;

    /** Requests as the web server would hand them to /mail/public_root/index.php. */
    private function under(string $folder, string $path, string $method = 'GET', array $data = [], array $cookies = []): \Illuminate\Testing\TestResponse
    {
        $server = [
            'SCRIPT_NAME' => $folder.'/index.php',
            'SCRIPT_FILENAME' => public_path('index.php'),
            'PHP_SELF' => $folder.'/index.php',
            'REQUEST_URI' => $folder.$path,
            'HTTP_HOST' => 'example.test',
        ];

        // Not $this->call(): it trims the trailing slash, and "/mail/" is exactly what the web server sends.
        $request = \Illuminate\Http\Request::createFromBase(
            \Symfony\Component\HttpFoundation\Request::create('http://example.test'.$folder.$path, $method, $data, $cookies, [], $server)
        );
        $kernel = $this->app->make(\Illuminate\Contracts\Http\Kernel::class);
        $response = $kernel->handle($request);
        $kernel->terminate($request, $response);

        return $this->createTestResponse($response, $request);
    }

    public function test_the_sign_in_page_links_everything_under_the_folder(): void
    {
        config(['app.url' => 'http://example.test/mail']);
        $html = $this->under('/mail', '/')->assertOk()->getContent();

        $this->assertStringContainsString('<meta name="app-base" content="/mail">', $html);
        $this->assertStringContainsString('/mail/assets/css/mail.css', $html);
        $this->assertStringContainsString('/mail/assets/js/mail.js', $html);
        $this->assertStringContainsString('/mail/assets/brand/', $html);
        $this->assertStringContainsString('href="http://example.test/mail/forgot"', $html);
        $this->assertStringContainsString('href="https://openmeru.com/privacy"', $html);
        $this->assertDoesNotMatchRegularExpression('#(href|src|action)="/(assets|forgot|privacy|terms|logout|admin|settings)#', $html, 'a root-relative app path leaked');
    }

    public function test_signed_in_pages_keep_the_folder_in_forms_and_menus(): void
    {
        config(['app.url' => 'http://example.test/mail']);
        $user = User::factory()->create(['email' => 'ana@example.test']);
        $user->forceFill(['is_admin' => true])->save();

        $inbox = $this->actingAs($user)->under('/mail', '/')->assertOk()->getContent();
        $this->assertStringContainsString('action="http://example.test/mail/logout"', $inbox);
        $this->assertStringContainsString('href="http://example.test/mail/settings#profile"', $inbox);
        $this->assertStringContainsString('href="http://example.test/mail/admin"', $inbox);
        $this->assertStringNotContainsString('action="/logout"', $inbox);

        $admin = $this->actingAs($user)->withSession(['admin_verified' => $user->id])->under('/mail', '/admin')->assertOk()->getContent();
        $this->assertStringContainsString('href="http://example.test/mail/admin"', $admin);
        $this->assertStringContainsString('/mail/assets/js/mail.js', $admin);
    }

    public function test_webmail_aliases_redirect_inside_the_folder(): void
    {
        config(['app.url' => 'http://example.test/mail']);
        $this->under('/mail', '/webmail')->assertRedirect('http://example.test/mail');
        $this->under('/mail', '/mail')->assertRedirect('http://example.test/mail');
    }

    public function test_the_root_install_is_unchanged(): void
    {
        $html = $this->get('/')->assertOk()->getContent();
        $this->assertStringContainsString('<meta name="app-base" content="">', $html);
        $this->assertStringContainsString('/assets/css/mail.css', $html);
    }
}
