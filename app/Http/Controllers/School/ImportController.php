<?php

namespace App\Http\Controllers\School;

use App\Domains\Imports\Jobs\ProcessImport;
use App\Domains\Imports\Models\Import;
use App\Domains\Tenancy\CurrentSchool;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ImportController extends Controller
{
    /**
     * Who may import what.
     */
    private const ABILITIES = [
        Import::TYPE_STUDENTS => 'students.manage',
        Import::TYPE_STAFF => 'staff.invite',
    ];

    public function index(): View
    {
        $types = array_keys(array_filter(self::ABILITIES, fn (string $ability) => Gate::allows($ability)));
        abort_if($types === [], 403);

        return view('school.imports.index', [
            'types' => $types,
            'imports' => Import::whereIn('import_type', $types)->with('createdBy')->latest()->limit(50)->get(),
        ]);
    }

    public function template(string $type): StreamedResponse
    {
        $this->authorizeType($type);
        $columns = ProcessImport::importerFor($type)::columns();

        return response()->streamDownload(function () use ($columns) {
            $out = fopen('php://output', 'w');
            fputcsv($out, $columns, escape: '');
            fclose($out);
        }, "nataye-{$type}-template.csv", ['Content-Type' => 'text/csv']);
    }

    public function store(Request $request, CurrentSchool $currentSchool): RedirectResponse
    {
        $data = $request->validate([
            'import_type' => ['required', Rule::in(array_keys(self::ABILITIES))],
            'file' => ['required', 'file', 'mimes:csv,txt', 'max:2048'],
        ]);

        $this->authorizeType($data['import_type']);

        $school = $currentSchool->require();
        $path = $request->file('file')->store("imports/{$school->id}", 'local');

        $import = Import::create([
            'import_type' => $data['import_type'],
            'file_path' => $path,
            'original_filename' => $request->file('file')->getClientOriginalName(),
            'created_by_user_id' => $request->user()->id,
        ]);

        ProcessImport::dispatch($import->id, $school->id);

        return redirect()->route('school.imports.show', $import)->with('status', __('File uploaded. Rows are being imported.'));
    }

    public function show(Import $import): View
    {
        $this->authorizeType($import->import_type);

        return view('school.imports.show', ['import' => $import]);
    }

    private function authorizeType(string $type): void
    {
        abort_unless(isset(self::ABILITIES[$type]) && Gate::allows(self::ABILITIES[$type]), 403);
    }
}
