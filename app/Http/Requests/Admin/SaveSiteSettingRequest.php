<?php

namespace App\Http\Requests\Admin;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveSiteSettingRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->isAdministrator() ?? false;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'group' => ['required', 'string', 'max:100'],
            'key' => [
                'required',
                'string',
                'max:100',
                'regex:/^[a-z][a-z0-9_.-]*$/',
                Rule::unique('site_settings', 'key')
                    ->where('group', $this->input('group'))
                    ->ignore($this->route('siteSetting')),
            ],
            'value' => ['required', 'array'],
            'value.fr' => [
                'nullable',
                'string',
                'max:5000',
                Rule::when(
                    $this->input('group') === 'seo' && $this->input('key') === 'google_site_verification',
                    ['regex:/^[A-Za-z0-9_-]+$/'],
                ),
            ],
            'value.en' => ['nullable', 'string', 'max:5000'],
        ];
    }
}
