<?php

namespace Tests\Feature\Students;

use App\Domains\Academics\Actions\CreateTerm;
use App\Domains\Academics\Models\ClassOffering;
use App\Domains\Academics\Models\Term;
use App\Domains\Access\SystemRoles;
use App\Domains\Assessments\Actions\RecordMarks;
use App\Domains\Assessments\Actions\SaveAssessment;
use App\Domains\Assessments\Enums\AssessmentStatus;
use App\Domains\Audit\Models\AuditLog;
use App\Domains\Grading\Actions\CalculateResults;
use App\Domains\Grading\Actions\ResultWorkflow;
use App\Domains\Grading\Models\ReportCardComment;
use App\Domains\Grading\Models\YearEndDecision;
use Illuminate\Support\Carbon;
use Tests\Concerns\BuildsAssessmentClass;
use Tests\TestCase;

class TranscriptTest extends TestCase
{
    use BuildsAssessmentClass;

    private function exam(ClassOffering $offering, Term $term, int $score, bool $publish = true): void
    {
        $exam = app(SaveAssessment::class)->handle($offering, [
            'title' => 'Exam', 'term_id' => $term->id, 'assessment_type' => 'exam', 'delivery' => 'paper', 'max_score' => 100, 'weight' => 100,
        ]);
        app(RecordMarks::class)->handle($exam, [$this->student->id => ['score' => $score], $this->classmate->id => ['score' => 50]]);
        $exam->update(['status' => AssessmentStatus::Graded]);
        app(CalculateResults::class)->handle($offering, $term);
        if ($publish) {
            app(ResultWorkflow::class)->approve($offering, $term);
            app(ResultWorkflow::class)->publish($offering, $term);
        }
    }

    public function test_the_transcript_shows_published_results_conduct_and_decisions(): void
    {
        $this->buildClass();
        $english = $this->offering($this->school, $this->section, $this->subject($this->school, 'English', 'ENG'), $this->membershipOf($this->teacher, $this->school)->id);

        $this->inSchool($this->school)->run($this->school, function () use ($english) {
            $this->inSchool($this->school)->set($this->school, $this->membershipOf($this->admin, $this->school));
            $second = app(CreateTerm::class)->handle($this->year, 'Semester 2', Carbon::parse('2027-02-01'), Carbon::parse('2027-07-15'));
            $this->exam($this->offering, $this->term, 80);
            $this->exam($english, $this->term, 60);
            $this->exam($this->offering, $second, 90);
            $this->exam($english, $second, 33, publish: false);

            ReportCardComment::create(['student_id' => $this->student->id, 'term_id' => $this->term->id, 'conduct' => 'B', 'comment' => 'Good']);
            YearEndDecision::create(['student_id' => $this->student->id, 'academic_year_id' => $this->year->id, 'section_id' => $this->section->id,
                'outcome' => 'promoted', 'note' => 'Strong year']);
        });

        $url = "/students/{$this->student->id}/transcript";
        $registrar = $this->memberOf($this->school, SystemRoles::REGISTRAR);

        $this->actingInSchool($registrar, $this->school)->get("/students/{$this->student->id}")->assertSee($url);
        $page = $this->actingInSchool($registrar, $this->school)->get($url)->assertOk()
            ->assertSee($this->student->fullName())->assertSee('2026/27 · Grade 1 A', false)
            ->assertSee('Mathematics')->assertSee('English')
            ->assertSee('80.0 (B)')->assertSee('90.0 (A)')
            // English Semester 2 is not published: only Semester 1 counts.
            ->assertDontSee('33.0')
            ->assertSee('Promoted')->assertSee('Strong year')
            ->getContent();

        // Term averages 70 and 90, so 80 for the year.
        $this->assertStringContainsString('70.0', $page);
        $this->assertMatchesRegularExpression('/Average<\/td>.*?70\.0.*?90\.0.*?80\.0/s', $page);
        $this->assertMatchesRegularExpression('/Conduct<\/td>\s*<td[^>]*>B<\/td>/', $page);

        $this->inSchool($this->school);
        $this->assertTrue(AuditLog::where('action', 'exported')->where('entity_id', $this->student->id)->exists());

        $this->actingInSchool($this->admin, $this->school)->get($url)->assertOk();
        $this->actingInSchool($this->teacher, $this->school)->get($url)->assertForbidden();
        $this->actingInSchool($this->studentUser, $this->school)->get($url)->assertForbidden();
    }

    public function test_a_student_without_results_gets_an_empty_record(): void
    {
        $this->buildClass();

        $this->actingInSchool($this->admin, $this->school)->get("/students/{$this->classmate->id}/transcript")->assertOk()
            ->assertSee('No published results for this year.')->assertSee('Not decided');
    }
}
