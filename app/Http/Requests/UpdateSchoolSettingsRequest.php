<?php

namespace App\Http\Requests;

use App\Domains\Localization\Locales;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateSchoolSettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('school.settings.manage');
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:32'],
            'website' => ['nullable', 'url', 'max:255'],
            'address' => ['nullable', 'string', 'max:255'],
            'city' => ['nullable', 'string', 'max:100'],
            'country' => ['nullable', 'string', 'max:100'],
            'timezone' => ['required', 'timezone:all'],
            'settings' => ['array'],
            'settings.campuses_enabled' => ['boolean'],
            'settings.allow_late_submissions' => ['boolean'],
            'settings.messaging_enabled' => ['boolean'],
            'settings.require_two_factor_staff' => ['boolean'],
            'settings.report_card_rank' => ['boolean'],
            'settings.weekly_summary' => ['boolean'],
            'settings.weekly_summary_day' => ['nullable', 'integer', 'min:1', 'max:7'],
            'settings.pass_mark' => ['nullable', 'integer', 'min:0', 'max:100'],
            'settings.default_locale' => ['nullable', Rule::in(array_keys(Locales::SUPPORTED))],
        ];
    }
}
