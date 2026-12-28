<?php

namespace Tests\Feature;

use App\Support\Locales;
use Tests\TestCase;

/** Terms and Privacy speak of any install, not of openmeru.com mailboxes, in every language. */
class LegalTextTest extends TestCase
{
    public function test_every_language_has_every_paragraph_and_none_assumes_one_domain(): void
    {
        config(['updates.source' => true]);
        foreach (array_keys(Locales::ALL) as $code) {
            $texts = json_decode((string) file_get_contents(lang_path($code.'.json')), true);
            foreach (['privacy', 'terms'] as $page) {
                $view = (string) file_get_contents(resource_path('views/legal/'.$page.'.blade.php'));
                preg_match_all('/legal\.(?:[pt]\.\w+|contactTitle)/', $view, $keys);
                foreach ($keys[0] as $key) {
                    $this->assertArrayHasKey($key, $texts, $code.' '.$key);
                    $this->assertStringNotContainsString('@openmeru.com address', $texts[$key]);
                }
                $this->get('/'.$page.'?lang='.$code)->assertOk()
                    ->assertSee($texts[$page === 'privacy' ? 'legal.p.respTitle' : 'legal.t.providerTitle']);
            }
            $this->assertStringNotContainsString('openmeru.com', $texts['legal.p.intro'].$texts['legal.t.intro'].$texts['legal.p.store1'], $code);
        }
    }
}
