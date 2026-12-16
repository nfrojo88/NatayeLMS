<?php

namespace App\Http\Controllers\School;

use App\Domains\Reporting\DataChecks;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DataChecksController extends Controller
{
    public function __invoke(Request $request, DataChecks $checks): View
    {
        abort_unless(DataChecks::available($request->user()), 403);

        $results = $checks->run($request->user());

        return view('school.data-checks', [
            'checks' => $results,
            'open' => collect($results)->where('count', '>', 0)->count(),
        ]);
    }
}
