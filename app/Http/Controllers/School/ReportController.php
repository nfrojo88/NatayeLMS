<?php

namespace App\Http\Controllers\School;

use App\Domains\Academics\Enums\EnrollmentStatus;
use App\Domains\Academics\Models\Term;
use App\Domains\People\Models\Student;
use App\Domains\Reporting\Reports;
use App\Domains\Reporting\ReportTable;
use App\Domains\Tenancy\CurrentSchool;
use App\Http\Controllers\Controller;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function __construct(private readonly Reports $reports, private readonly CurrentSchool $currentSchool) {}

    public function index(): View
    {
        $available = collect(Reports::DEFINITIONS)->filter(fn ($definition) => Gate::allows($definition[3]));
        abort_if($available->isEmpty(), 403);

        return view('school.reports.index', ['reports' => $available]);
    }

    public function show(Request $request, string $report): View|Response|StreamedResponse
    {
        $definition = Reports::DEFINITIONS[$report] ?? abort(404);
        abort_unless(Gate::allows($definition[3]), 403);

        $filters = $request->validate([
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date'],
            'section_id' => ['nullable', 'integer'],
            'term_id' => ['nullable', 'integer'],
            'student_id' => ['nullable', 'integer'],
            'threshold' => ['nullable', 'numeric', 'min:1', 'max:100'],
            'action' => ['nullable', 'string', 'max:64'],
            'format' => ['nullable', 'in:csv,pdf'],
        ]);

        $table = $this->reports->run($report, $filters);

        return match ($filters['format'] ?? null) {
            'csv' => $this->csv($report, $table),
            'pdf' => $this->pdf($report, $table),
            default => view('school.reports.show', [
                'key' => $report,
                'definition' => $definition,
                'table' => $table,
                'filters' => $filters,
                'period' => $this->reports->defaultPeriod(),
                'sections' => in_array('section', $definition[2], true) ? $this->reports->sections() : collect(),
                'terms' => in_array('term', $definition[2], true) ? $this->terms() : collect(),
                'students' => in_array('student', $definition[2], true) ? $this->students() : collect(),
            ]),
        };
    }

    private function csv(string $key, ReportTable $table): StreamedResponse
    {
        return response()->streamDownload(function () use ($table) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // UTF-8 marker so spreadsheets read names correctly
            foreach ($table->csvRows() as $row) {
                fputcsv($out, $row, escape: '');
            }
            fclose($out);
        }, $this->filename($key, 'csv'), ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function pdf(string $key, ReportTable $table): Response
    {
        return Pdf::loadView('pdf.report', ['table' => $table, 'school' => $this->currentSchool->require()])
            ->setPaper('a4', count($table->columns) > 6 ? 'landscape' : 'portrait')
            ->download($this->filename($key, 'pdf'));
    }

    private function filename(string $key, string $extension): string
    {
        return Str::slug($this->currentSchool->require()->code.'-'.$key).'-'.now()->format('Ymd').'.'.$extension;
    }

    private function terms()
    {
        $year = $this->reports->currentYear();

        return $year === null ? collect() : Term::where('academic_year_id', $year->id)->orderBy('start_date')->get();
    }

    private function students()
    {
        return Student::whereHas('enrollments', fn ($q) => $q->where('status', EnrollmentStatus::Active))
            ->orderBy('last_name')->orderBy('first_name')->get(['id', 'first_name', 'middle_name', 'last_name', 'admission_number']);
    }
}
