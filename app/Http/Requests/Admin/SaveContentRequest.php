<?php

namespace App\Http\Requests\Admin;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class SaveContentRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        if (is_string($this->input('technologies'))) {
            $this->merge([
                'technologies' => collect(preg_split('/\R/', $this->string('technologies')->toString()))
                    ->map(fn (string $technology): string => Str::limit(trim($technology), 100, ''))
                    ->filter()
                    ->values()
                    ->all(),
            ]);
        }
    }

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
        $contentType = $this->route('type');
        $publishing = $this->input('status') === 'published';

        return [
            'status' => ['nullable', Rule::in(['draft', 'in_progress', 'published', 'scheduled', 'archived'])],
            'featured' => ['nullable', 'boolean'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
            'category_id' => ['nullable', 'integer', 'exists:categories,id'],
            'skill_category_id' => ['nullable', 'integer', 'exists:skill_categories,id'],
            'type' => [$contentType === 'categories' ? 'required' : 'sometimes', 'nullable', Rule::in(['project', 'post', 'design', 'service'])],
            'project_url' => ['nullable', 'url', 'max:100'],
            'repository_url' => ['nullable', 'url', 'max:100'],
            'started_at' => ['nullable', 'date'],
            'completed_at' => ['nullable', 'date', 'after_or_equal:started_at'],
            'published_at' => ['nullable', 'date'],
            'icon' => ['nullable', 'string', 'max:100'],
            'level' => ['nullable', 'integer', 'between:0,100'],
            'format' => ['nullable', 'string', 'max:100'],
            'client_name' => ['nullable', 'string', 'max:100'],
            'year' => ['nullable', 'integer', 'between:1900,2100'],
            'translations' => ['nullable', 'array:fr,en'],
            'translations.fr' => ['nullable', 'array'],
            'translations.en' => ['nullable', 'array'],
            'translations.fr.title' => [$publishing ? 'required' : 'nullable', 'string', 'max:255'],
            'translations.en.title' => [$publishing ? 'required' : 'nullable', 'string', 'max:255'],
            'translations.fr.slug' => [$publishing ? 'required' : 'nullable', 'string', 'max:100', 'regex:/^[\pL\pN]+(?:-[\pL\pN]+)*$/u'],
            'translations.en.slug' => [$publishing ? 'required' : 'nullable', 'string', 'max:100', 'regex:/^[\pL\pN]+(?:-[\pL\pN]+)*$/u'],
            'translations.*.summary' => ['nullable', 'string', 'max:1000'],
            'translations.*.description' => ['nullable', 'string', 'max:10000'],
            'translations.*.context' => ['nullable', 'string', 'max:10000'],
            'translations.*.objectives' => ['nullable', 'string', 'max:10000'],
            'translations.*.problems' => ['nullable', 'string', 'max:10000'],
            'translations.*.solutions' => ['nullable', 'string', 'max:10000'],
            'translations.*.content' => ['nullable', 'string', 'max:50000'],
            'seo' => ['nullable', 'array:fr,en'],
            'seo.fr' => ['nullable', 'array'],
            'seo.en' => ['nullable', 'array'],
            'seo.*.title' => ['nullable', 'string', 'max:255'],
            'seo.*.description' => ['nullable', 'string', 'max:1000'],
            'seo.*.canonical_url' => ['nullable', 'url', 'max:255'],
            'seo.*.robots' => ['nullable', 'string', 'max:100'],
            'seo.*.og_title' => ['nullable', 'string', 'max:255'],
            'seo.*.og_description' => ['nullable', 'string', 'max:1000'],
            'seo.*.og_image_media_id' => ['nullable', 'integer', 'exists:media,id'],
            'tag_ids' => ['nullable', 'array'],
            'tag_ids.*' => ['integer', 'distinct', 'exists:tags,id'],
            'media_ids' => ['nullable', 'array'],
            'media_ids.*' => ['integer', 'distinct', 'exists:media,id'],
            'cover_media_id' => ['nullable', 'integer', 'exists:media,id'],
            'technologies' => ['nullable', 'array'],
            'technologies.*' => ['string', 'max:100'],
        ];
    }

    /**
     * @return array<int, \Closure(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $coverMediaId = $this->input('cover_media_id');
                $mediaIds = $this->input('media_ids', []);

                if (is_array($mediaIds) && $mediaIds !== [] && $coverMediaId === null) {
                    $validator->errors()->add('cover_media_id', 'Choose one of the associated media items as the cover image.');

                    return;
                }

                if (
                    $coverMediaId !== null
                    && is_array($mediaIds)
                    && ! in_array((string) $coverMediaId, array_map('strval', $mediaIds), true)
                ) {
                    $validator->errors()->add('cover_media_id', 'The cover image must also be selected as an associated media item.');
                }
            },
        ];
    }
}
