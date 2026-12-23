@extends('layouts.public')

@section('content')
    <section class="hero">
        <div class="hero-grid container">
            <div class="hero-copy">
                <p class="eyebrow" data-hero-reveal><span></span> FULL-STACK DEVELOPER <b>&</b> GRAPHIC DESIGNER</p>
                <h1 data-hero-reveal>
                    {{ app()->getLocale() === 'en' ? 'Digital craft,' : 'Digital craft,' }}<br>
                    <span>{{ app()->getLocale() === 'en' ? 'built to make an impact.' : 'conçue pour marquer.' }}</span>
                </h1>
                <p class="hero-intro" data-hero-reveal>
                    {{ app()->getLocale() === 'en'
                        ? 'Web development, visual identity and digital strategy brought together to create clear, durable and memorable experiences.'
                        : 'Développement web, identité visuelle et stratégie digitale réunis pour créer des expériences claires, durables et mémorables.' }}
                </p>
                <div class="hero-actions" data-hero-reveal>
                    <a class="button button-primary" href="{{ route('public.projects.index', ['locale' => app()->getLocale()]) }}">
                        {{ app()->getLocale() === 'en' ? 'Explore projects' : 'Découvrir les projets' }} <span aria-hidden="true">↗</span>
                    </a>
                    <a class="text-link" href="{{ route('public.contact', ['locale' => app()->getLocale()]) }}">
                        {{ app()->getLocale() === 'en' ? 'Discuss a project' : 'Discuter d’un projet' }}
                        <span aria-hidden="true">→</span>
                    </a>
                </div>
            </div>

            <div class="hero-visual" data-hero-reveal>
                <div class="portrait-frame">
                    <div class="portrait-grid" aria-hidden="true"></div>
                    <div class="portrait-placeholder">
                        <span>FD</span>
                        <small>{{ app()->getLocale() === 'en' ? 'Portrait to add' : 'Portrait à intégrer' }}</small>
                    </div>
                    <div class="portrait-label">
                        <span>FULL-STACK</span>
                        <b>+</b>
                        <span>GRAPHIC<br>DESIGN</span>
                    </div>
                </div>
                <div class="hero-orbit orbit-one" aria-hidden="true"></div>
                <div class="hero-orbit orbit-two" aria-hidden="true"></div>
            </div>
        </div>
    </section>

    <section class="domain-strip" aria-label="{{ app()->getLocale() === 'en' ? 'Expertise areas' : 'Domaines d’expertise' }}">
        <div class="ticker" data-ticker>
            <div class="ticker-track">
                @for($i = 0; $i < 2; $i++)
                    <span>{{ app()->getLocale() === 'en' ? 'WEB DEVELOPMENT' : 'DÉVELOPPEMENT WEB' }}</span>
                    <b>✦</b>
                    <span>{{ app()->getLocale() === 'en' ? 'GRAPHIC DESIGN' : 'DESIGN GRAPHIQUE' }}</span>
                    <b>✦</b>
                    <span>SEO</span>
                    <b>✦</b>
                    <span>{{ app()->getLocale() === 'en' ? 'DIGITAL EXPERIENCES' : 'EXPÉRIENCES DIGITALES' }}</span>
                    <b>✦</b>
                @endfor
            </div>
        </div>
    </section>

    <section class="section projects-preview" id="projects">
        <div class="container">
            <div class="section-heading" data-reveal>
                <div>
                    <p class="eyebrow"><span></span>{{ app()->getLocale() === 'en' ? 'Selected work' : 'Travaux sélectionnés' }}</p>
                    <h2>{{ app()->getLocale() === 'en' ? 'Projects with purpose.' : 'Des projets avec une intention.' }}</h2>
                </div>
                <a class="text-link" href="{{ route('public.projects.index', ['locale' => app()->getLocale()]) }}">
                    {{ app()->getLocale() === 'en' ? 'View all projects' : 'Voir tous les projets' }} <span aria-hidden="true">→</span>
                </a>
            </div>

            @if($projects->isNotEmpty())
                <div class="project-list">
                    @foreach($projects as $index => $project)
                        <a class="project-row" href="{{ route('public.projects.show', ['locale' => app()->getLocale(), 'project' => $project->localizedSlug(app()->getLocale())]) }}" data-reveal>
                            <span class="project-index">{{ str_pad((string) ($index + 1), 2, '0', STR_PAD_LEFT) }}</span>
                            <div class="project-row-name">
                                <h3>{{ $project->translated(app()->getLocale(), 'title') }}</h3>
                                <p>{{ $project->translated(app()->getLocale(), 'summary') }}</p>
                            </div>
                            <div class="project-row-tags">
                                @foreach($project->technologies->take(3) as $technology)
                                    <span>{{ $technology->name }}</span>
                                @endforeach
                            </div>
                            <span class="project-arrow" aria-hidden="true">↗</span>
                        </a>
                    @endforeach
                </div>
            @else
                <div class="empty-state" data-reveal>
                    <p>{{ app()->getLocale() === 'en' ? 'Published projects will appear here.' : 'Les projets publiés apparaîtront ici.' }}</p>
                </div>
            @endif
        </div>
    </section>

    <section class="section about-preview">
        <div class="container about-grid">
            <div class="about-visual" data-reveal>
                @if($profile?->photo)
                    <img class="profile-photo" src="{{ \Illuminate\Support\Facades\Storage::disk($profile->photo->disk)->url($profile->photo->path) }}" alt="{{ $profile->translated(app()->getLocale(), 'alt_text') ?? '' }}" @if($profile->photo->width && $profile->photo->height) width="{{ $profile->photo->width }}" height="{{ $profile->photo->height }}" @endif loading="lazy" decoding="async">
                @else
                    <div class="portrait-placeholder portrait-placeholder-alt"></div>
                @endif
            </div>
            <div class="about-copy" data-reveal>
                @if($profile?->translated(app()->getLocale(), 'description'))
                    <p class="eyebrow"><span></span>{{ $profile->translated(app()->getLocale(), 'headline') }}</p>
                    <h2>{{ $profile->translated(app()->getLocale(), 'title') }}</h2>
                    <p>{{ $profile->translated(app()->getLocale(), 'description') }}</p>
                @else
                    <p class="eyebrow"><span></span>{{ app()->getLocale() === 'en' ? 'Profile' : 'Présentation' }}</p>
                    <h2>{{ app()->getLocale() === 'en' ? 'A profile in two languages.' : 'Une présentation bilingue.' }}</h2>
                    <p>{{ app()->getLocale() === 'en' ? 'Profile information will appear here once it is configured in the database.' : 'Les informations de présentation apparaîtront ici après leur configuration en base de données.' }}</p>
                @endif
                <a class="text-link" href="{{ route('public.about', ['locale' => app()->getLocale()]) }}">
                    {{ app()->getLocale() === 'en' ? 'About my approach' : 'Découvrir mon approche' }} <span aria-hidden="true">→</span>
                </a>
            </div>
        </div>
    </section>

    <section class="section skills-preview">
        <div class="container">
            <div class="section-heading" data-reveal>
                <div>
                    <p class="eyebrow"><span></span>{{ app()->getLocale() === 'en' ? 'Skills & technologies' : 'Compétences & technologies' }}</p>
                    <h2>{{ app()->getLocale() === 'en' ? 'From interface to delivery.' : 'De l’interface au déploiement.' }}</h2>
                </div>
            </div>
            @if($skills->isNotEmpty())
                <div class="skills-board">
                @foreach($skills as $index => $skill)
                    <article class="skill-row" data-reveal>
                        <span>{{ str_pad((string) ($index + 1), 2, '0', STR_PAD_LEFT) }}</span>
                        <h3>{{ $skill->translated(app()->getLocale(), 'title') }}</h3>
                        <p>{{ $skill->category?->translated(app()->getLocale(), 'title') }}</p>
                    </article>
                @endforeach
                </div>
            @else
                <div class="empty-state" data-reveal><p>{{ app()->getLocale() === 'en' ? 'Published skills will appear here.' : 'Les compétences publiées apparaîtront ici.' }}</p></div>
            @endif
        </div>
    </section>

    <section class="section services-preview">
        <div class="container">
            <div class="section-heading" data-reveal>
                <div>
                    <p class="eyebrow"><span></span>{{ app()->getLocale() === 'en' ? 'Services' : 'Services' }}</p>
                    <h2>{{ app()->getLocale() === 'en' ? 'One vision, several expertise areas.' : 'Une vision, plusieurs expertises.' }}</h2>
                </div>
            </div>
            @if($services->isNotEmpty())
                <div class="service-list">
                @foreach($services as $index => $service)
                    <article class="service-card" data-reveal>
                        <span>0{{ $index + 1 }}</span>
                        <h3>{{ $service->translated(app()->getLocale(), 'title') }}</h3>
                        <p>{{ $service->translated(app()->getLocale(), 'description') }}</p>
                        <span class="service-symbol" aria-hidden="true">↗</span>
                    </article>
                @endforeach
                </div>
            @else
                <div class="empty-state" data-reveal><p>{{ app()->getLocale() === 'en' ? 'Published services will appear here.' : 'Les services publiés apparaîtront ici.' }}</p></div>
            @endif
        </div>
    </section>

    @if($graphics->isNotEmpty())
        <section class="section graphics-preview">
            <div class="container">
                <div class="section-heading" data-reveal>
                    <div>
                        <p class="eyebrow"><span></span>{{ app()->getLocale() === 'en' ? 'Graphic gallery' : 'Galerie graphique' }}</p>
                        <h2>{{ app()->getLocale() === 'en' ? 'Visual ideas, precisely composed.' : 'Des idées visuelles, précisément composées.' }}</h2>
                    </div>
                    <a class="text-link" href="{{ route('public.graphics', ['locale' => app()->getLocale()]) }}">{{ app()->getLocale() === 'en' ? 'View gallery' : 'Voir la galerie' }} <span aria-hidden="true">→</span></a>
                </div>
                <div class="graphics-grid">
                    @foreach($graphics as $index => $graphic)
                        <article class="graphic-card graphic-card-{{ ($index % 4) + 1 }}" data-reveal>
                            @php
                                $graphicTitle = $graphic->translated(app()->getLocale(), 'title');
                                $graphicMedia = $graphic->media->first(fn ($media) => $media->pivot->role === 'cover') ?? $graphic->media->first();
                                $graphicAlt = $graphicMedia?->translated(app()->getLocale(), 'alt_text') ?? $graphicTitle;
                            @endphp
                            @if($graphicMedia)
                                <button
                                    class="graphic-image-button"
                                    type="button"
                                    data-lightbox
                                    data-lightbox-src="{{ \Illuminate\Support\Facades\Storage::disk($graphicMedia->disk)->url($graphicMedia->path) }}"
                                    data-lightbox-alt="{{ $graphicAlt }}"
                                    data-lightbox-caption="{{ $graphicTitle }}"
                                    aria-label="{{ app()->getLocale() === 'en' ? 'View image: '.$graphicTitle : 'Voir l’image : '.$graphicTitle }}"
                                >
                                    <img src="{{ \Illuminate\Support\Facades\Storage::disk($graphicMedia->disk)->url($graphicMedia->previewPath()) }}" alt="{{ $graphicAlt }}" @if($graphicMedia->width && $graphicMedia->height) width="{{ $graphicMedia->width }}" height="{{ $graphicMedia->height }}" @endif loading="lazy" decoding="async">
                                    <span class="graphic-image-index" aria-hidden="true">{{ str_pad((string) ($index + 1), 2, '0', STR_PAD_LEFT) }} <b>↗</b></span>
                                </button>
                            @endif
                            <div class="graphic-card-copy">
                                <h2>{{ $graphicTitle }}</h2>
                            </div>
                        </article>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    @if($articles->isNotEmpty())
        <section class="section news-preview">
            <div class="container">
                <div class="section-heading" data-reveal>
                    <div>
                        <p class="eyebrow"><span></span>{{ app()->getLocale() === 'en' ? 'Journal' : 'Actualités' }}</p>
                        <h2>{{ app()->getLocale() === 'en' ? 'Ideas worth sharing.' : 'Des idées à partager.' }}</h2>
                    </div>
                    <a class="text-link" href="{{ route('public.news.index', ['locale' => app()->getLocale()]) }}">{{ app()->getLocale() === 'en' ? 'All articles' : 'Toutes les actualités' }} <span aria-hidden="true">→</span></a>
                </div>
                <div class="project-list">
                    @foreach($articles as $article)
                        <a class="project-row" href="{{ route('public.news.show', ['locale' => app()->getLocale(), 'article' => $article->localizedSlug(app()->getLocale())]) }}" data-reveal>
                            <span class="project-index">{{ $article->published_at->format('Y') }}</span>
                            <div class="project-row-name">
                                <h3>{{ $article->translated(app()->getLocale(), 'title') }}</h3>
                                <p>{{ $article->translated(app()->getLocale(), 'summary') }}</p>
                            </div>
                            <span class="project-arrow" aria-hidden="true">↗</span>
                        </a>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    <section class="section vision">
        <div class="container vision-grid">
            <p class="eyebrow" data-reveal><span></span>{{ app()->getLocale() === 'en' ? 'Vision' : 'Vision' }}</p>
            <blockquote data-reveal>
                {{ app()->getLocale() === 'en'
                    ? 'Create less noise. Express a clearer idea.'
                    : 'Créer moins de bruit. Exprimer une idée plus juste.' }}
            </blockquote>
        </div>
    </section>

    <section class="section contact-preview">
        <div class="container contact-panel" data-reveal>
            <div>
                <p class="eyebrow"><span></span>{{ app()->getLocale() === 'en' ? 'Let’s work together' : 'Travaillons ensemble' }}</p>
                <h2>{{ app()->getLocale() === 'en' ? 'Have a project in mind?' : 'Vous avez un projet en tête ?' }}</h2>
            </div>
            <a class="button button-primary" href="{{ route('public.contact', ['locale' => app()->getLocale()]) }}">
                {{ app()->getLocale() === 'en' ? 'Start a conversation' : 'Écrire maintenant' }} <span aria-hidden="true">↗</span>
            </a>
        </div>
    </section>
@endsection
