@extends('layouts.admin')

@section('content')
    <div class="admin-shell">
        <header class="admin-heading">
            <div><p class="eyebrow"><span></span>ADMINISTRATION</p><h1>Messages entrants</h1></div>
            <a class="text-link" href="{{ route('admin.dashboard') }}">Dashboard <span aria-hidden="true">←</span></a>
        </header>
        @if($errors->any())<div class="admin-errors" role="alert">@foreach($errors->all() as $error)<p>{{ $error }}</p>@endforeach</div>@endif
        <form class="admin-filters" method="GET">
            <input type="search" name="q" value="{{ request('q') }}" placeholder="Nom, email ou sujet">
            <select name="status">
                <option value="">Tous les statuts</option>
                @foreach(['new', 'read', 'processed', 'spam'] as $status)
                    <option value="{{ $status }}" @selected(request('status') === $status)>{{ $status }}</option>
                @endforeach
            </select>
            <button class="button button-outline" type="submit">Filtrer</button>
        </form>
        <div class="admin-message-list">
            @forelse($messages as $message)
                <article class="admin-form-section">
                    <div class="admin-heading">
                        <div><h2>{{ $message->subject ?: 'Message sans sujet' }}</h2><p>{{ $message->name }} · <a href="mailto:{{ $message->email }}">{{ $message->email }}</a></p></div>
                        <small>{{ $message->created_at->format('d.m.Y H:i') }} · {{ strtoupper($message->locale) }}</small>
                    </div>
                    <p>{{ $message->message }}</p>
                    <div class="admin-form-actions">
                        <form method="POST" action="{{ route('admin.messages.update', $message) }}">
                            @csrf
                            @method('PATCH')
                            <select name="status" aria-label="Statut du message">
                                @foreach(['new', 'read', 'processed', 'spam'] as $status)
                                    <option value="{{ $status }}" @selected($message->status === $status)>{{ $status }}</option>
                                @endforeach
                            </select>
                            <button class="button button-outline" type="submit">Mettre à jour</button>
                        </form>
                        <form method="POST" action="{{ route('admin.messages.destroy', $message) }}" data-confirm="Supprimer définitivement ce message ?">
                            @csrf
                            @method('DELETE')
                            <button class="admin-danger-button" type="submit">Supprimer</button>
                        </form>
                    </div>
                </article>
            @empty
                <div class="empty-state"><p>Aucun message trouvé.</p></div>
            @endforelse
        </div>
        {{ $messages->links() }}
    </div>
@endsection
