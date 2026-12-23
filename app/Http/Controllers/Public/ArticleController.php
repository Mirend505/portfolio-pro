<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Post;
use App\Models\Tag;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class ArticleController extends Controller
{
    public function index(Request $request): View
    {
        $locale = app()->getLocale();
        $articles = Post::query()
            ->published()
            ->availableIn($locale)
            ->whereNotNull('published_at')
            ->where('published_at', '<=', now())
            ->when($request->filled('q'), function (Builder $query) use ($request): void {
                $term = '%'.$request->string('q')->toString().'%';
                $query->whereHas('translations', fn (Builder $translations) => $translations
                    ->where('locale', app()->getLocale())
                    ->whereIn('field', ['title', 'summary', 'content'])
                    ->where('value', 'like', $term));
            })
            ->when($request->filled('category'), fn (Builder $query) => $query->where('category_id', $request->integer('category')))
            ->when($request->filled('tag'), fn (Builder $query) => $query->whereHas('tags', fn (Builder $tags) => $tags->where('slug', $request->string('tag')->toString())))
            ->with(['media.translations', 'translations', 'localizedSlugs', 'tags.translations', 'category.translations'])
            ->latest('published_at')
            ->paginate(9)
            ->withQueryString();

        $categories = Category::query()
            ->where('type', 'post')
            ->with('translations')
            ->orderBy('sort_order')
            ->get();

        $tags = Tag::query()
            ->with('translations')
            ->whereHas('posts', fn (Builder $query) => $query->published()->availableIn($locale))
            ->orderBy('slug')
            ->get();

        return view('public.news.index', compact('articles', 'categories', 'tags'));
    }

    public function show(string $locale, string $article): View
    {
        $item = Post::query()
            ->published()
            ->availableIn($locale)
            ->whereHas('localizedSlugs', fn (Builder $query) => $query
                ->where('locale', $locale)
                ->where('slug', $article))
            ->whereNotNull('published_at')
            ->where('published_at', '<=', now())
            ->with([
                'media.translations',
                'translations',
                'localizedSlugs',
                'seoMetadata.ogImage',
                'tags.translations',
                'category.translations',
            ])
            ->firstOrFail();

        $tagIds = $item->tags->modelKeys();
        $relatedArticles = collect();

        if ($item->category_id !== null || $tagIds !== []) {
            $relatedArticles = Post::query()
                ->published()
                ->availableIn($locale)
                ->where('id', '!=', $item->getKey())
                ->whereNotNull('published_at')
                ->where('published_at', '<=', now())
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
                ->latest('published_at')
                ->limit(3)
                ->get();
        }

        $content = $item->translated($locale, 'content');
        $seoMetadata = $item->seoMetadata->firstWhere('locale', $locale);
        $seoImage = $seoMetadata?->ogImage
            ?? $item->media->first(fn ($media) => $media->pivot->role === 'cover');

        return view('public.news.show', [
            'article' => $item,
            'renderedContent' => filled($content)
                ? Str::markdown($content, ['html_input' => 'strip', 'allow_unsafe_links' => false])
                : null,
            'relatedArticles' => $relatedArticles,
            'seoMetadata' => $seoMetadata,
            'seoImage' => $seoImage,
            'openGraphType' => 'article',
            'seoFallbackTitle' => $item->translated($locale, 'title'),
            'seoFallbackDescription' => $item->translated($locale, 'summary'),
        ]);
    }
}
