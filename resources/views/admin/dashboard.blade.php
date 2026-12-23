@extends('layouts.admin')

@section('content')
    <div class="admin-shell">
        <header class="admin-heading">
            <div>
                <p class="eyebrow"><span></span>VUE D’ENSEMBLE</p>
                <h1>Tableau de bord</h1>
            </div>
        </header>
        <p class="admin-help">Indicateurs calculés à partir des contenus et messages enregistrés.</p>

        <section class="admin-stat-grid" aria-label="Indicateurs du portfolio">
            @foreach([
                'projects' => ['Projets', $stats['projects']],
                'published_projects' => ['Projets publiés', $stats['published_projects']],
                'drafts' => ['Contenus brouillons', $stats['drafts']],
                'design_works' => ['Créations graphiques', $stats['design_works']],
                'posts' => ['Articles', $stats['posts']],
                'messages' => ['Messages reçus', $stats['messages']],
            ] as $key => [$label, $value])
                <article class="admin-stat-card">
                    <span>{{ $label }}</span>
                    <strong>{{ number_format($value, 0, ',', ' ') }}</strong>
                </article>
            @endforeach
        </section>

        <section class="admin-activity-section" aria-labelledby="admin-activity-title">
            <div class="admin-section-heading">
                <div>
                    <p class="eyebrow"><span></span>CONTENU RÉCENT</p>
                    <h2 id="admin-activity-title">Dernières activités</h2>
                </div>
            </div>
            <div class="admin-activity-list">
                @forelse($activities as $activity)
                    <a class="admin-activity-item" href="{{ $activity['url'] }}">
                        <span class="admin-activity-type">{{ $activity['type'] }}</span>
                        <strong>{{ $activity['title'] }}</strong>
                        <time datetime="{{ $activity['date']?->toIso8601String() }}">{{ $activity['date']?->format('d.m.Y H:i') }}</time>
                        <span class="admin-activity-arrow" aria-hidden="true">↗</span>
                    </a>
                @empty
                    <p class="admin-empty-state">Aucun contenu ni message enregistré pour le moment.</p>
                @endforelse
            </div>
        </section>
    </div>
@endsection
