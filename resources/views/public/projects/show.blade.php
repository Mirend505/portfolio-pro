@extends('layouts.public')

@section('content')
    @php
        $locale = app()->getLocale();
        $title = $project->translated($locale, 'title');
        $summary = $project->translated($locale, 'summary');
        $description = $project->translated($locale, 'description');
        $coverMedia = $project->media->first(fn ($media) => $media->pivot->role === 'cover') ?? $project->media->first();
        $galleryMedia = $project->media->reject(fn ($media) => $media->is($coverMedia))->values();
        $detailSections = [
            ['context', $locale === 'en' ? 'Context' : 'Contexte'],
            ['objectives', $locale === 'en' ? 'Objectives' : 'Objectifs'],
            ['problems', $locale === 'en' ? 'Challenges' : 'Problématiques'],
            ['solutions', $locale === 'en' ? 'Solutions' : 'Solutions'],
        ];
    @endphp
    <section class="page-hero">
        <div class="container" data-reveal>
            <p class="eyebrow"><span></span>{{ $project->category?->translated($locale, 'title') ?? ($locale === 'en' ? 'Project' : 'Projet') }}</p>
            <h1>{{ $title }}</h1>
            @if($summary)<p class="project-lead">{{ $summary }}</p>@endif
            <div class="project-facts">
                @if($project->started_at)
                    <span>{{ $locale === 'en' ? 'Started' : 'Début' }} · {{ $project->started_at->format('Y') }}</span>
                @endif
                @if($project->completed_at)
                    <span>{{ $locale === 'en' ? 'Completed' : 'Fin' }} · {{ $project->completed_at->format('Y') }}</span>
                @endif
                @if($project->category)
                    <span>{{ $project->category->translated($locale, 'title') }}</span>
                @endif
            </div>
        </div>
    </section>
    @if($coverMedia)
        <section class="project-cover-section">
            <div class="container">
                <button
                    class="project-cover-button"
                    type="button"
                    data-lightbox
                    data-lightbox-src="{{ \Illuminate\Support\Facades\Storage::disk($coverMedia->disk)->url($coverMedia->path) }}"
                    data-lightbox-alt="{{ $coverMedia->translated($locale, 'alt_text') ?? $title }}"
                    data-lightbox-caption="{{ $title }}"
                    aria-label="{{ $locale === 'en' ? 'Expand project cover image' : 'Agrandir l’image principale du projet' }}"
                >
                    <img src="{{ \Illuminate\Support\Facades\Storage::disk($coverMedia->disk)->url($coverMedia->path) }}" alt="{{ $coverMedia->translated($locale, 'alt_text') ?? $title }}" @if($coverMedia->width && $coverMedia->height) width="{{ $coverMedia->width }}" height="{{ $coverMedia->height }}" @endif fetchpriority="high" decoding="async">
                    <span aria-hidden="true">↗</span>
                </button>
            </div>
        </section>
    @endif
    <section class="section project-detail-section">
        <div class="container">
            @if($description)
                <div class="project-presentation" data-reveal>
                    <p class="eyebrow"><span></span>{{ $locale === 'en' ? 'Presentation' : 'Présentation' }}</p>
                    <div class="content-copy">{!! nl2br(e($description)) !!}</div>
                </div>
            @endif
            <div class="project-story-grid">
                @foreach($detailSections as [$field, $label])
                    @php($sectionText = $project->translated($locale, $field))
                    @if(filled($sectionText))
                        <article class="project-story-block" data-reveal>
                            <p class="eyebrow"><span></span>{{ $label }}</p>
                            <div class="content-copy">{!! nl2br(e($sectionText)) !!}</div>
                        </article>
                    @endif
                @endforeach
            </div>
            @if($project->technologies->isNotEmpty())
                <section class="project-detail-block" aria-labelledby="project-tech-title" data-reveal>
                    <p class="eyebrow"><span></span>{{ $locale === 'en' ? 'Technology stack' : 'Technologies' }}</p>
                    <h2 id="project-tech-title">{{ $locale === 'en' ? 'Built with' : 'Réalisé avec' }}</h2>
                    <div class="project-row-tags">
                        @foreach($project->technologies as $technology)
                            <span>{{ $technology->name }}</span>
                        @endforeach
                    </div>
                </section>
            @endif
            @if($project->project_url || $project->repository_url)
                <nav class="project-external-links" aria-label="{{ $locale === 'en' ? 'Project links' : 'Liens du projet' }}">
                    @if($project->project_url)
                        <a class="button button-primary" href="{{ $project->project_url }}" target="_blank" rel="noopener noreferrer">{{ $locale === 'en' ? 'Visit website' : 'Voir le site' }} <span aria-hidden="true">↗</span></a>
                    @endif
                    @if($project->repository_url)
                        <a class="button button-outline" href="{{ $project->repository_url }}" target="_blank" rel="noopener noreferrer">GitHub <span aria-hidden="true">↗</span></a>
                    @endif
                </nav>
            @endif
            @if($galleryMedia->isNotEmpty())
                <section class="project-detail-block" aria-labelledby="project-gallery-title">
                    <div class="section-heading">
                        <div>
                            <p class="eyebrow"><span></span>{{ $locale === 'en' ? 'Selected views' : 'Vues sélectionnées' }}</p>
                            <h2 id="project-gallery-title">{{ $locale === 'en' ? 'Project gallery' : 'Galerie du projet' }}</h2>
                        </div>
                    </div>
                    <div class="project-gallery-grid">
                        @foreach($galleryMedia as $media)
                            @php($altText = $media->translated($locale, 'alt_text') ?? $title)
                            <button class="project-gallery-image" type="button" data-lightbox data-lightbox-src="{{ \Illuminate\Support\Facades\Storage::disk($media->disk)->url($media->path) }}" data-lightbox-alt="{{ $altText }}" data-lightbox-caption="{{ $altText }}">
                                <img src="{{ \Illuminate\Support\Facades\Storage::disk($media->disk)->url($media->previewPath()) }}" alt="{{ $altText }}" @if($media->width && $media->height) width="{{ $media->width }}" height="{{ $media->height }}" @endif loading="lazy" decoding="async">
                                <span class="sr-only">{{ $locale === 'en' ? 'Open image' : 'Ouvrir l’image' }}</span>
                            </button>
                        @endforeach
                    </div>
                </section>
            @endif
            @if($project->tags->isNotEmpty())
                <div class="project-row-tags project-detail-tags" aria-label="{{ $locale === 'en' ? 'Project tags' : 'Tags du projet' }}">
                    @foreach($project->tags as $tag)
                        <span>{{ $tag->translated($locale, 'title') ?? $tag->slug }}</span>
                    @endforeach
                </div>
            @endif
            <nav class="share-links" aria-label="{{ $locale === 'en' ? 'Share this project' : 'Partager ce projet' }}">
                <span>{{ $locale === 'en' ? 'Share' : 'Partager' }}</span>
                <a href="https://www.linkedin.com/sharing/share-offsite/?url={{ urlencode(url()->current()) }}" target="_blank" rel="noopener noreferrer">LinkedIn</a>
                <a href="https://twitter.com/intent/tweet?url={{ urlencode(url()->current()) }}&amp;text={{ urlencode($title) }}" target="_blank" rel="noopener noreferrer">X</a>
            </nav>
        </div>
    </section>
    @if($similarProjects->isNotEmpty())
        <section class="section similar-content-section">
            <div class="container">
                <div class="section-heading">
                    <div>
                        <p class="eyebrow"><span></span>{{ $locale === 'en' ? 'Keep exploring' : 'À découvrir aussi' }}</p>
                        <h2>{{ $locale === 'en' ? 'Related projects' : 'Projets similaires' }}</h2>
                    </div>
                </div>
                <div class="related-content-grid">
                    @foreach($similarProjects as $similarProject)
                        @php($similarCover = $similarProject->media->first(fn ($media) => $media->pivot->role === 'cover') ?? $similarProject->media->first())
                        <a class="related-content-card" href="{{ route('public.projects.show', ['locale' => $locale, 'project' => $similarProject->localizedSlug($locale)]) }}" data-reveal>
                            @if($similarCover)
                                <img src="{{ \Illuminate\Support\Facades\Storage::disk($similarCover->disk)->url($similarCover->previewPath()) }}" alt="{{ $similarCover->translated($locale, 'alt_text') ?? $similarProject->translated($locale, 'title') }}" @if($similarCover->width && $similarCover->height) width="{{ $similarCover->width }}" height="{{ $similarCover->height }}" @endif loading="lazy" decoding="async">
                            @endif
                            <span>{{ $locale === 'en' ? 'Project' : 'Projet' }}</span>
                            <h3>{{ $similarProject->translated($locale, 'title') }}</h3>
                        </a>
                    @endforeach
                </div>
            </div>
        </section>
    @endif
@endsection
