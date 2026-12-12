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

        $school->fill(collect($data)->except('settings')->all());
        $school->settings_json = array_merge($school->settings_json ?? [], [
            'campuses_enabled' => $request->boolean('settings.campuses_enabled'),
            'allow_late_submissions' => $request->boolean('settings.allow_late_submissions'),
            'messaging_enabled' => $request->boolean('settings.messaging_enabled'),
            'default_locale' => $data['settings']['default_locale'] ?? $school->setting('default_locale'),
        ]);
        $school->save();

        return redirect()->route('school.settings.edit')->with('status', __('School settings saved.'));
    }
}
