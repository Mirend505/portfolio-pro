@extends('layouts.public')

@section('content')
    <section class="page-hero">
        <div class="container" data-reveal>
            <p class="eyebrow"><span></span>{{ app()->getLocale() === 'en' ? 'Graphic gallery' : 'Galerie graphique' }}</p>
            <h1>{{ app()->getLocale() === 'en' ? 'Visual systems,' : 'Systèmes visuels,' }} <span>{{ app()->getLocale() === 'en' ? 'made clear.' : 'rendus lisibles.' }}</span></h1>
        </div>
    </section>
    <section class="section">
        <div class="container">
            <form class="content-filters" method="GET" action="{{ route('public.graphics', ['locale' => app()->getLocale()]) }}" data-auto-filter>
                <label class="sr-only" for="graphics-search">{{ app()->getLocale() === 'en' ? 'Search graphic work' : 'Rechercher une création' }}</label>
                <input id="graphics-search" type="search" name="q" value="{{ request('q') }}" placeholder="{{ app()->getLocale() === 'en' ? 'Search the gallery' : 'Rechercher dans la galerie' }}">
                <label class="sr-only" for="graphics-category">{{ app()->getLocale() === 'en' ? 'Category' : 'Catégorie' }}</label>
                <select id="graphics-category" name="category">
                    <option value="">{{ app()->getLocale() === 'en' ? 'All categories' : 'Toutes les catégories' }}</option>
                    @foreach($categories as $category)
                        <option value="{{ $category->id }}" @selected((string) request('category') === (string) $category->id)>{{ $category->translated(app()->getLocale(), 'title') ?? $category->slug }}</option>
                    @endforeach
                </select>
                <label class="sr-only" for="graphics-tag">{{ app()->getLocale() === 'en' ? 'Tag' : 'Tag' }}</label>
                <select id="graphics-tag" name="tag">
                    <option value="">{{ app()->getLocale() === 'en' ? 'All tags' : 'Tous les tags' }}</option>
                    @foreach($tags as $tag)
                        <option value="{{ $tag->slug }}" @selected(request('tag') === $tag->slug)>{{ $tag->translated(app()->getLocale(), 'title') ?? $tag->slug }}</option>
                    @endforeach
                </select>
                <button class="button button-outline" type="submit">{{ app()->getLocale() === 'en' ? 'Filter' : 'Filtrer' }}</button>
            </form>

            @if($graphics->count() > 0)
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
                                    <span class="graphic-image-index" aria-hidden="true">{{ str_pad((string) ($graphics->firstItem() + $index), 2, '0', STR_PAD_LEFT) }} <b>↗</b></span>
                                </button>
                            @endif
                            <div class="graphic-card-copy">
                                @if($graphic->category)
                                    <p>{{ $graphic->category->translated(app()->getLocale(), 'title') }}</p>
                                @endif
                                <h2>{{ $graphicTitle }}</h2>
                                @if($graphic->translated(app()->getLocale(), 'description'))
                                    <p>{{ $graphic->translated(app()->getLocale(), 'description') }}</p>
                                @endif
                                @if($graphic->year)<span class="graphic-year">{{ $graphic->year }}</span>@endif
                            </div>
                        </article>
                    @endforeach
                </div>
                {{ $graphics->links() }}
            @else
                <div class="empty-state" data-reveal>
                    <p class="eyebrow"><span></span>{{ app()->getLocale() === 'en' ? 'Graphic gallery' : 'Galerie graphique' }}</p>
                    <h2>{{ app()->getLocale() === 'en' ? 'No creation matches these filters.' : 'Aucune création ne correspond à ces filtres.' }}</h2>
                </div>
            @endif
        </div>
    </section>
@endsection
