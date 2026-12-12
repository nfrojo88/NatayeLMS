<?php

namespace Tests\Feature\Localization;

use App\Domains\Localization\Locales;
use App\Models\User;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Tests\Concerns\BuildsAssessmentClass;
use Tests\TestCase;

class LocalizationTest extends TestCase
{
    use BuildsAssessmentClass;

    protected function setUp(): void
    {
        parent::setUp();
        $this->buildClass();
    }

    public function test_guest_chooses_amharic_before_signing_in(): void
    {
        $this->get('/login')->assertOk()->assertSee('Sign in')->assertSee('አማርኛ');

        $this->from('/login')->post('/locale', ['locale' => 'am'])->assertRedirect('/login');

        $this->get('/login')->assertOk()->assertSee('<html lang="am">', false)->assertSee('ግባ')->assertSee('የይለፍ ቃል');
    }

    public function test_unknown_language_is_refused(): void
    {
        $this->post('/locale', ['locale' => 'fr'])->assertSessionHasErrors('locale');
    }

    public function test_signed_in_choice_is_saved_on_the_account(): void
    {
        $this->actingInSchool($this->studentUser, $this->school)->post('/locale', ['locale' => 'am'])->assertRedirect();
        $this->assertSame('am', $this->studentUser->refresh()->locale);

        // A new session (another device) uses the saved choice.
        $this->flushSession();
        $this->actingInSchool($this->studentUser, $this->school)->get('/learn')
            ->assertOk()->assertSee('ትምህርቴ')->assertSee('ውጣ')->assertDontSee('>Sign out<', false);
    }

    public function test_school_default_applies_until_the_user_chooses(): void
    {
        $this->inSchool($this->school);
        $this->school->update(['settings_json' => array_merge($this->school->settings_json ?? [], ['default_locale' => 'am'])]);

        $this->actingInSchool($this->studentUser, $this->school)->get('/dashboard')->assertOk()->assertSee('መነሻ');

        $this->studentUser->forceFill(['locale' => 'en'])->save();
        $this->actingInSchool($this->studentUser, $this->school)->get('/dashboard')->assertOk()->assertSee('Dashboard')->assertDontSee('መነሻ');
    }

    public function test_admin_sets_the_school_default_language(): void
    {
        $this->actingInSchool($this->admin, $this->school)->put('/school/settings', [
            'name' => $this->school->name, 'timezone' => 'UTC', 'settings' => ['default_locale' => 'am'],
        ])->assertSessionHasNoErrors();

        $this->assertSame('am', $this->school->refresh()->setting('default_locale'));
    }

    public function test_validation_and_status_messages_are_translated(): void
    {
        $this->studentUser->forceFill(['locale' => 'am'])->save();

        $this->actingInSchool($this->studentUser, $this->school)->post('/notifications/read-all')
            ->assertSessionHas('status', 'ሁሉም ማሳወቂያዎች እንደተነበቡ ምልክት ተደርጎባቸዋል።');

        $this->post('/logout');
        $this->withSession(['locale' => 'am'])->post('/login', ['email' => '', 'password' => ''])
            ->assertSessionHasErrors(['email' => 'ኢሜይል ያስፈልጋል።']);
    }

    public function test_api_follows_accept_language(): void
    {
        $this->studentUser->update(['password' => Hash::make('secret-pass')]);

        $this->withHeader('Accept-Language', 'am-ET,am;q=0.9,en;q=0.5')
            ->postJson('/api/v1/auth/token', ['email' => $this->studentUser->email, 'password' => 'wrong', 'device_name' => 'x'])
            ->assertUnprocessable()
            ->assertJsonPath('errors.email.0', 'ኢሜይሉ ወይም የይለፍ ቃሉ ትክክል አይደለም።');

        $token = $this->studentUser->createToken('t')->plainTextToken;
        $this->flushHeaders();
        $this->withToken($token)->withHeader('Accept-Language', 'am')
            ->withHeader('X-School-Id', '999999')->getJson('/api/v1/student/courses')
            ->assertForbidden()->assertJsonPath('message', 'ወደዚህ ትምህርት ቤት የመግባት ፈቃድ የለዎትም።');
    }

    public function test_locale_resolution_order(): void
    {
        $user = new User(['name' => 'x']);
        $this->assertSame('en', Locales::resolve($user, null));
        $this->assertSame('am', Locales::resolve($user, 'am'));
        $user->locale = 'en';
        $this->assertSame('en', Locales::resolve($user, 'am'));
        $this->assertSame('am', Locales::fromHeader('fr-FR, am;q=0.8'));
        $this->assertNull(Locales::fromHeader('fr, de'));
    }

    /**
     * Every phrase passed to __() or trans_choice() has an Amharic
     * translation with the same :placeholders.
     */
    public function test_teacher_pages_show_in_amharic(): void
    {
        $teacher = $this->teacher;
        $teacher->forceFill(['locale' => 'am'])->save();

        $pages = [
            route('school.classes.index') => 'ክፍሎቼ',
            route('school.classes.show', $this->offering) => 'ኮርስ አዘጋጅ',
            route('school.classes.attendance', $this->offering) => 'ሁሉንም እንደተገኙ ምልክት አድርግ',
            route('school.classes.assignments.create', $this->offering) => 'አዲስ የቤት ሥራ',
            route('school.classes.assessments.create', $this->offering) => 'አዲስ ምዘና',
            route('school.classes.results', $this->offering) => 'የውጤት መዝገብ',
        ];

        foreach ($pages as $url => $phrase) {
            $this->actingInSchool($teacher, $this->school)->get($url)
                ->assertOk()->assertSee($phrase, false)->assertDontSee('>Save draft<', false);
        }
    }

    public function test_admin_pages_show_in_amharic(): void
    {
        $this->admin->forceFill(['locale' => 'am'])->save();

        $pages = [
            route('school.settings.edit') => 'የትምህርት ቤቱ ስም',
            route('school.students.index') => 'ተማሪ መዝግብ',
            route('school.students.show', $this->student) => 'አሳዳጊዎች',
            route('school.staff.index') => 'ሚናዎች',
            route('school.academics.years.index') => 'አዲስ የትምህርት ዘመን',
            route('school.campuses.index') => 'ቅርንጫፍ ጨምር',
            route('school.imports.index') => 'የCSV ፋይል ስቀል',
            route('school.grading.index') => 'የውጤት መለኪያዎች',
            route('school.report-cards.index') => 'የውጤት ካርዶች',
        ];

        foreach ($pages as $url => $phrase) {
            $this->actingInSchool($this->admin, $this->school)->get($url)
                ->assertOk()->assertSee($phrase, false)->assertDontSee('>Save settings<', false);
        }

        // Status messages after saving are translated too.
        $this->actingInSchool($this->admin, $this->school)->post(route('school.campuses.store'), ['name' => 'Bole', 'code' => 'BOLE'])
            ->assertSessionHas('status', 'ቅርንጫፉ ተጨምሯል።');
    }

    public function test_every_translatable_phrase_has_an_amharic_translation(): void
    {
        $amharic = json_decode(File::get(lang_path('am.json')), true, flags: JSON_THROW_ON_ERROR);
        $files = collect(File::allFiles(resource_path('views')))->merge(File::allFiles(app_path()))
            ->filter(fn ($f) => str_ends_with($f->getFilename(), '.php'));

        $missing = [];
        foreach ($files as $file) {
            preg_match_all("/(?:__|trans_choice)\\(\\s*'((?:[^'\\\\]|\\\\.)*)'/", $file->getContents(), $m);

            foreach ($m[1] as $key) {
                $key = stripslashes($key);

                if (preg_match('/^[a-z_]+\.[a-z_.]+$/', $key)) {
                    continue; // group keys such as auth.failed live in lang/am/*.php
                }

                if (! array_key_exists($key, $amharic)) {
                    $missing[] = "{$key}  ({$file->getRelativePathname()})";

                    continue;
                }

                preg_match_all('/:([a-z_]+)/', $key, $want);
                preg_match_all('/:([a-z_]+)/', $amharic[$key], $have);
                $this->assertEqualsCanonicalizing(array_unique($want[1]), array_unique($have[1]), "Placeholders differ for: {$key}");
            }
        }

        $this->assertSame([], array_values(array_unique($missing)), 'Missing Amharic translations');
    }
}
