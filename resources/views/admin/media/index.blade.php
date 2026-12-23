@extends('layouts.admin')

@section('content')
    <div class="admin-shell">
        <header class="admin-heading">
            <div><p class="eyebrow"><span></span>ADMINISTRATION</p><h1>Médiathèque</h1></div>
            <a class="text-link" href="{{ route('admin.dashboard') }}">Dashboard <span aria-hidden="true">←</span></a>
        </header>
        @if($errors->any())<div class="admin-errors" role="alert">@foreach($errors->all() as $error)<p>{{ $error }}</p>@endforeach</div>@endif

        <form class="admin-form-section admin-content-form" method="POST" action="{{ route('admin.media.store') }}" enctype="multipart/form-data">
            @csrf
            <h2>Importer une image</h2>
            <p class="admin-help">JPG, PNG ou WebP, 2 Mo maximum par image (3 images par envoi), 6000 × 6000 px maximum. Les SVG ne sont pas acceptés.</p>
            <label>Fichiers image
                <input type="file" name="files[]" accept=".jpg,.jpeg,.png,.webp" multiple required data-media-files>
            </label>
            <div class="admin-media-preview-grid" data-media-previews aria-live="polite"></div>
            <button class="button button-primary" type="submit">Importer</button>
        </form>

        <form class="admin-filters" method="GET">
            <input type="search" name="q" value="{{ request('q') }}" placeholder="Rechercher un fichier">
            <button class="button button-outline" type="submit">Rechercher</button>
        </form>

        <div class="admin-media-grid">
            @foreach($media as $item)
                <article class="admin-media-item">
                    <img src="{{ \Illuminate\Support\Facades\Storage::disk($item->disk)->url($item->path) }}" alt="{{ $item->translated('fr', 'alt_text') ?? '' }}">
                    <p>{{ $item->original_name }}</p>
                    <small>{{ $item->width }} × {{ $item->height }} · {{ number_format($item->size / 1024, 0) }} Ko</small>
                    <form method="POST" action="{{ route('admin.media.destroy', $item) }}" data-confirm="Supprimer définitivement ce média ?">
                        @csrf
                        @method('DELETE')
                        <button class="admin-danger-button" type="submit">Supprimer</button>
                    </form>
                </article>
            @endforeach
        </div>
        {{ $media->links() }}
    </div>
@endsection
