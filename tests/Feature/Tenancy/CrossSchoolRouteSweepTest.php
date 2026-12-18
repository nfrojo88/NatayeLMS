<?php

namespace Tests\Feature\Tenancy;

use App\Domains\Access\SystemRoles;
use App\Domains\Communication\Notifications\SchoolNotification;
use App\Domains\Tenancy\Models\School;
use App\Models\User;
use Database\Seeders\LocalDemoSeeder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Routing\Route;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route as RouteFacade;
use Illuminate\Support\Facades\URL;
use ReflectionNamedType;
use Tests\TestCase;

/**
 * Every route that takes a school-owned record is called by the School
 * Admin of another school (who holds every permission there) with ids
 * from the demo school. Each call must be refused with 403 or 404. New
 * routes are covered automatically; a route with a parameter this test
 * cannot fill fails until it is handled below.
 */
class CrossSchoolRouteSweepTest extends TestCase
{
    /**
     * Routes that are not school-scoped, by URI prefix. Nataye Academy
     * content belongs to the platform and is shared by every school; its
     * access rules are covered in AcademyTest and AcademyApiTest.
     */
    private const SKIP = ['platform/', 'invitations/', 'livewire', 'storage/', 'reset-password/', 'up', 'academy/courses/', 'academy/lessons/', 'academy/practice/',
        'api/v1/academy/courses/', 'api/v1/academy/lessons/', 'api/v1/academy/practice/'];

    /** Plain (non-model) parameters and a valid value for each. */
    private const SCALARS = ['type' => 'students', 'report' => 'enrollment'];

    private School $victim;

    /** @var array<class-string<Model>, int|string> */
    private array $ids = [];

    protected function setUp(): void
    {
        parent::setUp();
        // Rate limits would answer 429 before the record is even looked up.
        $this->withoutMiddleware(ThrottleRequests::class);
        $this->seed(LocalDemoSeeder::class);
        $this->victim = School::where('code', 'DEMO')->firstOrFail();
        $this->addRecordsTheDemoLacks();
    }

    /**
     * Files, submissions, report cards and similar records the demo data
     * does not create, so every route has a real record to aim at.
     */
    private function addRecordsTheDemoLacks(): void
    {
        $school = $this->victim->id;
        $now = now();
        $id = fn (string $table, array $row) => DB::table($table)->insertGetId($row + ['school_id' => $school, 'created_at' => $now, 'updated_at' => $now]);
        $first = fn (string $table) => DB::table($table)->where('school_id', $school)->value('id');

        $student = $first('students');
        $id('learning_resources', ['title' => 'Notes', 'original_name' => 'notes.pdf', 'storage_key' => 'x/notes.pdf', 'mime_type' => 'application/pdf', 'file_size' => 10]);
        $id('imports', ['import_type' => 'students', 'file_path' => 'x/import.csv']);
        $submission = $id('assignment_submissions', ['assignment_id' => $first('assignments'), 'student_id' => $student, 'attempt_number' => 1, 'submitted_at' => $now]);
        $id('submission_files', ['submission_id' => $submission, 'original_filename' => 'work.pdf', 'storage_key' => 'x/work.pdf', 'mime_type' => 'application/pdf', 'file_size' => 10]);
        $question = DB::table('assessment_questions')->where('school_id', $school)->first();
        $attempt = $id('assessment_attempts', ['assessment_id' => $question->assessment_id, 'student_id' => $student, 'started_at' => $now]);
        $id('assessment_answers', ['attempt_id' => $attempt, 'question_id' => $question->id]);
        $id('report_cards', ['student_id' => $student, 'academic_year_id' => $first('academic_years'), 'term_id' => $first('terms')]);
        $id('video_reports', ['video_id' => $first('videos'), 'reason' => 'other']);
        $id('campuses', ['name' => 'Main campus', 'code' => 'MAIN']);
        $id('message_reports', ['message_id' => $first('messages'), 'reason' => 'Test']);
    }

    public function test_no_route_exposes_another_schools_records(): void
    {
        // Optional features are on in both schools, so their routes are really tried.
        $features = ['messaging_enabled' => true, 'campuses_enabled' => true];
        $this->victim->update(['settings_json' => array_merge($this->victim->settings_json, $features)]);
        $attacker = $this->memberOf(School::factory()->create(['settings_json' => array_merge(School::DEFAULT_SETTINGS, $features)]), SystemRoles::SCHOOL_ADMIN);
        $attackerSchool = $attacker->memberships()->firstOrFail()->school;
        $token = $attacker->createToken('sweep')->plainTextToken;

        $checked = 0;
        $leaks = [];

        foreach (RouteFacade::getRoutes()->getRoutes() as $route) {
            if (! str_contains($route->uri(), '{') || $this->skipped($route)) {
                continue;
            }

            $parameters = $this->parametersFor($route);

            if (array_diff_key($parameters, self::SCALARS) === []) {
                continue; // no record id: the route serves the caller's own school
            }
            $isApi = str_starts_with($route->uri(), 'api/');
            $url = $this->urlFor($route, $parameters);

            foreach (array_diff($route->methods(), ['HEAD']) as $method) {
                $this->app['auth']->forgetGuards();
                $this->flushHeaders();

                $request = $isApi
                    ? $this->withToken($token)->withHeader('X-School-Id', (string) $attackerSchool->id)
                    : $this->actingInSchool($attacker, $attackerSchool);

                $status = $request->json($method, $url)->getStatusCode();
                $checked++;

                if (! in_array($status, [403, 404], true)) {
                    $leaks[] = "{$method} /{$route->uri()} → {$status}";
                }
            }
        }

        $this->assertGreaterThan(100, $checked, 'The sweep should cover the application routes.');
        $this->assertSame([], $leaks, 'Routes answering another school\'s ids');
    }

    private function skipped(Route $route): bool
    {
        foreach (self::SKIP as $prefix) {
            if (str_starts_with($route->uri(), $prefix)) {
                return true;
            }
        }

        // Only the platform admin area, the shared academy and guest pages are meant to work across schools.
        return false;
    }

    /**
     * @return array<string, int|string>
     */
    private function parametersFor(Route $route): array
    {
        $types = [];
        foreach ($route->signatureParameters() as $parameter) {
            $type = $parameter->getType();
            if ($type instanceof ReflectionNamedType && ! $type->isBuiltin()) {
                $types[$parameter->getName()] = $type->getName();
            }
        }

        $values = [];
        foreach ($route->parameterNames() as $name) {
            if ($name === 'notification') {
                $values[$name] = $this->victimNotificationId();
            } elseif ($name === 'token') {
                // Another person's mobile app token: must not be revocable.
                $values[$name] = User::where('email', 'teacher@nataye.test')->firstOrFail()->createToken('victim')->accessToken->getKey();
            } elseif (isset($types[$name]) && is_subclass_of($types[$name], Model::class)) {
                $values[$name] = $this->victimId($types[$name]);
            } elseif (array_key_exists($name, self::SCALARS)) {
                $values[$name] = self::SCALARS[$name];
            } else {
                $this->fail("Route /{$route->uri()} has a parameter {{$name}} the sweep cannot fill. Map it in CrossSchoolRouteSweepTest.");
            }
        }

        return $values;
    }

    /**
     * @param  array<string, int|string>  $parameters
     */
    private function urlFor(Route $route, array $parameters): string
    {
        $isSigned = in_array('signed', $route->gatherMiddleware(), true);

        // Signed links are valid, so the check is the access rule, not the signature.
        return $isSigned
            ? URL::temporarySignedRoute($route->getName(), now()->addMinutes(5), $parameters)
            : route($route->getName(), $parameters);
    }

    /**
     * @param  class-string<Model>  $class
     */
    private function victimId(string $class): int|string
    {
        if (! array_key_exists($class, $this->ids)) {
            $record = $class::withoutGlobalScopes()
                ->when(in_array('school_id', (new $class)->getFillable(), true), fn ($q) => $q->where('school_id', $this->victim->id))
                ->first();

            $this->assertNotNull($record, "The demo school has no {$class} to test with. Add one to LocalDemoSeeder.");
            $this->ids[$class] = $record->getKey();
        }

        return $this->ids[$class];
    }

    private function victimNotificationId(): string
    {
        $user = User::where('email', 'student@nataye.test')->firstOrFail();
        $user->notifyNow(new SchoolNotification($this->victim->id, $this->victim->name, SchoolNotification::KIND_ANNOUNCEMENT, 'Hello', 'Body', '/'), ['database']);

        return $user->notifications()->firstOrFail()->id;
    }
}
