<?php

namespace App\Http\Requests\Admin;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class SaveProfileRequest extends FormRequest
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
            'full_name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:100'],
            'phone' => ['nullable', 'string', 'max:100'],
            'location' => ['nullable', 'string', 'max:100'],
            'availability_status' => ['required', 'string', 'max:50'],
            'photo_media_id' => ['nullable', 'integer', 'exists:media,id'],
            'cv_media_id' => ['nullable', 'integer', 'exists:media,id'],
            'translations' => ['required', 'array:fr,en'],
            'translations.fr' => ['nullable', 'array'],
            'translations.en' => ['nullable', 'array'],
            'translations.*.headline' => ['nullable', 'string', 'max:255'],
            'translations.*.title' => ['nullable', 'string', 'max:255'],
            'translations.*.description' => ['nullable', 'string', 'max:10000'],
            'translations.*.alt_text' => ['nullable', 'string', 'max:255'],
        ];
    }
}
