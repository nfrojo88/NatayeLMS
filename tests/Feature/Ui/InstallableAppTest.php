<?php

namespace Tests\Feature\Ui;

use App\Domains\Access\SystemRoles;
use App\Domains\Tenancy\Models\School;
use Tests\TestCase;

class InstallableAppTest extends TestCase
{
    public function test_every_layout_links_the_manifest_and_phone_icons(): void
    {
        $this->get('/login')->assertOk()
            ->assertSee('<link rel="manifest" href="'.asset('manifest.webmanifest').'">', false)
            ->assertSee('rel="apple-touch-icon"', false);

        $school = School::factory()->create();
        $admin = $this->memberOf($school, SystemRoles::SCHOOL_ADMIN);

        $this->actingInSchool($admin, $school)->get('/dashboard')->assertOk()
            ->assertSee('rel="manifest"', false)
            // The install button stays hidden until the browser offers installing.
            ->assertSee('data-install-app hidden', false);
    }

    public function test_manifest_is_valid_and_its_icons_exist(): void
    {
        $manifest = json_decode(file_get_contents(public_path('manifest.webmanifest')), true, flags: JSON_THROW_ON_ERROR);

        $this->assertSame('standalone', $manifest['display']);
        $this->assertSame('/dashboard', $manifest['start_url']);
        $this->assertSame('/', $manifest['scope']);

        $purposes = [];
        foreach ($manifest['icons'] as $icon) {
            $path = public_path(ltrim($icon['src'], '/'));
            $this->assertFileExists($path);
            [$width, $height] = getimagesize($path);
            $this->assertSame($icon['sizes'], "{$width}x{$height}");
            $purposes[$icon['purpose']][] = $icon['sizes'];
        }

        // Android needs 192 and 512 icons, in both shapes.
        $this->assertEqualsCanonicalizing(['192x192', '512x512'], $purposes['any']);
        $this->assertEqualsCanonicalizing(['192x192', '512x512'], $purposes['maskable']);
        $this->assertFileExists(public_path('icons/apple-touch-icon.png'));
    }

    public function test_service_worker_never_stores_school_pages(): void
    {
        $worker = file_get_contents(public_path('sw.js'));

        // Pages go to the network; the cache answers only with the offline page.
        $this->assertStringContainsString("request.mode === 'navigate'", $worker);
        $this->assertStringContainsString('event.respondWith(fetch(request).catch(() => caches.match(OFFLINE_URL)));', $worker);
        // Only GET requests for built files and icons are cached.
        $this->assertStringContainsString("if (request.method !== 'GET') return;", $worker);
        $this->assertStringContainsString("url.pathname.startsWith('/build/')", $worker);
        $this->assertStringNotContainsString('/api/', $worker);
        $this->assertSame(1, substr_count($worker, 'cache.put('));
    }

    public function test_offline_page_is_self_contained_and_bilingual(): void
    {
        $page = file_get_contents(public_path('offline.html'));

        $this->assertStringNotContainsStringIgnoringCase('<script', $page);
        $this->assertDoesNotMatchRegularExpression('#(src|href)="(https?:)?//#', $page);
        $this->assertStringContainsString('You are offline', $page);
        $this->assertStringContainsString('lang="am"', $page);
    }

    public function test_account_page_explains_installing_on_android_and_iphone(): void
    {
        $school = School::factory()->create();
        $parent = $this->memberOf($school, SystemRoles::PARENT);

        $this->actingInSchool($parent, $school)->get('/account')->assertOk()
            ->assertSee(__('Use Nataye like an app'))
            ->assertSee(__('Android (Chrome)'))
            ->assertSee(__('iPhone and iPad (Safari)'));
    }
}
