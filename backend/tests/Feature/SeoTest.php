<?php

namespace Tests\Feature;

use App\Models\CmsEntry;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SeoTest extends TestCase
{
    use RefreshDatabase;

    private string $index;

    protected function setUp(): void
    {
        parent::setUp();
        $this->index = tempnam(sys_get_temp_dir(), 'spa');
        copy(base_path('../client/index.html'), $this->index);
        config(['cms.spa_index' => $this->index]);

        CmsEntry::updateOrCreate(['kind' => 'page', 'slug' => 'home'], ['draft' => [], 'published' => ['blocks' => [], 'content' => ['en' => ['meta' => ['title' => 'Home EN']], 'ar' => ['meta' => ['title' => 'Home AR']]]]]);
        CmsEntry::create(['kind' => 'article', 'slug' => 'desert-soil', 'draft' => [], 'published' => [
            'en' => ['title' => 'Desert <soil>', 'summary' => 'Soil summary', 'body' => 'Text', 'cover' => '/cms-media/a.jpg'],
            'ar' => ['title' => '', 'summary' => 'AR summary'],
        ]]);
        CmsEntry::create(['kind' => 'article', 'slug' => 'secret-draft', 'draft' => ['en' => ['title' => 'Draft']], 'published' => null]);
    }

    protected function tearDown(): void
    {
        @unlink($this->index);
        parent::tearDown();
    }

    public function test_sitemap_lists_only_published_content_in_both_languages(): void
    {
        $xml = $this->get('/sitemap.xml')->assertOk()->getContent();

        $this->assertNotFalse(simplexml_load_string($xml));
        $this->assertStringContainsString('/articles/desert-soil</loc>', $xml);
        $this->assertStringContainsString('/ar/articles/desert-soil</loc>', $xml);
        $this->assertStringNotContainsString('secret-draft', $xml);
    }

    public function test_pages_are_served_with_their_own_metadata(): void
    {
        $this->get('/')->assertOk()->assertSee('<title>Home EN</title>', false);
        $this->get('/ar')->assertOk()->assertSee('<title>Home AR</title>', false)->assertSee('dir="rtl"', false);

        $html = $this->get('/articles/desert-soil')->assertOk()->getContent();
        $this->assertStringContainsString('<title>Desert &lt;soil&gt;</title>', $html);
        $this->assertStringContainsString('property="og:type" content="article"', $html);
        $this->assertStringContainsString('hreflang="ar"', $html);
        $this->assertStringContainsString('/cms-media/a.jpg', $html);

        // An empty Arabic title falls back to English; a filled summary does not.
        $this->get('/ar/articles/desert-soil')->assertOk()
            ->assertSee('<title>Desert &lt;soil&gt;</title>', false)->assertSee('AR summary');
    }

    public function test_unknown_pages_drafts_and_missing_assets_are_404(): void
    {
        $this->get('/nope')->assertNotFound()->assertSee('noindex');
        $this->get('/articles/secret-draft')->assertNotFound();
        $this->get('/assets/missing.js')->assertNotFound();
    }
}
