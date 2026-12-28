<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** openmeru.com/docs. */
class DocsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['updates.source' => true]);
    }

    public function test_docs_render_the_readme_with_a_section_menu(): void
    {
        $this->get('/docs')->assertOk()
            ->assertSee('<h2 id="how-it-works">', false)
            ->assertSee('href="#how-it-works"', false)
            ->assertDontSee('## ')
            ->assertDontSee('docs/screenshots/inbox.png')
            ->assertSee('buymeacoffee.com/weslleyharakawa');
    }

    public function test_docs_exist_only_on_the_source_site(): void
    {
        config(['updates.source' => false]);
        $this->get('/docs')->assertNotFound();
    }
}
