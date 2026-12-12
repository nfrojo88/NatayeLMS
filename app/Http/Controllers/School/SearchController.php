<?php

namespace App\Http\Controllers\School;

use App\Domains\Search\QuickSearch;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SearchController extends Controller
{
    public function __invoke(Request $request, QuickSearch $search): View
    {
        abort_unless($search->available($request->user()), 403);

        $validated = $request->validate(['q' => ['nullable', 'string', 'max:100']]);
        $term = trim($validated['q'] ?? '');
        $tooShort = $term !== '' && mb_strlen($term) < 2;

        $results = ($term === '' || $tooShort) ? [] : $search->search($request->user(), $term);

        return view('school.search', [
            'term' => $term,
            'tooShort' => $tooShort,
            'results' => $results,
            'total' => collect($results)->sum(fn ($group) => $group->count()),
        ]);
    }
}
