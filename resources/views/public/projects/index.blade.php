@extends('layouts.public')

@section('content')
    <section class="page-hero">
        <div class="container" data-reveal>
            <p class="eyebrow"><span></span>{{ app()->getLocale() === 'en' ? 'Projects' : 'Projets' }}</p>
            <h1>{{ app()->getLocale() === 'en' ? 'Selected work,' : 'Travaux sélectionnés,' }} <span>{{ app()->getLocale() === 'en' ? 'real context.' : 'contextes réels.' }}</span></h1>
        </div>
    </section>
    <section class="section">
        <div class="container">
            <form class="content-filters" method="GET" action="{{ route('public.projects.index', ['locale' => app()->getLocale()]) }}" data-auto-filter>
                <label class="sr-only" for="project-search">{{ app()->getLocale() === 'en' ? 'Search projects' : 'Rechercher des projets' }}</label>
                <input id="project-search" type="search" name="q" value="{{ request('q') }}" placeholder="{{ app()->getLocale() === 'en' ? 'Search projects' : 'Rechercher des projets' }}">
                <label class="sr-only" for="project-category">{{ app()->getLocale() === 'en' ? 'Category' : 'Catégorie' }}</label>
                <select id="project-category" name="category">
                    <option value="">{{ app()->getLocale() === 'en' ? 'All categories' : 'Toutes les catégories' }}</option>
                    @foreach($categories as $category)
                        <option value="{{ $category->id }}" @selected((string) request('category') === (string) $category->id)>{{ $category->translated(app()->getLocale(), 'title') ?? $category->slug }}</option>
                    @endforeach
                </select>
                <label class="sr-only" for="project-tag">{{ app()->getLocale() === 'en' ? 'Tag' : 'Tag' }}</label>
                <select id="project-tag" name="tag">
                    <option value="">{{ app()->getLocale() === 'en' ? 'All tags' : 'Tous les tags' }}</option>
                    @foreach($tags as $tag)
                        <option value="{{ $tag->slug }}" @selected(request('tag') === $tag->slug)>{{ $tag->translated(app()->getLocale(), 'title') ?? $tag->slug }}</option>
                    @endforeach
                </select>
                <button class="button button-outline" type="submit">{{ app()->getLocale() === 'en' ? 'Filter' : 'Filtrer' }}</button>
            </form>

            @if($projects->count() > 0)
                <div class="project-list">
                    @foreach($projects as $index => $project)
                        @php
                            $title = $project->translations->first(fn ($translation) => $translation->locale === app()->getLocale() && $translation->field === 'title');
                        @endphp
                        <a class="project-row" href="{{ route('public.projects.show', ['locale' => app()->getLocale(), 'project' => $project->localizedSlug(app()->getLocale())]) }}" data-reveal>
                            <span class="project-index">{{ str_pad((string) ($projects->firstItem() + $index), 2, '0', STR_PAD_LEFT) }}</span>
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
                {{ $projects->links() }}
            @else
                <div class="empty-state" data-reveal>
                    <p class="eyebrow"><span></span>{{ app()->getLocale() === 'en' ? 'Projects' : 'Projets' }}</p>
                    <h2>{{ app()->getLocale() === 'en' ? 'No project matches these filters.' : 'Aucun projet ne correspond à ces filtres.' }}</h2>
                </div>
            @endif
        </div>
    </section>
@endsection
