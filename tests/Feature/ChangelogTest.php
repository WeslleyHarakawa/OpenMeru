<?php

namespace Tests\Feature;

use App\Support\Version;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** openmeru.com/changelog tells people what each version changed. */
class ChangelogTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['updates.source' => true]);
    }

    public function test_the_page_lists_the_current_version(): void
    {
        $this->get('/changelog')->assertOk()->assertSee('<h2>'.Version::current().' · ', false);
    }

    public function test_a_browser_on_the_version_address_lands_on_the_changelog_and_installs_still_get_json(): void
    {
        $this->get('/version', ['Accept' => 'text/html,application/xhtml+xml,*/*;q=0.8'])->assertRedirect(route('changelog'));
        $this->getJson('/version')->assertOk()->assertJsonPath('version', Version::current());
        $this->get('/version', ['Accept' => '*/*'])->assertOk()->assertJsonPath('version', Version::current());
    }

    public function test_the_footer_links_the_project_even_with_the_name_changed(): void
    {
        $this->get('/changelog')->assertOk()
            ->assertSee('href="https://openmeru.com"', false)
            ->assertSee('href="https://www.linkedin.com/in/weslleyharakawa"', false)
            ->assertSee('href="https://buymeacoffee.com/weslleyharakawa"', false)
            ->assertSee('href="https://github.com/WeslleyHarakawa/OpenMeru"', false);
    }

    public function test_every_install_has_the_same_footer_whatever_its_brand(): void
    {
        config(['updates.source' => false]);
        \App\Models\Setting::put('brand_name', 'ClientSpace Hosting');

        $this->get('/')->assertOk()
            ->assertSee('href="https://openmeru.com"', false)
            ->assertSee('href="https://github.com/WeslleyHarakawa/OpenMeru"', false)
            ->assertSee('href="https://github.com/WeslleyHarakawa/OpenMeru/blob/main/LICENSE"', false)
            ->assertSee('href="https://buymeacoffee.com/weslleyharakawa"', false);
    }

    public function test_the_credit_line_stays_in_english_and_the_links_are_short(): void
    {
        config(['updates.source' => false]);

        $this->withHeader('Accept-Language', 'pt-BR')->get('/')->assertOk()
            ->assertSee('All rights reserved.')
            ->assertSee('Created by <a', false)
            ->assertSee('data-i18n="footerPrivacy">', false)
            ->assertSee('data-i18n="footerTerms">', false);

        // The browser rewrites these from its dictionary, so the keys have to be in it.
        foreach (array_keys(\App\Support\Locales::ALL) as $locale) {
            $words = \App\Support\Locales::dictionary($locale);
            $this->assertArrayHasKey('footerPrivacy', $words, $locale);
            $this->assertArrayHasKey('footerTerms', $words, $locale);
        }
    }

    public function test_terms_and_privacy_are_the_ones_on_openmeru_com(): void
    {
        $this->get('/terms')->assertOk();
        config(['updates.source' => false]);

        $this->get('/terms')->assertRedirect('https://openmeru.com/terms');
        $this->get('/privacy')->assertRedirect('https://openmeru.com/privacy');
        $this->get('/')->assertSee('href="https://openmeru.com/terms"', false);
    }

    public function test_other_installs_have_no_changelog_page(): void
    {
        config(['updates.source' => false]);
        $this->get('/changelog')->assertNotFound();
    }
}
