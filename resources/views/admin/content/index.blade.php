@extends('layouts.admin')

@section('content')
    <div class="admin-shell">
        <header class="admin-heading">
            <div>
                <p class="eyebrow"><span></span>ADMINISTRATION</p>
                <h1>{{ str($type)->replace('-', ' ')->title() }}</h1>
            </div>
            <a class="button button-primary" href="{{ route('admin.content.create', ['type' => $type]) }}">Créer une entrée</a>
        </header>

        <nav class="admin-resource-nav" aria-label="Gestion des contenus">
            @foreach(['projects' => 'Projets', 'posts' => 'Articles', 'services' => 'Services', 'design-works' => 'Créations', 'categories' => 'Catégories', 'skills' => 'Compétences', 'skill-categories' => 'Catégories de compétences', 'tags' => 'Tags'] as $resource => $label)
                <a href="{{ route('admin.content.index', ['type' => $resource]) }}" @if($type === $resource) aria-current="page" @endif>{{ $label }}</a>
            @endforeach
        </nav>

        <form class="admin-filters" method="GET">
            <input type="search" name="q" value="{{ request('q') }}" placeholder="Rechercher par titre ou slug">
            @if(in_array('status', $definition['fields'], true))
                <select name="status">
                    <option value="">Tous les statuts</option>
                    @foreach(['draft', 'in_progress', 'published', 'scheduled', 'archived'] as $status)
                        <option value="{{ $status }}" @selected(request('status') === $status)>{{ $status }}</option>
                    @endforeach
                </select>
            @endif
            <button class="button button-outline" type="submit">Filtrer</button>
        </form>

        <div class="admin-table-wrap">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>Titre (FR)</th>
                        <th>Slug</th>
                        @if(in_array('status', $definition['fields'], true))<th>Statut</th>@endif
                        <th>Mis à jour</th>
                        <th><span class="sr-only">Actions</span></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($contents as $content)
                        <tr>
                            <td>{{ $content->translated('fr', 'title') ?? '—' }}</td>
                            <td>{{ $content->localizedSlug('fr') ?? $content->slug }}</td>
                            @if(in_array('status', $definition['fields'], true))<td>{{ $content->status }}</td>@endif
                            <td>{{ $content->updated_at?->format('d.m.Y H:i') }}</td>
                            <td class="admin-table-actions">
                                <a href="{{ route('admin.content.edit', ['type' => $type, 'content' => $content->getKey()]) }}">Modifier</a>
                                <form method="POST" action="{{ route('admin.content.destroy', ['type' => $type, 'content' => $content->getKey()]) }}" data-confirm="Supprimer définitivement cette entrée ?">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit">Supprimer</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5">Aucun contenu trouvé.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{ $contents->links() }}
    </div>
@endsection
