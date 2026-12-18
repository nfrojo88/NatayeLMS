<?php

namespace App\Http\Controllers\School;

use App\Domains\Communication\Actions\NotifyStudents;
use App\Domains\Communication\Notifications\SchoolNotification;
use App\Domains\People\Enums\StudentStatus;
use App\Domains\People\Models\Student;
use App\Domains\Tenancy\CurrentSchool;
use App\Domains\Transport\Models\BusNotice;
use App\Domains\Transport\Models\BusRider;
use App\Domains\Transport\Models\BusRoute;
use App\Domains\Transport\Models\BusStop;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Bus routes, stops and riders (Decision #108).
 */
class TransportController extends Controller
{
    public function __construct(private readonly CurrentSchool $currentSchool) {}

    public function index(): View
    {
        return view('school.transport.index', [
            'routes' => BusRoute::withCount(['riders', 'stops'])->orderBy('name')->get(),
            'riders' => BusRider::count(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $route = BusRoute::create($this->validated($request));

        return redirect()->route('school.transport.show', $route)->with('status', __('Route created. Add its stops next.'));
    }

    public function show(BusRoute $route): View
    {
        $route->loadCount('riders')->load('stops');
        $riders = $route->riders()->with(['student.activeEnrollment.section.grade', 'stop'])->get()
            ->sortBy(fn (BusRider $r) => [$r->stop?->position ?? PHP_INT_MAX, $r->student->fullName()])->values();

        return view('school.transport.show', [
            'route' => $route,
            'riders' => $riders,
            'notices' => $route->notices()->with('postedBy.user')->latest()->limit(10)->get(),
        ]);
    }

    public function update(Request $request, BusRoute $route): RedirectResponse
    {
        $data = $this->validated($request);
        $riders = $route->riders()->count();
        if ($data['seats'] !== null && $data['seats'] < $riders) {
            throw ValidationException::withMessages(['seats' => __(':count students take this bus already.', ['count' => $riders])]);
        }
        $route->update($data);

        return back()->with('status', __('Route saved.'));
    }

    public function destroy(BusRoute $route): RedirectResponse
    {
        if ($route->riders()->exists()) {
            return back()->withErrors(['route' => __('Move or remove the students on this route first.')]);
        }
        $route->delete();

        return redirect()->route('school.transport.index')->with('status', __('Route deleted.'));
    }

    public function storeStop(Request $request, BusRoute $route): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'morning_time' => ['nullable', 'date_format:H:i'],
            'afternoon_time' => ['nullable', 'date_format:H:i'],
        ]);
        if ($route->stops()->count() >= 40) {
            throw ValidationException::withMessages(['name' => __('A route can have up to 40 stops.')]);
        }
        $route->stops()->create($data + ['position' => (int) $route->stops()->max('position') + 1]);

        return back()->with('status', __('Stop added.'));
    }

    public function destroyStop(BusRoute $route, BusStop $stop): RedirectResponse
    {
        abort_unless($stop->bus_route_id === $route->id, 404);
        $stop->delete();

        return back()->with('status', __('Stop removed. Students who used it need a new stop.'));
    }

    public function addRider(Request $request, BusRoute $route): RedirectResponse
    {
        $data = $request->validate([
            'admission_number' => ['required', 'string', 'max:50'],
            'bus_stop_id' => ['nullable', 'integer'],
        ]);
        $student = Student::where('admission_number', trim($data['admission_number']))->first()
            ?? throw ValidationException::withMessages(['admission_number' => __('No student has this admission number.')]);
        if ($student->status !== StudentStatus::Active) {
            throw ValidationException::withMessages(['admission_number' => __('Only current students can be added to a bus.')]);
        }
        $stopId = isset($data['bus_stop_id']) ? (int) $data['bus_stop_id'] : null;
        if ($stopId !== null && ! $route->stops()->whereKey($stopId)->exists()) {
            throw ValidationException::withMessages(['bus_stop_id' => __('Choose a stop on this route.')]);
        }

        $moved = DB::transaction(function () use ($route, $student, $stopId, $request) {
            $route = BusRoute::whereKey($route->id)->lockForUpdate()->firstOrFail();
            $existing = BusRider::where('student_id', $student->id)->with('route')->first();
            if ($existing?->bus_route_id !== $route->id && $route->seats !== null && $route->riders()->count() >= $route->seats) {
                throw ValidationException::withMessages(['admission_number' => __('Every seat on this bus is taken.')]);
            }
            $from = $existing !== null && $existing->bus_route_id !== $route->id ? $existing->route->name : null;
            BusRider::updateOrCreate(['student_id' => $student->id], [
                'bus_route_id' => $route->id, 'bus_stop_id' => $stopId, 'added_by_user_id' => $request->user()->id,
            ]);

            return $from;
        });

        return back()->with('status', $moved === null
            ? __(':name takes this bus now.', ['name' => $student->fullName()])
            : __(':name moved here from :route.', ['name' => $student->fullName(), 'route' => $moved]));
    }

    public function removeRider(BusRoute $route, BusRider $rider): RedirectResponse
    {
        abort_unless($rider->bus_route_id === $route->id, 404);
        $rider->load('student');
        $rider->delete();

        return back()->with('status', __(':name no longer takes this bus.', ['name' => $rider->student->fullName()]));
    }

    public function notice(Request $request, BusRoute $route, NotifyStudents $notify): RedirectResponse
    {
        $data = $request->validate(['body' => ['required', 'string', 'max:500']]);
        $body = trim($data['body']);
        BusNotice::create(['bus_route_id' => $route->id, 'body' => $body, 'posted_by_membership_id' => $this->currentSchool->membership()?->id]);
        $notify->handle($route->riders()->pluck('student_id'), SchoolNotification::KIND_TRANSPORT, "School bus: {$route->name}", $body, route('dashboard'), true);

        return back()->with('status', __('Message sent to the students and families on this route.'));
    }

    public function print(BusRoute $route): View
    {
        $route->load('stops');

        return view('school.print.bus-route', [
            'route' => $route,
            'riders' => $route->riders()->with(['student.activeEnrollment.section.grade', 'student.guardianLinks' => fn ($q) => $q->whereNotNull('verified_at')->with('guardian'), 'stop'])->get()
                ->sortBy(fn (BusRider $r) => [$r->stop?->position ?? PHP_INT_MAX, $r->student->fullName()])->values(),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request): array
    {
        $phone = ['nullable', 'string', 'max:30', 'regex:/^\+?[0-9 ()-]{7,}$/'];
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'vehicle' => ['nullable', 'string', 'max:50'],
            'driver_name' => ['nullable', 'string', 'max:120'],
            'driver_phone' => $phone,
            'assistant_name' => ['nullable', 'string', 'max:120'],
            'assistant_phone' => $phone,
            'seats' => ['nullable', 'integer', 'min:1', 'max:120'],
        ]);

        return array_merge(array_fill_keys(['vehicle', 'driver_name', 'driver_phone', 'assistant_name', 'assistant_phone', 'seats'], null), $data, [
            'seats' => isset($data['seats']) ? (int) $data['seats'] : null,
        ]);
    }
}
