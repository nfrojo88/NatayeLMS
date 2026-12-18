<?php

namespace App\Http\Controllers\Platform;

use App\Domains\Academy\Academy;
use App\Domains\Academy\Enums\Audience;
use App\Domains\Academy\Enums\RequestStatus;
use App\Domains\Academy\Models\AcademyAccessCode;
use App\Domains\Academy\Models\AcademyPlan;
use App\Domains\Academy\Models\AcademySubscription;
use App\Domains\Academy\Models\AcademySubscriptionRequest;
use App\Domains\Tenancy\Models\School;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Nataye admin: plans and prices, subscriptions, payment requests and access codes (Decision #112).
 */
class AcademySubscriptionController extends Controller
{
    public function __construct(private readonly Academy $academy) {}

    public function index(): View
    {
        $today = $this->academy->today();

        return view('platform.academy.subscriptions', [
            'plans' => AcademyPlan::orderBy('audience')->orderBy('months')->get(),
            'pending' => AcademySubscriptionRequest::where('status', RequestStatus::Pending)->with('school', 'user', 'requestedBy', 'plan')->oldest()->get(),
            'active' => AcademySubscription::whereNull('cancelled_at')->whereDate('ends_on', '>=', $today)
                ->with('school', 'user', 'plan')->orderBy('ends_on')->get(),
            'schools' => School::orderBy('name')->get(['id', 'name']),
            'today' => $today,
        ]);
    }

    public function storePlan(Request $request): RedirectResponse
    {
        AcademyPlan::create($this->planData($request));

        return back()->with('status', __('Plan added.'));
    }

    public function updatePlan(Request $request, AcademyPlan $plan): RedirectResponse
    {
        $plan->update($this->planData($request) + ['is_active' => $request->boolean('is_active')]);

        return back()->with('status', __('Plan saved.'));
    }

    public function storeSubscription(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'academy_plan_id' => ['required', 'integer', 'exists:academy_plans,id'],
            'school_id' => ['nullable', 'integer', 'exists:schools,id'],
            'email' => ['nullable', 'email', 'max:255'],
            'note' => ['nullable', 'string', 'max:200'],
        ]);
        $plan = AcademyPlan::findOrFail($data['academy_plan_id']);
        $school = $plan->audience === Audience::School
            ? (School::find($data['school_id'] ?? 0) ?? throw ValidationException::withMessages(['school_id' => __('Choose the school.')]))
            : null;
        $student = $plan->audience === Audience::Student
            ? (User::where('email', $data['email'] ?? '')->first() ?? throw ValidationException::withMessages(['email' => __('No account has that email address.')]))
            : null;

        $subscription = $this->academy->subscribe($plan->audience, $school, $student, $plan, AcademySubscription::SOURCE_MANUAL, $request->user(), $data['note'] ?? null);

        return back()->with('status', __('Subscription started for :who until :date.', [
            'who' => $school?->name ?? $student->name, 'date' => $subscription->ends_on->translatedFormat('M j, Y'),
        ]));
    }

    public function cancelSubscription(AcademySubscription $subscription): RedirectResponse
    {
        $subscription->update(['cancelled_at' => now()]);

        return back()->with('status', __('Subscription cancelled.'));
    }

    public function activate(Request $request, AcademySubscriptionRequest $subscriptionRequest): RedirectResponse
    {
        $data = $request->validate(['decision_note' => ['nullable', 'string', 'max:300']]);
        $this->academy->activate($subscriptionRequest, $request->user(), $data['decision_note'] ?? null);

        return back()->with('status', __('Subscription activated. The person who asked has been told.'));
    }

    public function decline(Request $request, AcademySubscriptionRequest $subscriptionRequest): RedirectResponse
    {
        $data = $request->validate(['decision_note' => ['required', 'string', 'max:300']], ['decision_note.required' => __('Say why, so they understand.')]);
        $this->academy->decline($subscriptionRequest, $request->user(), $data['decision_note']);

        return back()->with('status', __('Request declined.'));
    }

    public function codes(): View
    {
        return view('platform.academy.codes', [
            'batches' => AcademyAccessCode::query()->select('batch', 'academy_plan_id', DB::raw('count(*) as total'), DB::raw('count(used_at) as used'), DB::raw('max(created_at) as created'))
                ->groupBy('batch', 'academy_plan_id')->orderByDesc('created')->get(),
            'plans' => AcademyPlan::where('audience', Audience::Student)->orderBy('months')->get()->keyBy('id'),
        ]);
    }

    public function generate(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'academy_plan_id' => ['required', 'integer', 'exists:academy_plans,id'],
            'count' => ['required', 'integer', 'min:1', 'max:'.Academy::MAX_CODES],
            'batch' => ['required', 'string', 'max:60'],
            'expires_on' => ['nullable', 'date_format:Y-m-d', 'after:today'],
        ]);
        $codes = $this->academy->generateCodes(AcademyPlan::findOrFail($data['academy_plan_id']), $data['count'], trim($data['batch']), $data['expires_on'] ?? null, $request->user());

        return redirect()->route('platform.academy.codes.print', ['batch' => trim($data['batch'])])
            ->with('status', trans_choice('{1} :count code made.|[2,*] :count codes made.', $codes->count()));
    }

    public function printCodes(Request $request): View
    {
        $batch = (string) $request->query('batch', '');
        $codes = AcademyAccessCode::where('batch', $batch)->with('plan', 'usedBy')->orderBy('id')->get();
        abort_if($codes->isEmpty(), 404);

        return view('platform.academy.print-codes', ['batch' => $batch, 'codes' => $codes]);
    }

    /** @return array<string, mixed> */
    private function planData(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'audience' => ['required', Rule::enum(Audience::class)],
            'months' => ['required', 'integer', 'min:1', 'max:36'],
            'price_birr' => ['required', 'integer', 'min:0', 'max:10000000'],
            'description' => ['nullable', 'string', 'max:200'],
        ]);
    }
}
