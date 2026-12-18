<?php

namespace App\Domains\Library\Models;

use App\Domains\Audit\Concerns\Auditable;
use App\Domains\Tenancy\Concerns\BelongsToSchool;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A title in the school library, with the number of copies (Decision #106).
 *
 * @property int|null $on_loan_count
 */
class LibraryBook extends Model
{
    use Auditable, BelongsToSchool;

    protected $fillable = ['school_id', 'title', 'author', 'isbn', 'category', 'shelf', 'copies', 'archived_at', 'added_by_user_id'];

    protected $attributes = ['author' => null, 'isbn' => null, 'category' => null, 'shelf' => null, 'archived_at' => null];

    protected function casts(): array
    {
        return ['copies' => 'integer', 'archived_at' => 'datetime'];
    }

    /** @return HasMany<LibraryLoan, $this> */
    public function loans(): HasMany
    {
        return $this->hasMany(LibraryLoan::class);
    }

    /** @param Builder<LibraryBook> $query */
    public function scopeOnShelf(Builder $query): void
    {
        $query->whereNull('archived_at');
    }

    /** @param Builder<LibraryBook> $query */
    public function scopeWithOnLoan(Builder $query): void
    {
        $query->withCount(['loans as on_loan_count' => fn ($q) => $q->whereNull('returned_on')]);
    }

    /** @param Builder<LibraryBook> $query */
    public function scopeSearch(Builder $query, ?string $term): void
    {
        $term = trim((string) $term);
        if ($term === '') {
            return;
        }
        $like = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $term).'%';
        $query->where(fn ($q) => $q->where('title', 'like', $like)->orWhere('author', 'like', $like)
            ->orWhere('isbn', 'like', $like)->orWhere('category', 'like', $like));
    }

    /** Copies on the shelf now; needs withOnLoan(). */
    public function available(): int
    {
        return max(0, $this->copies - (int) $this->on_loan_count);
    }
}
