<?php

namespace App\Domains\Imports\Jobs;

use App\Domains\Imports\Importers\RowImporter;
use App\Domains\Imports\Importers\StaffImporter;
use App\Domains\Imports\Importers\StudentImporter;
use App\Domains\Imports\Models\Import;
use App\Domains\Tenancy\CurrentSchool;
use App\Domains\Tenancy\Models\School;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * Imports a CSV row by row. Each row is all-or-nothing; failed rows are
 * listed with their errors and the rest are kept.
 */
class ProcessImport implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable;

    public const MAX_ROWS = 2000;

    public function __construct(public readonly int $importId, public readonly int $schoolId) {}

    /**
     * @return class-string<RowImporter>
     */
    public static function importerFor(string $type): string
    {
        return match ($type) {
            Import::TYPE_STUDENTS => StudentImporter::class,
            Import::TYPE_STAFF => StaffImporter::class,
        };
    }

    public function handle(CurrentSchool $currentSchool): void
    {
        $school = School::findOrFail($this->schoolId);

        $currentSchool->run($school, function () {
            $import = Import::findOrFail($this->importId);
            $import->update(['status' => 'processing']);

            // Audit entries and status history name the person who uploaded the file.
            $uploader = $import->created_by_user_id ? User::find($import->created_by_user_id) : null;
            $previousUser = Auth::user();
            if ($uploader !== null) {
                Auth::setUser($uploader);
            }

            try {
                $summary = $this->processRows($import);
                $import->update(['status' => 'completed', 'summary_json' => $summary]);
            } catch (Throwable $e) {
                $import->update(['status' => 'failed', 'summary_json' => ['created' => 0, 'failed' => 0, 'errors' => [['row' => null, 'messages' => [$e->getMessage()]]]]]);
                report($e);
            } finally {
                Storage::disk('local')->delete($import->file_path);
                if ($previousUser !== null) {
                    Auth::setUser($previousUser);
                }
            }
        });
    }

    /**
     * @return array{created: int, failed: int, errors: list<array{row: int|null, messages: list<string>}>}
     */
    private function processRows(Import $import): array
    {
        $class = self::importerFor($import->import_type);
        /** @var RowImporter $importer */
        $importer = app($class);

        $handle = fopen(Storage::disk('local')->path($import->file_path), 'r');
        $header = fgetcsv($handle, escape: '');

        if ($header === false) {
            return ['created' => 0, 'failed' => 0, 'errors' => [['row' => null, 'messages' => ['The file is empty.']]]];
        }

        $header = array_map(fn ($h) => strtolower(trim(preg_replace('/^\xEF\xBB\xBF/', '', (string) $h))), $header);
        $missing = array_diff($class::requiredColumns(), $header);

        if ($missing !== []) {
            fclose($handle);

            return ['created' => 0, 'failed' => 0, 'errors' => [['row' => 1, 'messages' => ['Missing columns: '.implode(', ', $missing).'.']]]];
        }

        $created = 0;
        $errors = [];
        $line = 1;

        while (($values = fgetcsv($handle, escape: '')) !== false) {
            $line++;

            if ($values === [null] || trim(implode('', $values)) === '') {
                continue;
            }

            if ($line - 1 > self::MAX_ROWS) {
                $errors[] = ['row' => $line, 'messages' => ['Stopped: a file can have at most '.self::MAX_ROWS.' rows.']];
                break;
            }

            $row = [];
            foreach ($header as $i => $column) {
                $value = isset($values[$i]) ? trim($values[$i]) : '';
                $row[$column] = $value === '' ? null : $value;
            }

            try {
                DB::transaction(fn () => $importer->import($row));
                $created++;
            } catch (ValidationException $e) {
                $errors[] = ['row' => $line, 'messages' => array_values($e->validator->errors()->all())];
            }
        }

        fclose($handle);

        return ['created' => $created, 'failed' => count($errors), 'errors' => $errors];
    }
}
