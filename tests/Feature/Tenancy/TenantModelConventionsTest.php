<?php

namespace Tests\Feature\Tenancy;

use App\Domains\Tenancy\Concerns\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * Guards the tenancy rules for every school-owned model, including ones
 * added in later phases (Blueprint §5.5, §6.14).
 */
class TenantModelConventionsTest extends TestCase
{
    public function test_every_school_owned_model_has_an_indexed_school_id(): void
    {
        $models = $this->tenantModels();

        $this->assertNotEmpty($models, 'No tenant models were found.');

        foreach ($models as $class) {
            /** @var Model $model */
            $model = new $class;
            $table = $model->getTable();

            $this->assertTrue(Schema::hasColumn($table, 'school_id'), "{$class}: table {$table} has no school_id column.");

            $indexed = collect(Schema::getIndexes($table))
                ->contains(fn (array $index) => ($index['columns'][0] ?? null) === 'school_id');

            $this->assertTrue($indexed, "{$class}: {$table}.school_id must lead an index.");
        }
    }

    /**
     * @return list<class-string<Model>>
     */
    private function tenantModels(): array
    {
        return collect(File::allFiles(app_path('Domains')))
            ->filter(fn ($file) => Str::contains($file->getPath(), DIRECTORY_SEPARATOR.'Models'))
            ->map(fn ($file) => 'App\\'.str_replace(['/', '.php'], ['\\', ''], Str::after($file->getPathname(), app_path().DIRECTORY_SEPARATOR)))
            ->filter(fn (string $class) => class_exists($class) && in_array(BelongsToSchool::class, class_uses_recursive($class), true))
            ->values()
            ->all();
    }
}
