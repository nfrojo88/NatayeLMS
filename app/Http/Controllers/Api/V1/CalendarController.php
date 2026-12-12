<?php

namespace App\Http\Controllers\Api\V1;

use App\Domains\Calendar\Models\SchoolEvent;
use App\Domains\Tenancy\CurrentSchool;
use App\Http\Controllers\Controller;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * The school calendar for the mobile app: one month at a time.
 */
class CalendarController extends Controller
{
    public function __construct(private readonly CurrentSchool $currentSchool) {}

    public function index(Request $request): JsonResponse
    {
        $request->validate(['month' => ['nullable', 'regex:/^20\d\d-(0[1-9]|1[0-2])$/']]);

        $month = $request->filled('month')
            ? CarbonImmutable::createFromFormat('!Y-m', $request->string('month')->toString())
            : $this->currentSchool->require()->today()->startOfMonth();

        $events = SchoolEvent::visibleTo($this->currentSchool->membership())
            ->between($month, $month->endOfMonth())
            ->get();

        return response()->json([
            'data' => $events->map(fn (SchoolEvent $e) => [
                'id' => $e->id,
                'title' => $e->title,
                'description' => $e->description,
                'category' => $e->category->value,
                'category_label' => $e->category->label(),
                'no_classes' => $e->category->noClasses(),
                'starts_on' => $e->starts_on->toDateString(),
                'ends_on' => $e->ends_on->toDateString(),
                'staff_only' => $e->audience->value === 'staff',
            ])->values(),
            'meta' => ['month' => $month->format('Y-m')],
        ]);
    }
}
