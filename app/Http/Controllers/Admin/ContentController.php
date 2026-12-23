<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SaveContentRequest;
use App\Models\Category;
use App\Models\DesignWork;
use App\Models\Media;
use App\Models\Post;
use App\Models\Project;
use App\Models\Service;
use App\Models\Skill;
use App\Models\SkillCategory;
use App\Models\Tag;
use App\Services\ContentManagementService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ContentController extends Controller
{
    private const RESOURCES = [
        'projects' => [
            'model' => Project::class,
            'fields' => ['category_id', 'status', 'featured', 'project_url', 'repository_url', 'started_at', 'completed_at', 'sort_order'],
            'category_type' => 'project',
            'has_tags' => true,
            'has_technologies' => true,
            'has_media' => true,
        ],
        'posts' => [
            'model' => Post::class,
            'fields' => ['category_id', 'author_id', 'status', 'published_at', 'featured'],
            'category_type' => 'post',
            'has_tags' => true,
            'has_media' => true,
        ],
        'services' => [
            'model' => Service::class,
            'fields' => ['status', 'featured', 'icon', 'sort_order'],
            'has_media' => true,
        ],
        'design-works' => [
            'model' => DesignWork::class,
            'fields' => ['category_id', 'status', 'featured', 'format', 'client_name', 'year', 'sort_order'],
            'category_type' => 'design',
            'has_tags' => true,
            'has_media' => true,
        ],
        'categories' => [
            'model' => Category::class,
            'fields' => ['type', 'sort_order'],
        ],
        'skills' => [
            'model' => Skill::class,
            'fields' => ['skill_category_id', 'featured', 'icon', 'level', 'sort_order'],
        ],
        'skill-categories' => [
            'model' => SkillCategory::class,
            'fields' => ['sort_order'],
        ],
        'tags' => [
            'model' => Tag::class,
            'fields' => ['slug'],
        ],
    ];

    public function index(Request $request, string $type): View
    {
        $definition = $this->definition($type);
        $model = $definition['model'];

        $query = $model::query()->with(['translations', 'localizedSlugs']);

        if (in_array('status', $definition['fields'], true) && $request->filled('status')) {
            $query->where('status', $request->string('status')->toString());
        }

        if ($request->filled('q')) {
            $term = '%'.$request->string('q')->toString().'%';
            $query->where(function (Builder $builder) use ($term): void {
                $builder->where('slug', 'like', $term)
                    ->orWhereHas('translations', fn (Builder $translations) => $translations
                        ->where('field', 'title')
                        ->where('value', 'like', $term));
            });
        }

        if ($type === 'categories' && $request->filled('category_type')) {
            $query->where('type', $request->string('category_type')->toString());
        }

        $sort = $request->string('sort', 'updated_at')->toString();
        $direction = $request->string('direction', 'desc')->toString();

        if (! in_array($sort, ['id', 'slug', 'status', 'featured', 'sort_order', 'created_at', 'updated_at'], true)) {
            $sort = 'updated_at';
        }

        if (! in_array($direction, ['asc', 'desc'], true)) {
            $direction = 'desc';
        }

        $contents = $query->orderBy($sort, $direction)->paginate(20)->withQueryString();

        return view('admin.content.index', [
            'contents' => $contents,
            'type' => $type,
            'definition' => $definition,
        ]);
    }

    public function create(string $type): View
    {
        return $this->form($type, new ($this->definition($type)['model']));
    }

    public function store(SaveContentRequest $request, string $type, ContentManagementService $contentManagement): RedirectResponse
    {
        $definition = $this->definition($type);
        $attributes = $this->attributes($request, $definition);

        if (in_array('author_id', $definition['fields'], true)) {
            $attributes['author_id'] = $request->user()->getKey();
        }

        $contentManagement->save(
            new ($definition['model']),
            $attributes,
            $request->validated('translations') ?? [],
            $this->seo($request),
            ($definition['has_tags'] ?? false) ? $request->validated('tag_ids', []) : null,
            ($definition['has_technologies'] ?? false) ? $request->validated('technologies', []) : null,
            ($definition['has_media'] ?? false) ? $this->mediaIds($request) : null,
        );

        return redirect()
            ->route('admin.content.index', ['type' => $type])
            ->with('success', 'Content created.');
    }

    public function edit(string $type, int $content): View
    {
        $definition = $this->definition($type);
        $record = $definition['model']::query()
            ->with(['translations', 'localizedSlugs', 'seoMetadata'])
            ->findOrFail($content);

        if ($definition['has_tags'] ?? false) {
            $record->load('tags');
        }

        if ($definition['has_technologies'] ?? false) {
            $record->load('technologies');
        }

        return $this->form($type, $record);
    }

    public function update(
        SaveContentRequest $request,
        string $type,
        int $content,
        ContentManagementService $contentManagement,
    ): RedirectResponse {
        $definition = $this->definition($type);
        $record = $definition['model']::query()->findOrFail($content);

        $contentManagement->save(
            $record,
            $this->attributes($request, $definition),
            $request->validated('translations') ?? [],
            $this->seo($request),
            ($definition['has_tags'] ?? false) ? $request->validated('tag_ids', []) : null,
            ($definition['has_technologies'] ?? false) ? $request->validated('technologies', []) : null,
            ($definition['has_media'] ?? false) ? $this->mediaIds($request) : null,
        );

        return redirect()
            ->route('admin.content.index', ['type' => $type])
            ->with('success', 'Content updated.');
    }

    public function destroy(string $type, int $content, ContentManagementService $contentManagement): RedirectResponse
    {
        $model = $this->definition($type)['model'];
        $record = $model::query()->findOrFail($content);
        $contentManagement->delete($record);

        return back()->with('success', 'Content deleted.');
    }

    private function form(string $type, Model $content): View
    {
        $definition = $this->definition($type);
        $categoryType = $definition['category_type'] ?? null;

        if ($content->exists) {
            $content->loadMissing(['translations', 'localizedSlugs', 'seoMetadata']);

            if ($definition['has_tags'] ?? false) {
                $content->loadMissing('tags');
            }

            if ($definition['has_technologies'] ?? false) {
                $content->loadMissing('technologies');
            }

            if ($definition['has_media'] ?? false) {
                $content->loadMissing('media');
            }
        }

        $translations = $content->exists
            ? $content->translations->keyBy(fn ($translation) => $translation->locale.'.'.$translation->field)->all()
            : [];
        $localizedSlugs = $content->exists
            ? $content->localizedSlugs->keyBy('locale')->all()
            : [];
        $seo = $content->exists
            ? $content->seoMetadata->keyBy('locale')->all()
            : [];

        return view('admin.content.form', [
            'type' => $type,
            'definition' => $definition,
            'content' => $content,
            'translations' => $translations,
            'localizedSlugs' => $localizedSlugs,
            'seo' => $seo,
            'categories' => $categoryType
                ? Category::query()->where('type', $categoryType)->with('translations')->orderBy('sort_order')->get()
                : collect(),
            'skillCategories' => $type === 'skills'
                ? SkillCategory::query()->with('translations')->orderBy('sort_order')->get()
                : collect(),
            'tags' => ($definition['has_tags'] ?? false) ? Tag::query()->with('translations')->orderBy('slug')->get() : collect(),
            'mediaItems' => ($definition['has_media'] ?? false)
                ? Media::query()->latest()->limit(100)->get()
                    ->merge($content->exists ? $content->media : collect())
                    ->unique('id')
                    ->values()
                : collect(),
        ]);
    }

    private function attributes(SaveContentRequest $request, array $definition): array
    {
        $input = $request->validated();
        $attributes = [];

        foreach ($definition['fields'] as $field) {
            if (array_key_exists($field, $input)) {
                $attributes[$field] = $input[$field];
            }
        }

        if (in_array('status', $definition['fields'], true) && ! isset($attributes['status'])) {
            $attributes['status'] = 'draft';
        }

        if (in_array('featured', $definition['fields'], true)) {
            $attributes['featured'] = (bool) ($input['featured'] ?? false);
        }

        return $attributes;
    }

    private function seo(SaveContentRequest $request): array
    {
        $metadata = $request->validated('seo', []);

        foreach ($metadata as $locale => $fields) {
            $metadata[$locale] = array_intersect_key($fields, array_flip([
                'title',
                'description',
                'canonical_url',
                'robots',
                'og_title',
                'og_description',
                'og_image_media_id',
            ]));
        }

        return $metadata;
    }

    /**
     * @return array<int, int>
     */
    private function mediaIds(SaveContentRequest $request): array
    {
        $mediaIds = array_map('intval', $request->validated('media_ids', []));
        $coverMediaId = $request->validated('cover_media_id');

        if ($coverMediaId === null) {
            return $mediaIds;
        }

        return [
            (int) $coverMediaId,
            ...array_values(array_filter(
                $mediaIds,
                fn (int $mediaId): bool => $mediaId !== (int) $coverMediaId,
            )),
        ];
    }

    private function definition(string $type): array
    {
        abort_unless(array_key_exists($type, self::RESOURCES), 404);

        return self::RESOURCES[$type];
    }
}
