<?php

namespace App\Http\Controllers\School;

use App\Domains\Tenancy\CurrentSchool;
use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateSchoolSettingsRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class SettingsController extends Controller
{
    public function edit(CurrentSchool $currentSchool): View
    {
        return view('school.settings', [
            'school' => $currentSchool->require(),
            'timezones' => timezone_identifiers_list(),
        ]);
    }

    public function update(UpdateSchoolSettingsRequest $request, CurrentSchool $currentSchool): RedirectResponse
    {
        $school = $currentSchool->require();
        $data = $request->validated();

        // Whoever turns the requirement on must not lock themselves out.
        if ($request->boolean('settings.require_two_factor_staff') && ! $request->user()->hasEnabledTwoFactorAuthentication()) {
            return back()->withInput()->withErrors(['settings.require_two_factor_staff' => __('Turn on two-step sign-in for your own account first (My account).')]);
        }

        $school->fill(collect($data)->except('settings')->all());
        $school->settings_json = array_merge($school->settings_json ?? [], [
            'campuses_enabled' => $request->boolean('settings.campuses_enabled'),
            'allow_late_submissions' => $request->boolean('settings.allow_late_submissions'),
            'messaging_enabled' => $request->boolean('settings.messaging_enabled'),
            'require_two_factor_staff' => $request->boolean('settings.require_two_factor_staff'),
            'report_card_rank' => $request->boolean('settings.report_card_rank'),
            'weekly_summary' => $request->boolean('settings.weekly_summary'),
            'weekly_summary_day' => (int) ($data['settings']['weekly_summary_day'] ?? $school->setting('weekly_summary_day')),
            'pass_mark' => (int) ($data['settings']['pass_mark'] ?? $school->setting('pass_mark')),
            'default_locale' => $data['settings']['default_locale'] ?? $school->setting('default_locale'),
        ]);
        $school->save();

        return redirect()->route('school.settings.edit')->with('status', __('School settings saved.'));
    }
}
