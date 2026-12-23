<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Project;
use App\Models\Tag;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProjectController extends Controller
{
    public function index(Request $request): View
    {
        $locale = app()->getLocale();
        $projects = Project::query()
            ->published()
            ->availableIn($locale)
            ->with(['technologies', 'media.translations', 'translations', 'localizedSlugs', 'category.translations'])
            ->when($request->filled('q'), function (Builder $query) use ($request): void {
                $term = '%'.$request->string('q')->toString().'%';
                $query->whereHas('translations', fn (Builder $translations) => $translations
                    ->where('locale', app()->getLocale())
                    ->whereIn('field', ['title', 'summary', 'description'])
                    ->where('value', 'like', $term));
            })
            ->when($request->filled('category'), fn (Builder $query) => $query->where('category_id', $request->integer('category')))
            ->when($request->filled('tag'), fn (Builder $query) => $query->whereHas('tags', fn (Builder $tags) => $tags->where('slug', $request->string('tag')->toString())))
            ->when($request->filled('technology'), fn (Builder $query) => $query->whereHas('technologies', fn (Builder $technologies) => $technologies->where('name', $request->string('technology')->toString())))
            ->orderByDesc('featured')
            ->orderBy('sort_order')
            ->orderByDesc('id')
            ->paginate(12)
            ->withQueryString();

        $categories = Category::query()
            ->where('type', 'project')
            ->with('translations')
            ->orderBy('sort_order')
            ->get();

        $tags = Tag::query()
            ->with('translations')
            ->whereHas('projects', fn (Builder $query) => $query->published()->availableIn($locale))
            ->orderBy('slug')
            ->get();

        return view('public.projects.index', compact('projects', 'categories', 'tags'));
    }

    public function show(string $locale, string $project): View
    {
        $item = Project::query()
            ->published()
            ->availableIn($locale)
            ->whereHas('localizedSlugs', fn (Builder $query) => $query
                ->where('locale', $locale)
                ->where('slug', $project))
            ->with([
                'technologies',
                'media.translations',
                'translations',
                'localizedSlugs',
                'seoMetadata.ogImage',
                'tags.translations',
                'category.translations',
            ])
            ->firstOrFail();

        $tagIds = $item->tags->modelKeys();
        $similarProjects = collect();

        if ($item->category_id !== null || $tagIds !== []) {
            $similarProjects = Project::query()
                ->published()
                ->availableIn($locale)
                ->where('id', '!=', $item->getKey())
                ->where(function (Builder $query) use ($item, $tagIds): void {
                    if ($item->category_id !== null) {
                        $query->where('category_id', $item->category_id);
                    }

                    if ($tagIds !== []) {
                        $method = $item->category_id !== null ? 'orWhereHas' : 'whereHas';
                        $query->{$method}('tags', fn (Builder $tags) => $tags->whereIn('tags.id', $tagIds));
                    }
                })
                ->with(['translations', 'localizedSlugs', 'media.translations'])
                ->orderByDesc('featured')
                ->orderBy('sort_order')
                ->orderByDesc('id')
                ->limit(3)
                ->get();
        }

        $seoMetadata = $item->seoMetadata->firstWhere('locale', $locale);
        $seoImage = $seoMetadata?->ogImage
            ?? $item->media->first(fn ($media) => $media->pivot->role === 'cover');

        return view('public.projects.show', [
            'project' => $item,
            'similarProjects' => $similarProjects,
            'seoMetadata' => $seoMetadata,
            'seoImage' => $seoImage,
            'seoFallbackTitle' => $item->translated($locale, 'title'),
            'seoFallbackDescription' => $item->translated($locale, 'summary'),
        ]);
    }
}
