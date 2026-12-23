@extends('layouts.admin')

@section('content')
    @php
        $isEditing = $content->exists;
        $action = $isEditing
            ? route('admin.content.update', ['type' => $type, 'content' => $content->getKey()])
            : route('admin.content.store', ['type' => $type]);
        $formFields = [
            'projects' => ['status', 'featured', 'sort_order', 'category_id', 'project_url', 'repository_url', 'started_at', 'completed_at', 'technologies', 'tag_ids', 'media_ids'],
            'posts' => ['status', 'featured', 'category_id', 'published_at', 'tag_ids', 'media_ids'],
            'services' => ['status', 'featured', 'sort_order', 'icon', 'media_ids'],
            'design-works' => ['status', 'featured', 'sort_order', 'category_id', 'format', 'client_name', 'year', 'tag_ids', 'media_ids'],
            'categories' => ['type', 'sort_order'],
            'skills' => ['featured', 'sort_order', 'skill_category_id', 'icon', 'level'],
            'skill-categories' => ['sort_order'],
            'tags' => [],
        ][$type];
        $seoFields = ['title', 'description', 'canonical_url', 'robots', 'og_title', 'og_description'];
    @endphp

    <div class="admin-shell">
        <header class="admin-heading">
            <div>
                <p class="eyebrow"><span></span>ADMINISTRATION · {{ str($type)->replace('-', ' ')->upper() }}</p>
                <h1>{{ $isEditing ? 'Modifier le contenu' : 'Créer un contenu' }}</h1>
            </div>
            <a class="text-link" href="{{ route('admin.content.index', ['type' => $type]) }}">Retour à la liste <span aria-hidden="true">←</span></a>
        </header>

        @if($errors->any())
            <div class="admin-errors" role="alert">
                <p>Le formulaire contient des erreurs :</p>
                <ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
            </div>
        @endif

        <form class="admin-content-form" method="POST" action="{{ $action }}">
            @csrf
            @if($isEditing) @method('PUT') @endif

            <section class="admin-form-section">
                <h2>Contenu bilingue</h2>
                <p class="admin-help">Une entrée publiée doit posséder un titre et un slug uniques dans les deux langues.</p>
                <div class="admin-locale-grid">
                    @foreach(['fr' => 'Français', 'en' => 'English'] as $locale => $localeName)
                        @php
                            $titleTranslation = $translations[$locale.'.title'] ?? null;
                            $summaryTranslation = $translations[$locale.'.summary'] ?? null;
                            $descriptionTranslation = $translations[$locale.'.description'] ?? null;
                            $contentTranslation = $translations[$locale.'.content'] ?? null;
                        @endphp
                        <fieldset class="admin-locale">
                            <legend>{{ $localeName }}</legend>
                            <label>
                                Titre
                                <input name="translations[{{ $locale }}][title]" value="{{ old("translations.$locale.title", $titleTranslation?->value) }}" maxlength="255">
                            </label>
                            @error("translations.$locale.title")<span class="form-error">{{ $message }}</span>@enderror
                            <label>
                                Slug localisé
                                <input name="translations[{{ $locale }}][slug]" value="{{ old("translations.$locale.slug", $localizedSlugs[$locale]->slug ?? '') }}" maxlength="100">
                            </label>
                            @error("translations.$locale.slug")<span class="form-error">{{ $message }}</span>@enderror
                            @if(in_array($type, ['projects', 'posts', 'design-works'], true))
                                <label>
                                    Résumé
                                    <textarea name="translations[{{ $locale }}][summary]" rows="3">{{ old("translations.$locale.summary", $summaryTranslation?->value) }}</textarea>
                                </label>
                            @endif
                            @if(in_array($type, ['projects', 'services', 'design-works'], true))
                                <label>
                                    {{ $type === 'projects' ? 'Présentation détaillée' : 'Description' }}
                                    <textarea name="translations[{{ $locale }}][description]" rows="5">{{ old("translations.$locale.description", $descriptionTranslation?->value) }}</textarea>
                                </label>
                            @endif
                            @if($type === 'projects')
                                @foreach([
                                    'context' => 'Contexte',
                                    'objectives' => 'Objectifs',
                                    'problems' => 'Problématiques',
                                    'solutions' => 'Solutions',
                                ] as $field => $label)
                                    <label>
                                        {{ $label }}
                                        <textarea name="translations[{{ $locale }}][{{ $field }}]" rows="4">{{ old("translations.$locale.$field", $translations[$locale.'.'.$field]->value ?? '') }}</textarea>
                                    </label>
                                @endforeach
                            @endif
                            @if($type === 'posts')
                                <div class="admin-markdown-editor">
                                    <label for="article-content-{{ $locale }}">Article (Markdown)</label>
                                    <p class="admin-help">Utilisez la barre d’outils ou la syntaxe Markdown. Le HTML brut sera neutralisé à l’affichage.</p>
                                    <div class="admin-markdown-toolbar" role="toolbar" aria-label="Mise en forme de l’article" data-markdown-toolbar>
                                        <button type="button" data-markdown-action="wrap" data-markdown-before="**" data-markdown-after="**" aria-label="Gras"><strong>G</strong></button>
                                        <button type="button" data-markdown-action="wrap" data-markdown-before="_" data-markdown-after="_" aria-label="Italique"><em>I</em></button>
                                        <button type="button" data-markdown-action="line" data-markdown-prefix="## " aria-label="Titre de section">H2</button>
                                        <button type="button" data-markdown-action="line" data-markdown-prefix="- " aria-label="Liste à puces">Liste</button>
                                        <button type="button" data-markdown-action="link" aria-label="Insérer un lien">Lien</button>
                                    </div>
                                    <textarea id="article-content-{{ $locale }}" name="translations[{{ $locale }}][content]" rows="14" data-markdown-input>{{ old("translations.$locale.content", $contentTranslation?->value) }}</textarea>
                                </div>
                            @endif
                        </fieldset>
                    @endforeach
                </div>
            </section>

            @if(in_array('status', $formFields, true))
                <section class="admin-form-section">
                    <h2>Publication</h2>
                    <div class="admin-fields-grid">
                        <label>Statut
                            <select name="status">
                                @foreach(['draft', 'in_progress', 'published', 'scheduled', 'archived'] as $status)
                                    <option value="{{ $status }}" @selected(old('status', $content->status ?? 'draft') === $status)>{{ $status }}</option>
                                @endforeach
                            </select>
                        </label>
                        <label class="admin-checkbox">
                            <input type="checkbox" name="featured" value="1" @checked(old('featured', $content->featured ?? false))>
                            Mis en avant
                        </label>
                        @if(in_array('published_at', $formFields, true))
                            <label>Publié le
                                <input type="datetime-local" name="published_at" value="{{ old('published_at', $content->published_at?->format('Y-m-d\TH:i')) }}">
                            </label>
                        @endif
                    </div>
                </section>
            @endif

            @if(in_array('category_id', $formFields, true))
                <section class="admin-form-section">
                    <h2>Catégorie</h2>
                    <label>Catégorie
                        <select name="category_id">
                            <option value="">Sans catégorie</option>
                            @foreach($categories as $category)
                                <option value="{{ $category->id }}" @selected((string) old('category_id', $content->category_id) === (string) $category->id)>{{ $category->translated('fr', 'title') ?? $category->slug }}</option>
                            @endforeach
                        </select>
                    </label>
                    @error('category_id')<span class="form-error">{{ $message }}</span>@enderror
                </section>
            @endif

            @if($type === 'categories')
                <section class="admin-form-section">
                    <h2>Type de catégorie</h2>
                    <label>Type
                        <select name="type" required>
                            @foreach(['project' => 'Projet', 'post' => 'Article', 'design' => 'Design', 'service' => 'Service'] as $value => $label)
                                <option value="{{ $value }}" @selected(old('type', $content->type) === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </label>
                </section>
            @endif

            @if(in_array('skill_category_id', $formFields, true))
                <section class="admin-form-section">
                    <h2>Catégorie de compétence</h2>
                    <label>Catégorie
                        <select name="skill_category_id">
                            <option value="">Sans catégorie</option>
                            @foreach($skillCategories as $skillCategory)
                                <option value="{{ $skillCategory->id }}" @selected((string) old('skill_category_id', $content->skill_category_id) === (string) $skillCategory->id)>{{ $skillCategory->translated('fr', 'title') ?? $skillCategory->slug }}</option>
                            @endforeach
                        </select>
                    </label>
                </section>
            @endif

            @if(in_array('tag_ids', $formFields, true))
                <section class="admin-form-section">
                    <h2>Tags</h2>
                    <div class="admin-tag-list">
                        @foreach($tags as $tag)
                            <label class="admin-checkbox">
                                <input type="checkbox" name="tag_ids[]" value="{{ $tag->id }}" @checked(in_array($tag->id, old('tag_ids', $content->exists ? $content->tags->modelKeys() : [])))>
                                {{ $tag->translated('fr', 'title') ?? $tag->slug }}
                            </label>
                        @endforeach
                    </div>
                </section>
            @endif

            @if(in_array('media_ids', $formFields, true))
                <section class="admin-form-section">
                    <h2>Médias associés</h2>
                    @if($mediaItems->isNotEmpty())
                        <div class="admin-media-select">
                            @foreach($mediaItems as $mediaItem)
                                @php
                                    $selectedMediaIds = old('media_ids', $content->exists ? $content->media->modelKeys() : []);
                                    $selectedMediaIds = is_array($selectedMediaIds) ? $selectedMediaIds : [];
                                    $coverMediaId = old('cover_media_id', $content->exists
                                        ? $content->media->first(fn ($attached) => $attached->pivot->role === 'cover')?->id
                                        : null);
                                @endphp
                                <article class="admin-media-choice">
                                    <img src="{{ \Illuminate\Support\Facades\Storage::disk($mediaItem->disk)->url($mediaItem->path) }}" alt="">
                                    <p>{{ $mediaItem->original_name }}</p>
                                    <label>
                                        <input type="checkbox" name="media_ids[]" value="{{ $mediaItem->id }}" @checked(in_array($mediaItem->id, $selectedMediaIds))>
                                        Associer au contenu
                                    </label>
                                    <label>
                                        <input type="radio" name="cover_media_id" value="{{ $mediaItem->id }}" @checked((string) $coverMediaId === (string) $mediaItem->id)>
                                        Image de couverture
                                    </label>
                                </article>
                            @endforeach
                        </div>
                        @error('cover_media_id')<span class="form-error">{{ $message }}</span>@enderror
                    @else
                        <p class="admin-help">Aucun média. Importez d’abord les fichiers dans la médiathèque.</p>
                    @endif
                    <a class="text-link" href="{{ route('admin.media.index') }}">Ouvrir la médiathèque <span aria-hidden="true">↗</span></a>
                </section>
            @endif

            @foreach([
                'sort_order' => 'Ordre d’affichage',
                'project_url' => 'URL du projet',
                'repository_url' => 'URL du dépôt',
                'started_at' => 'Date de début',
                'completed_at' => 'Date de fin',
                'icon' => 'Icône',
                'level' => 'Niveau (0–100)',
                'format' => 'Format',
                'client_name' => 'Nom du client',
                'year' => 'Année',
            ] as $field => $label)
                @if(in_array($field, $formFields, true))
                    <label class="admin-single-field">{{ $label }}
                        <input name="{{ $field }}" value="{{ old($field, in_array($field, ['started_at', 'completed_at'], true) ? $content->{$field}?->format('Y-m-d') : $content->{$field}) }}" @if(in_array($field, ['level', 'sort_order', 'year'], true)) type="number" @elseif(in_array($field, ['started_at', 'completed_at'], true)) type="date" @endif>
                    </label>
                @endif
            @endforeach

            @if(in_array('technologies', $formFields, true))
                <label class="admin-single-field">Technologies (une par ligne)
                    <textarea name="technologies" rows="5">{{ old('technologies', $content->exists ? $content->technologies->pluck('name')->implode("\n") : '') }}</textarea>
                </label>
            @endif

            @if(in_array('status', $formFields, true) && in_array($type, ['projects', 'posts', 'services', 'design-works'], true))
                <section class="admin-form-section">
                    <h2>SEO par langue</h2>
                    <div class="admin-locale-grid">
                        @foreach(['fr' => 'Français', 'en' => 'English'] as $locale => $localeName)
                            <fieldset class="admin-locale">
                                <legend>{{ $localeName }}</legend>
                                @foreach($seoFields as $field)
                                    <label>{{ str($field)->replace('_', ' ')->title() }}
                                        @if($field === 'description' || $field === 'og_description')
                                            <textarea name="seo[{{ $locale }}][{{ $field }}]" rows="3">{{ old("seo.$locale.$field", $seo[$locale]->{$field} ?? '') }}</textarea>
                                        @else
                                            <input name="seo[{{ $locale }}][{{ $field }}]" value="{{ old("seo.$locale.$field", $seo[$locale]->{$field} ?? '') }}">
                                        @endif
                                    </label>
                                @endforeach
                                <label>Image Open Graph
                                    <select name="seo[{{ $locale }}][og_image_media_id]">
                                        <option value="">Aucune</option>
                                        @foreach($mediaItems as $mediaItem)
                                            <option value="{{ $mediaItem->id }}" @selected((string) old("seo.$locale.og_image_media_id", $seo[$locale]->og_image_media_id ?? '') === (string) $mediaItem->id)>{{ $mediaItem->original_name }}</option>
                                        @endforeach
                                    </select>
                                </label>
                            </fieldset>
                        @endforeach
                    </div>
                </section>
            @endif

            <div class="admin-form-actions">
                <button class="button button-primary" type="submit">{{ $isEditing ? 'Enregistrer les modifications' : 'Créer le contenu' }}</button>
                <a class="text-link" href="{{ route('admin.content.index', ['type' => $type]) }}">Annuler</a>
            </div>
        </form>
    </div>
@endsection
