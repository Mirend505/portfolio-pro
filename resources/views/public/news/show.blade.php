@extends('layouts.public')

@section('content')
    @php
        $locale = app()->getLocale();
        $title = $article->translated($locale, 'title');
        $coverMedia = $article->media->first(fn ($media) => $media->pivot->role === 'cover') ?? $article->media->first();
    @endphp
    <section class="page-hero">
        <div class="container" data-reveal>
            <p class="eyebrow"><span></span>{{ $article->category?->translated($locale, 'title') ?? ($locale === 'en' ? 'Journal' : 'Actualités') }} · {{ $article->published_at?->translatedFormat('j F Y') }}</p>
            <h1>{{ $title }}</h1>
            @if($article->translated($locale, 'summary'))<p class="project-lead">{{ $article->translated($locale, 'summary') }}</p>@endif
        </div>
    </section>
    @if($coverMedia)
        <section class="project-cover-section">
            <div class="container">
                <img class="article-cover-image" src="{{ \Illuminate\Support\Facades\Storage::disk($coverMedia->disk)->url($coverMedia->path) }}" alt="{{ $coverMedia->translated($locale, 'alt_text') ?? $title }}" @if($coverMedia->width && $coverMedia->height) width="{{ $coverMedia->width }}" height="{{ $coverMedia->height }}" @endif fetchpriority="high" decoding="async">
            </div>
        </section>
    @endif
    <section class="section">
        <div class="container">
            @if($renderedContent)
                <article class="article-body content-copy" data-reveal>{!! $renderedContent !!}</article>
            @else
                <div class="empty-state" data-reveal>
                    <p>{{ $locale === 'en' ? 'This article has no content yet.' : 'Cet article ne contient pas encore de texte.' }}</p>
                </div>
            @endif
            @if($article->tags->isNotEmpty())
                <div class="project-row-tags project-detail-tags" aria-label="{{ $locale === 'en' ? 'Article tags' : 'Tags de l’article' }}">
                    @foreach($article->tags as $tag)
                        <span>{{ $tag->translated($locale, 'title') ?? $tag->slug }}</span>
                    @endforeach
                </div>
            @endif
            <nav class="share-links" aria-label="{{ $locale === 'en' ? 'Share this article' : 'Partager cet article' }}">
                <span>{{ $locale === 'en' ? 'Share' : 'Partager' }}</span>
                <a href="https://www.linkedin.com/sharing/share-offsite/?url={{ urlencode(url()->current()) }}" target="_blank" rel="noopener noreferrer">LinkedIn</a>
                <a href="https://twitter.com/intent/tweet?url={{ urlencode(url()->current()) }}&amp;text={{ urlencode($title) }}" target="_blank" rel="noopener noreferrer">X</a>
            </nav>
        </div>
    </section>
    @if($relatedArticles->isNotEmpty())
        <section class="section similar-content-section">
            <div class="container">
                <div class="section-heading">
                    <div>
                        <p class="eyebrow"><span></span>{{ $locale === 'en' ? 'Continue reading' : 'Pour aller plus loin' }}</p>
                        <h2>{{ $locale === 'en' ? 'Related articles' : 'Articles associés' }}</h2>
                    </div>
                </div>
                <div class="related-content-grid">
                    @foreach($relatedArticles as $relatedArticle)
                        @php($relatedCover = $relatedArticle->media->first(fn ($media) => $media->pivot->role === 'cover') ?? $relatedArticle->media->first())
                        <a class="related-content-card" href="{{ route('public.news.show', ['locale' => $locale, 'article' => $relatedArticle->localizedSlug($locale)]) }}" data-reveal>
                            @if($relatedCover)
                                <img src="{{ \Illuminate\Support\Facades\Storage::disk($relatedCover->disk)->url($relatedCover->previewPath()) }}" alt="{{ $relatedCover->translated($locale, 'alt_text') ?? $relatedArticle->translated($locale, 'title') }}" @if($relatedCover->width && $relatedCover->height) width="{{ $relatedCover->width }}" height="{{ $relatedCover->height }}" @endif loading="lazy" decoding="async">
                            @endif
                            <span>{{ $relatedArticle->published_at?->translatedFormat('j F Y') }}</span>
                            <h3>{{ $relatedArticle->translated($locale, 'title') }}</h3>
                        </a>
                    @endforeach
                </div>
            </div>
        </section>
    @endif
@endsection
