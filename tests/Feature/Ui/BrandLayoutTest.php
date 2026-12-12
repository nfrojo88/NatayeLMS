<?php

namespace Tests\Feature\Ui;

use App\Domains\Access\SystemRoles;
use App\Domains\Tenancy\Models\School;
use Tests\TestCase;

class BrandLayoutTest extends TestCase
{
    public function test_pages_use_the_brand_shell_with_the_current_page_marked(): void
    {
        $school = School::factory()->create();
        $registrar = $this->memberOf($school, SystemRoles::REGISTRAR);

        $this->actingInSchool($registrar, $school)->get('/students')
            ->assertOk()
            ->assertSee('favicon.svg', false)
            ->assertSee('data-menu-toggle="main-menu"', false)
            ->assertSee('data-theme-toggle', false)
            ->assertSee('href="'.route('school.students.index').'" class="nav-link"  aria-current="page"', false)
            ->assertDontSee('href="'.route('school.guardians.index').'" class="nav-link"  aria-current="page"', false);
    }

    public function test_the_dark_theme_comes_from_the_theme_cookie(): void
    {
        $this->get('/login')->assertOk()->assertDontSee('data-theme="dark"', false);

        $this->withUnencryptedCookie('theme', 'dark')->get('/login')
            ->assertOk()->assertSee('<html lang="en" data-theme="dark">', false);

        // Only "dark" switches the theme; anything else is ignored.
        $this->withUnencryptedCookie('theme', '"><script>')->get('/login')
            ->assertOk()->assertDontSee('data-theme=', false);
    }

    public function test_missing_pages_show_the_branded_error_page(): void
    {
        $this->get('/no-such-page')
            ->assertNotFound()
            ->assertSee('404')
            ->assertSee('Page not found')
            ->assertSee(url('/'), false);
    }

    public function test_brand_fonts_are_bundled_rather_than_loaded_from_another_site(): void
    {
        $css = file_get_contents(resource_path('css/app.css'));

        $this->assertStringContainsString("@import '@fontsource/sora/", $css);
        $this->assertStringNotContainsString('fonts.googleapis.com', $css);
        $this->assertStringNotContainsString('fonts.gstatic.com', $css);
    }
}
