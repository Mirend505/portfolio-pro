<?php

namespace App\Http\Requests\Admin;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class UploadMediaRequest extends FormRequest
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
            'files' => ['required_without:file', 'array', 'min:1', 'max:3'],
            'files.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:2048', 'dimensions:max_width=6000,max_height=6000'],
            'file' => ['required_without:files', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048', 'dimensions:max_width=6000,max_height=6000'],
            'alt_text_fr' => ['nullable', 'string', 'max:255'],
            'alt_text_en' => ['nullable', 'string', 'max:255'],
            'alt_texts' => ['nullable', 'array'],
            'alt_texts.*' => ['array:fr,en'],
            'alt_texts.*.fr' => ['nullable', 'string', 'max:255'],
            'alt_texts.*.en' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * @return array<int, \Closure(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $multipleFiles = $this->file('files', []);
                $fileCount = is_array($multipleFiles) ? count($multipleFiles) : ($multipleFiles ? 1 : 0);
                $fileCount += $this->hasFile('file') ? 1 : 0;

                if ($fileCount > 3) {
                    $validator->errors()->add('files', 'You may upload up to three images per request.');
                }
            },
        ];
    }
}
