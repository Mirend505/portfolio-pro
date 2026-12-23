<?php

namespace App\Services;

use App\Models\Category;
use App\Models\DesignWork;
use App\Models\LocalizedSlug;
use App\Models\Post;
use App\Models\Project;
use App\Models\ProjectTechnology;
use App\Models\SkillCategory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ContentManagementService
{
    private const LOCALES = ['fr', 'en'];

    private const TRANSLATABLE_FIELDS = [
        'title',
        'summary',
        'description',
        'context',
        'objectives',
        'problems',
        'solutions',
        'content',
        'caption',
        'alt_text',
    ];

    public function save(
        Model $content,
        array $attributes,
        array $translations,
        array $seoMetadata = [],
        ?array $tagIds = null,
        ?array $technologies = null,
        ?array $mediaIds = null,
    ): Model {
        return DB::transaction(function () use ($content, $attributes, $translations, $seoMetadata, $tagIds, $technologies, $mediaIds): Model {
            $this->validateCategoryType($content, $attributes['category_id'] ?? null);
            $this->validatePublishedTranslations($attributes['status'] ?? null, $translations);

            $defaultSlug = $translations['fr']['slug'] ?? null;

            if (! is_string($defaultSlug) || trim($defaultSlug) === '') {
                $defaultSlug = Str::limit(Str::slug((string) ($translations['fr']['title'] ?? '')), 100, '');
            }

            if ($defaultSlug === '') {
                $defaultSlug = 'draft-'.Str::lower(Str::random(12));
            }

            $localizedSlugs = [];

            foreach (self::LOCALES as $locale) {
                $localized = $translations[$locale] ?? [];
                $localizedSlug = $localized['slug'] ?? null;

                if ((! is_string($localizedSlug) || trim($localizedSlug) === '') && filled($localized['title'] ?? null)) {
                    $localizedSlug = Str::limit(Str::slug($localized['title']), 100, '');
                }

                if (is_string($localizedSlug) && trim($localizedSlug) !== '') {
                    $localizedSlug = Str::limit(Str::slug($localizedSlug), 100, '');
                    $this->assertSlugAvailable($content, $locale, $localizedSlug);
                    $localizedSlugs[$locale] = $localizedSlug;
                }
            }

            $content->fill([...$attributes, 'slug' => $defaultSlug]);

            if ($content instanceof Post && $content->status === 'published' && $content->published_at === null) {
                $content->published_at = now();
            }

            $content->save();

            foreach (self::LOCALES as $locale) {
                $localized = $translations[$locale] ?? [];
                $localizedSlug = $localizedSlugs[$locale] ?? null;

                if (is_string($localizedSlug) && trim($localizedSlug) !== '') {
                    $content->localizedSlugs()->updateOrCreate(
                        ['locale' => $locale],
                        ['slug' => $localizedSlug],
                    );

                    if ($locale === 'fr' && $content->isFillable('slug')) {
                        $content->forceFill(['slug' => $localizedSlug])->save();
                    }
                } else {
                    $content->localizedSlugs()->where('locale', $locale)->delete();
                }

                foreach (self::TRANSLATABLE_FIELDS as $field) {
                    if (! array_key_exists($field, $localized)) {
                        continue;
                    }

                    $value = $localized[$field];

                    if (! is_string($value) || trim($value) === '') {
                        $content->translations()
                            ->where('locale', $locale)
                            ->where('field', $field)
                            ->delete();

                        continue;
                    }

                    $content->translations()->updateOrCreate(
                        ['locale' => $locale, 'field' => $field],
                        ['value' => trim($value)],
                    );
                }

                if (isset($seoMetadata[$locale]) && method_exists($content, 'seoMetadata')) {
                    $content->seoMetadata()->updateOrCreate(
                        ['locale' => $locale],
                        $seoMetadata[$locale],
                    );
                }
            }

            if ($tagIds !== null && method_exists($content, 'tags')) {
                $content->tags()->sync($tagIds);
            }

            if ($technologies !== null && $content instanceof Project) {
                $content->technologies()->delete();

                foreach (array_values(array_unique(array_filter(array_map('trim', $technologies)))) as $position => $technology) {
                    ProjectTechnology::query()->create([
                        'project_id' => $content->getKey(),
                        'name' => $technology,
                        'sort_order' => $position,
                    ]);
                }
            }

            if ($mediaIds !== null && method_exists($content, 'media')) {
                $attachments = [];

                foreach (array_values(array_unique($mediaIds)) as $position => $mediaId) {
                    $attachments[$mediaId] = [
                        'role' => $position === 0 ? 'cover' : 'gallery',
                        'sort_order' => $position,
                    ];
                }

                $content->media()->sync($attachments);
            }

            return $content->refresh();
        });
    }

    public function delete(Model $content): void
    {
        if ($content instanceof Category && (
            $content->projects()->exists()
            || $content->posts()->exists()
            || $content->designWorks()->exists()
        )) {
            throw ValidationException::withMessages([
                'content' => 'This category is still assigned to content.',
            ]);
        }

        if ($content instanceof SkillCategory && $content->skills()->exists()) {
            throw ValidationException::withMessages([
                'content' => 'This skill category is still assigned to skills.',
            ]);
        }

        $content->delete();
    }

    private function assertSlugAvailable(Model $content, string $locale, string $slug): void
    {
        $duplicate = LocalizedSlug::query()
            ->where('locale', $locale)
            ->where('slug', $slug)
            ->where(function ($query) use ($content): void {
                $query->where('sluggable_type', '!=', $content->getMorphClass())
                    ->orWhere('sluggable_id', '!=', $content->getKey());
            })
            ->exists();

        if ($duplicate) {
            throw ValidationException::withMessages([
                "translations.{$locale}.slug" => "The {$locale} slug is already in use.",
            ]);
        }
    }

    private function validatePublishedTranslations(?string $status, array $translations): void
    {
        if ($status !== 'published') {
            return;
        }

        foreach (self::LOCALES as $locale) {
            if (blank($translations[$locale]['title'] ?? null) || blank($translations[$locale]['slug'] ?? null)) {
                throw ValidationException::withMessages([
                    "translations.{$locale}.title" => 'Both language versions need a title and localized slug before publication.',
                ]);
            }
        }
    }

    private function validateCategoryType(Model $content, mixed $categoryId): void
    {
        if (! $categoryId || ! in_array($content::class, [Project::class, Post::class, DesignWork::class], true)) {
            return;
        }

        $expectedType = match ($content::class) {
            Project::class => 'project',
            Post::class => 'post',
            DesignWork::class => 'design',
        };

        $category = Category::query()->find($categoryId);

        if ($category && $category->type !== $expectedType) {
            throw ValidationException::withMessages([
                'category_id' => 'The selected category does not match this content type.',
            ]);
        }
    }
}
