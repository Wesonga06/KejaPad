<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SearchVisibilityTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['app.url' => 'https://kejapad.example']);
    }

    public function test_only_the_landing_page_can_be_indexed(): void
    {
        $this->get('/')->assertOk()->assertHeaderMissing('X-Robots-Tag');

        foreach (['/login', '/register', '/forgot-password', '/qrcode', '/tenant/dashboard', '/missing-page'] as $path) {
            $this->get($path)->assertHeader('X-Robots-Tag', 'noindex, nofollow');
        }
    }

    public function test_landing_page_has_search_and_share_details(): void
    {
        $page = $this->get('/?utm_source=x')->assertOk()
            ->assertSee('<link rel="canonical" href="https://kejapad.example/">', false)
            ->assertSee('<meta property="og:image" content="https://kejapad.example/og-image.png">', false)
            ->assertDontSee('google-site-verification')
            ->assertDontSee('Administrators')
            ->assertDontSee('super-admin')
            ->getContent();

        preg_match('#<script type="application/ld\+json">(.*?)</script>#s', $page, $match);
        $this->assertSame('https://kejapad.example/', json_decode($match[1], true, flags: JSON_THROW_ON_ERROR)['@graph'][0]['url']);

        config(['app.google_site_verification' => 'abc123']);
        $this->get('/')->assertSee('content="abc123"', false);
    }

    public function test_robots_and_sitemap_point_only_to_the_landing_page(): void
    {
        $this->get('/robots.txt')->assertOk()
            ->assertSee('Sitemap: https://kejapad.example/sitemap.xml', false)
            ->assertDontSee('admin');

        $sitemap = simplexml_load_string($this->get('/sitemap.xml')->assertOk()->getContent());
        $this->assertCount(1, $sitemap->url);
        $this->assertSame('https://kejapad.example/', (string) $sitemap->url->loc);
    }

    public function test_the_admin_area_looks_missing_to_everyone_else(): void
    {
        $this->get('/super-admin/dashboard')->assertNotFound();
        $this->get('/super-admin/made-up')->assertNotFound();

        foreach (['landlord', 'tenant', 'caretaker'] as $role) {
            $this->actingAs(User::factory()->create(['role' => $role]))->get('/super-admin/users')->assertNotFound();
        }

        $this->actingAs(User::factory()->create(['role' => 'super_admin']))->get('/super-admin/dashboard')->assertOk();
    }

    public function test_every_icon_exists(): void
    {
        $manifest = json_decode(file_get_contents(public_path('site.webmanifest')), true, flags: JSON_THROW_ON_ERROR);

        foreach ($manifest['icons'] as $icon) {
            [$width, $height] = getimagesize(public_path($icon['src']));
            $this->assertSame($icon['sizes'], "{$width}x{$height}");
        }

        $this->assertSame([180, 180], array_slice(getimagesize(public_path('apple-touch-icon.png')), 0, 2));
        $this->assertSame([1200, 630], array_slice(getimagesize(public_path('og-image.png')), 0, 2));
        $this->assertGreaterThan(0, filesize(public_path('favicon.ico')));
        $this->get('/')->assertSee('/favicon.svg', false);
    }
}
