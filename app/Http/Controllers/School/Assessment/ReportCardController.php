<?php

namespace App\Http\Controllers\School\Assessment;

use App\Domains\Academics\Models\AcademicYear;
use App\Domains\Academics\Models\Section;
use App\Domains\Academics\Models\Term;
use App\Domains\Grading\Actions\GenerateReportCards;
use App\Domains\Grading\Enums\ReportCardStatus;
use App\Domains\Grading\Models\ReportCard;
use App\Domains\Grading\Models\ReportCardComment;
use App\Domains\ParentPortal\GuardianAccess;
use App\Domains\People\Models\Student;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportCardController extends Controller
{
    public const LINK_MINUTES = 30;

    public static function url(ReportCard $card): string
    {
        return URL::temporarySignedRoute('school.report-cards.download', now()->addMinutes(self::LINK_MINUTES), ['card' => $card->id]);
    }

    public function index(Request $request): View
    {
        abort_unless($request->user()->can('report_cards.manage'), 403);

        $year = AcademicYear::where('is_current', true)->first();
        $terms = $year === null ? collect() : Term::where('academic_year_id', $year->id)->orderBy('start_date')->get();
        $sections = $year === null ? collect() : Section::where('academic_year_id', $year->id)->with('grade')->get()
            ->sortBy(fn (Section $s) => [$s->grade->sequence ?? 0, $s->name])->values();

        $term = $terms->firstWhere('id', $request->integer('term_id')) ?? $terms->first();
        $section = $sections->firstWhere('id', $request->integer('section_id'));

        $cards = $term === null || $section === null ? collect() : ReportCard::where('term_id', $term->id)
            ->where('section_id', $section->id)
            ->with('student')
            ->get()
            ->sortBy(fn (ReportCard $c) => [$c->student->last_name, $c->student->first_name])
            ->values();

        $comments = $cards->isEmpty() ? collect() : ReportCardComment::where('term_id', $term->id)
            ->whereIn('student_id', $cards->pluck('student_id'))->get()->keyBy('student_id');

        return view('school.report-cards.index', compact('year', 'terms', 'sections', 'term', 'section', 'cards', 'comments'));
    }

    public function generate(Request $request, GenerateReportCards $generate): RedirectResponse
    {
        abort_unless($request->user()->can('report_cards.manage'), 403);
        [$term, $section] = $this->termAndSection($request);

        $summary = $generate->handle($term, $section);
        $message = "{$summary['queued']} report ".str('card')->plural($summary['queued']).' are being generated.';
        if ($summary['skipped'] > 0) {
            $message .= " {$summary['skipped']} already published were kept.";
        }

        return back()->with('status', $message);
    }

    public function publish(Request $request, GenerateReportCards $generate): RedirectResponse
    {
        abort_unless($request->user()->can('report_cards.manage'), 403);
        [$term, $section] = $this->termAndSection($request);

        $count = $generate->publish($term, $section);

        return back()->with('status', trans_choice(':count report card published.|:count report cards published.', $count));
    }

    public function download(Request $request, ReportCard $card): StreamedResponse
    {
        $student = Student::where('user_id', $request->user()->id)->first();
        $published = $card->status === ReportCardStatus::Published;
        $own = $published && $student !== null && $student->id === $card->student_id;
        $guardian = $published && (bool) app(GuardianAccess::class)->link($request->user(), $card->student)?->can_view_academic;

        abort_unless($request->user()->can('report_cards.manage') || $own || $guardian, 403);
        abort_if($card->storage_key === null, 404);

        $name = 'report-card-'.str($card->student->fullName())->slug().'-'.str($card->term->name)->slug().'.pdf';

        return Storage::disk(ReportCard::DISK)->download($card->storage_key, $name);
    }

    /**
     * @return array{0: Term, 1: Section}
     */
    private function termAndSection(Request $request): array
    {
        $data = $request->validate(['term_id' => ['required', 'integer'], 'section_id' => ['required', 'integer']]);

        return [Term::findOrFail($data['term_id']), Section::findOrFail($data['section_id'])];
    }
}
