<?php

namespace Tests\Feature;

use App\Support\Locales;
use Tests\TestCase;

/** openmeru.com/docs exists in every interface language. */
class DocsLanguagesTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['updates.source' => true]);
    }

    private function occurrences(string $pattern, string $file): int
    {
        return preg_match_all($pattern, str_replace("\r\n", "\n", (string) file_get_contents($file)));
    }

    public function test_every_language_has_the_whole_guide(): void
    {
        foreach (array_keys(Locales::ALL) as $code) {
            if ($code === 'en') {
                continue;
            }
            $file = base_path('docs/i18n/'.$code.'.md');
            $this->assertFileExists($file);
            // Same commands, same sub-sections, nothing left to fill in.
            foreach (['/^\s*```/m', '/^### /m', '/^#### /m', '/^\| `openmeru_/m', '/^\| `(GET|POST|PATCH|DELETE) /m'] as $pattern) {
                $this->assertSame($this->occurrences($pattern, base_path('README.md')), $this->occurrences($pattern, $file), $code.' '.$pattern);
            }
            $this->assertSame(0, $this->occurrences('/\[\[\d\]\]/', $file), $code);
        }
    }

    public function test_the_page_follows_the_chosen_language_and_keeps_section_ids_unique(): void
    {
        foreach (['en' => 'Security notes', 'pt_BR' => 'Notas de segurança', 'de' => 'Sicherheitshinweise', 'zh' => '安全说明'] as $code => $heading) {
            $html = $this->get('/docs?lang='.$code)->assertOk()->assertSee($heading)->getContent();
            preg_match_all('/<h2 id="([^"]*)"/', $html, $ids);
            $this->assertSame(count($ids[1]), count(array_unique($ids[1])), $code);
        }
    }
}
