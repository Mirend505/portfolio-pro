<!doctype html>
<html lang="{{ app()->getLocale() }}">
<head>
    @php
        $seoMetadata = $seoMetadata ?? null;
        $seoTitle = $seoMetadata?->title ?: ($seoPageTitle ?? ($seoFallbackTitle ?? ($title ?? null)));
        $seoDescription = $seoMetadata?->description ?: ($seoPageDescription ?? ($seoFallbackDescription ?? null));
        $seoImage = $seoImage ?? $seoMetadata?->ogImage;
    @endphp
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#071426">
    <title>{{ $seoTitle ?? (app()->getLocale() === 'en' ? 'Full-Stack Developer & Graphic Designer' : 'Développeur Full-Stack & Designer Graphique') }} | {{ $seoSiteName ?? 'Personal Portfolio' }}</title>
    @if(filled($seoDescription))
        <meta name="description" content="{{ $seoDescription }}">
    @endif
    @if($seoMetadata?->robots)
        <meta name="robots" content="{{ $seoMetadata->robots }}">
    @endif
    <link rel="canonical" href="{{ $seoCanonicalUrl ?? ($seoMetadata?->canonical_url ?: url()->current()) }}">
    @foreach($seoHreflangAlternates ?? [] as $alternateLocale => $alternateUrl)
        <link rel="alternate" hreflang="{{ $alternateLocale }}" href="{{ $alternateUrl }}">
    @endforeach
    @if(filled($googleSiteVerification ?? null))
        <meta name="google-site-verification" content="{{ $googleSiteVerification }}">
    @endif
    <meta property="og:type" content="{{ $openGraphType ?? 'website' }}">
    <meta property="og:title" content="{{ $seoMetadata?->og_title ?: ($seoTitle ?? ($seoSiteName ?? 'Personal Portfolio')) }}">
    @if(filled($seoMetadata?->og_description ?: $seoDescription))
        <meta property="og:description" content="{{ $seoMetadata?->og_description ?: $seoDescription }}">
    @endif
    <meta property="og:url" content="{{ $seoCanonicalUrl ?? url()->current() }}">
    @if($seoImage)
        <meta property="og:image" content="{{ \Illuminate\Support\Facades\Storage::disk($seoImage->disk)->url($seoImage->path) }}">
        <meta name="twitter:card" content="summary_large_image">
    @else
        <meta name="twitter:card" content="summary">
    @endif
    @yield('meta')
    <script type="application/ld+json">{!! $structuredDataJson ?? '{}' !!}</script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
    <a class="skip-link" href="#main-content">Aller au contenu</a>
    <div class="scroll-progress" data-scroll-progress aria-hidden="true"></div>

    <header class="site-header" data-header>
        <div class="container header-inner">
            <a class="brand" href="{{ route('public.home', ['locale' => app()->getLocale()]) }}" aria-label="{{ $seoSiteName ?? 'Personal Portfolio' }}">
                <span class="brand-mark" aria-hidden="true">PP</span>
                <span class="brand-name">{{ \Illuminate\Support\Str::upper($seoSiteName ?? 'Personal Portfolio') }}</span>
            </a>

            <button class="menu-toggle" type="button" aria-expanded="false" aria-controls="primary-navigation" data-menu-toggle>
                <span></span><span></span>
                <span class="sr-only">{{ app()->getLocale() === 'en' ? 'Open menu' : 'Ouvrir le menu' }}</span>
            </button>

            <nav class="primary-navigation" id="primary-navigation" aria-label="{{ app()->getLocale() === 'en' ? 'Primary navigation' : 'Navigation principale' }}" data-menu>
                <a href="{{ route('public.about', ['locale' => app()->getLocale()]) }}">{{ app()->getLocale() === 'en' ? 'About' : 'À propos' }}</a>
                <a href="{{ route('public.projects.index', ['locale' => app()->getLocale()]) }}">{{ app()->getLocale() === 'en' ? 'Projects' : 'Projets' }}</a>
                <a href="{{ route('public.services', ['locale' => app()->getLocale()]) }}">{{ app()->getLocale() === 'en' ? 'Services' : 'Services' }}</a>
                <a href="{{ route('public.graphics', ['locale' => app()->getLocale()]) }}">{{ app()->getLocale() === 'en' ? 'Graphics' : 'Galerie' }}</a>
                <a href="{{ route('public.news.index', ['locale' => app()->getLocale()]) }}">{{ app()->getLocale() === 'en' ? 'Journal' : 'Actualités' }}</a>
            </nav>

            <div class="header-actions">
                <nav class="language-switch" aria-label="{{ app()->getLocale() === 'en' ? 'Language' : 'Langue' }}">
                    @if(isset($seoLanguageUrls['fr']))
                        <a href="{{ $seoLanguageUrls['fr'] }}" @if(app()->getLocale() === 'fr') aria-current="page" @endif>FR</a>
                    @else
                        <span aria-disabled="true">FR</span>
                    @endif
                    <span aria-hidden="true"></span>
                    @if(isset($seoLanguageUrls['en']))
                        <a href="{{ $seoLanguageUrls['en'] }}" @if(app()->getLocale() === 'en') aria-current="page" @endif>EN</a>
                    @else
                        <span aria-disabled="true">EN</span>
                    @endif
                </nav>
                <a class="button button-small button-outline" href="{{ route('public.contact', ['locale' => app()->getLocale()]) }}">
                    {{ app()->getLocale() === 'en' ? 'Let’s talk' : 'Me contacter' }}
                </a>
            </div>
        </div>
    </header>

    @if(($seoBreadcrumbs ?? []) !== [])
        <nav class="site-breadcrumbs" aria-label="{{ app()->getLocale() === 'en' ? 'Breadcrumb' : 'Fil d’Ariane' }}">
            <ol class="container">
                @foreach($seoBreadcrumbs as $breadcrumb)
                    <li>
                        @if($breadcrumb['current'])
                            <span aria-current="page">{{ $breadcrumb['label'] }}</span>
                        @else
                            <a href="{{ $breadcrumb['url'] }}">{{ $breadcrumb['label'] }}</a>
                        @endif
                    </li>
                @endforeach
            </ol>
        </nav>
    @endif

    <main id="main-content">
        @yield('content')
    </main>

    <dialog class="lightbox-dialog" data-lightbox-dialog aria-label="{{ app()->getLocale() === 'en' ? 'Image viewer' : 'Visionneuse d’image' }}">
        <button class="lightbox-close" type="button" data-lightbox-close aria-label="{{ app()->getLocale() === 'en' ? 'Close image' : 'Fermer l’image' }}">×</button>
        <figure>
            <img data-lightbox-image alt="">
            <figcaption data-lightbox-caption></figcaption>
        </figure>
    </dialog>

    <footer class="site-footer">
        <div class="container footer-grid">
            <div>
                <p class="footer-kicker">{{ app()->getLocale() === 'en' ? 'A digital project in mind?' : 'Un projet digital en tête ?' }}</p>
                <a class="footer-email" href="{{ route('public.contact', ['locale' => app()->getLocale()]) }}">
                    {{ app()->getLocale() === 'en' ? 'Start a conversation' : 'Établissons le dialogue' }}
                    <span aria-hidden="true">↗</span>
                </a>
            </div>
            <nav class="footer-links" aria-label="{{ app()->getLocale() === 'en' ? 'Footer navigation' : 'Navigation de pied de page' }}">
                <a href="{{ route('public.projects.index', ['locale' => app()->getLocale()]) }}">{{ app()->getLocale() === 'en' ? 'Projects' : 'Projets' }}</a>
                <a href="{{ route('public.services', ['locale' => app()->getLocale()]) }}">{{ app()->getLocale() === 'en' ? 'Services' : 'Services' }}</a>
                <a href="{{ route('public.graphics', ['locale' => app()->getLocale()]) }}">{{ app()->getLocale() === 'en' ? 'Graphics' : 'Créations' }}</a>
                <a href="{{ route('public.legal', ['locale' => app()->getLocale()]) }}">{{ app()->getLocale() === 'en' ? 'Legal notice' : 'Mentions légales' }}</a>
            </nav>
        </div>
        <div class="container footer-bottom">
            <p>© {{ now()->year }} {{ $seoSiteName ?? 'Personal Portfolio' }}.</p>
            <p>{{ app()->getLocale() === 'en' ? 'Built with Laravel & a focus on craft.' : 'Conçu avec Laravel & une exigence artisanale.' }}</p>
        </div>
    </footer>
</body>
</html>
