@extends('layouts.public')

@section('content')
    <section class="page-hero">
        <div class="container" data-reveal>
            <p class="eyebrow"><span></span>{{ app()->getLocale() === 'en' ? 'Journal' : 'Actualités' }}</p>
            <h1>{{ app()->getLocale() === 'en' ? 'Notes on craft,' : 'Notes sur le métier,' }} <span>{{ app()->getLocale() === 'en' ? 'projects and technology.' : 'les projets et la technique.' }}</span></h1>
        </div>
    </section>
    <section class="section">
        <div class="container">
            <form class="content-filters" method="GET" action="{{ route('public.news.index', ['locale' => app()->getLocale()]) }}" data-auto-filter>
                <label class="sr-only" for="article-search">{{ app()->getLocale() === 'en' ? 'Search articles' : 'Rechercher des articles' }}</label>
                <input id="article-search" type="search" name="q" value="{{ request('q') }}" placeholder="{{ app()->getLocale() === 'en' ? 'Search the journal' : 'Rechercher dans les actualités' }}">
                <label class="sr-only" for="article-category">{{ app()->getLocale() === 'en' ? 'Category' : 'Catégorie' }}</label>
                <select id="article-category" name="category">
                    <option value="">{{ app()->getLocale() === 'en' ? 'All categories' : 'Toutes les catégories' }}</option>
                    @foreach($categories as $category)
                        <option value="{{ $category->id }}" @selected((string) request('category') === (string) $category->id)>{{ $category->translated(app()->getLocale(), 'title') ?? $category->slug }}</option>
                    @endforeach
                </select>
                <label class="sr-only" for="article-tag">{{ app()->getLocale() === 'en' ? 'Tag' : 'Tag' }}</label>
                <select id="article-tag" name="tag">
                    <option value="">{{ app()->getLocale() === 'en' ? 'All tags' : 'Tous les tags' }}</option>
                    @foreach($tags as $tag)
                        <option value="{{ $tag->slug }}" @selected(request('tag') === $tag->slug)>{{ $tag->translated(app()->getLocale(), 'title') ?? $tag->slug }}</option>
                    @endforeach
                </select>
                <button class="button button-outline" type="submit">{{ app()->getLocale() === 'en' ? 'Filter' : 'Filtrer' }}</button>
            </form>

            @if($articles->count() > 0)
                <div class="article-list">
                    @foreach($articles as $article)
                        @php
                            $articleTitle = $article->translated(app()->getLocale(), 'title');
                            $articleCover = $article->media->first(fn ($media) => $media->pivot->role === 'cover') ?? $article->media->first();
                        @endphp
                        <a class="article-card" href="{{ route('public.news.show', ['locale' => app()->getLocale(), 'article' => $article->localizedSlug(app()->getLocale())]) }}" data-reveal>
                            @if($articleCover)
                                <img src="{{ \Illuminate\Support\Facades\Storage::disk($articleCover->disk)->url($articleCover->previewPath()) }}" alt="{{ $articleCover->translated(app()->getLocale(), 'alt_text') ?? $articleTitle }}" @if($articleCover->width && $articleCover->height) width="{{ $articleCover->width }}" height="{{ $articleCover->height }}" @endif loading="lazy" decoding="async">
                            @endif
                            <div class="article-card-copy">
                                <div class="article-card-meta">
                                    <time datetime="{{ $article->published_at?->toDateString() }}">{{ $article->published_at?->translatedFormat('j F Y') }}</time>
                                    @if($article->category)<span>{{ $article->category->translated(app()->getLocale(), 'title') }}</span>@endif
                                </div>
                                <h2>{{ $articleTitle }}</h2>
                                @if($article->translated(app()->getLocale(), 'summary'))
                                    <p>{{ $article->translated(app()->getLocale(), 'summary') }}</p>
                                @endif
                                <span class="text-link">{{ app()->getLocale() === 'en' ? 'Read article' : 'Lire l’article' }} <span aria-hidden="true">↗</span></span>
                            </div>
                        </a>
                    @endforeach
                </div>
                {{ $articles->links() }}
            @else
                <div class="empty-state" data-reveal>
                    <p class="eyebrow"><span></span>{{ app()->getLocale() === 'en' ? 'Journal' : 'Actualités' }}</p>
                    <h2>{{ app()->getLocale() === 'en' ? 'No article matches these filters.' : 'Aucun article ne correspond à ces filtres.' }}</h2>
                </div>
            @endif
        </div>
    </section>
@endsection
