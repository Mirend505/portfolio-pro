@extends('layouts.admin')

@section('content')
    <div class="admin-shell">
        <header class="admin-heading">
            <div><p class="eyebrow"><span></span>ADMINISTRATION</p><h1>Paramètres du site</h1></div>
            <a class="text-link" href="{{ route('admin.dashboard') }}">Dashboard <span aria-hidden="true">←</span></a>
        </header>
        @if($errors->any())<div class="admin-errors" role="alert">@foreach($errors->all() as $error)<p>{{ $error }}</p>@endforeach</div>@endif

        <section class="admin-form-section admin-content-form">
            <h2>SEO &amp; Google Search Console</h2>
            <p>Les valeurs ci-dessous sont affichées dans les pages publiques. Pour une propriété de type Domaine, ajoutez le TXT fourni par Google auprès de votre gestionnaire DNS. Pour une propriété Préfixe d'URL, choisissez la validation par balise HTML et collez uniquement sa valeur content.</p>
            <p>
                <a class="text-link" href="{{ route('seo.sitemap') }}" target="_blank" rel="noopener">Ouvrir le sitemap XML</a>
                ·
                <a class="text-link" href="{{ route('seo.robots') }}" target="_blank" rel="noopener">Ouvrir robots.txt</a>
            </p>

            @php
                $siteNameSetting = $managedSeoSettings->get('site_name');
                $verificationSetting = $managedSeoSettings->get('google_site_verification');
            @endphp

            <form method="POST" action="{{ $siteNameSetting ? route('admin.settings.update', $siteNameSetting) : route('admin.settings.store') }}">
                @csrf
                @if($siteNameSetting)
                    @method('PUT')
                @endif
                <input type="hidden" name="group" value="seo">
                <input type="hidden" name="key" value="site_name">
                <h3>Nom SEO du site</h3>
                <p>Utilisé dans les titres des pages et les données structurées.</p>
                <div class="admin-locale-grid">
                    <label>Nom (FR)<input name="value[fr]" value="{{ old('value.fr', $siteNameSetting?->value['fr'] ?? 'Personal Portfolio') }}" required></label>
                    <label>Name (EN)<input name="value[en]" value="{{ old('value.en', $siteNameSetting?->value['en'] ?? 'Personal Portfolio') }}" required></label>
                </div>
                <button class="button button-primary" type="submit">{{ $siteNameSetting ? 'Mettre à jour' : 'Enregistrer' }}</button>
            </form>

            <form method="POST" action="{{ $verificationSetting ? route('admin.settings.update', $verificationSetting) : route('admin.settings.store') }}">
                @csrf
                @if($verificationSetting)
                    @method('PUT')
                @endif
                <input type="hidden" name="group" value="seo">
                <input type="hidden" name="key" value="google_site_verification">
                <h3>Vérification HTML Google</h3>
                <label>Valeur content de la balise de vérification Google
                    <input name="value[fr]" value="{{ old('value.fr', $verificationSetting?->value['fr'] ?? $verificationSetting?->value['en'] ?? '') }}" autocomplete="off">
                </label>
                <button class="button button-primary" type="submit">{{ $verificationSetting ? 'Mettre à jour' : 'Enregistrer' }}</button>
            </form>
        </section>

        <form class="admin-form-section admin-content-form" method="POST" action="{{ route('admin.settings.store') }}">
            @csrf
            <h2>Ajouter un paramètre bilingue</h2>
            <div class="admin-fields-grid">
                <label>Groupe<input name="group" value="{{ old('group') }}" required></label>
                <label>Clé<input name="key" value="{{ old('key') }}" required></label>
            </div>
            <div class="admin-locale-grid">
                <label>Valeur (FR)<textarea name="value[fr]" rows="4"></textarea></label>
                <label>Value (EN)<textarea name="value[en]" rows="4"></textarea></label>
            </div>
            <button class="button button-primary" type="submit">Enregistrer</button>
        </form>

        <div class="admin-setting-list">
            @forelse($settings as $setting)
                <form class="admin-form-section admin-content-form" method="POST" action="{{ route('admin.settings.update', $setting) }}">
                    @csrf
                    @method('PUT')
                    <h2>{{ $setting->group }} · {{ $setting->key }}</h2>
                    <div class="admin-fields-grid">
                        <label>Groupe<input name="group" value="{{ $setting->group }}" required></label>
                        <label>Clé<input name="key" value="{{ $setting->key }}" required></label>
                    </div>
                    <div class="admin-locale-grid">
                        <label>Valeur (FR)<textarea name="value[fr]" rows="4">{{ $setting->value['fr'] ?? '' }}</textarea></label>
                        <label>Value (EN)<textarea name="value[en]" rows="4">{{ $setting->value['en'] ?? '' }}</textarea></label>
                    </div>
                    <div class="admin-form-actions">
                        <button class="button button-primary" type="submit">Mettre à jour</button>
                        <button class="button button-outline" form="delete-setting-{{ $setting->id }}" type="submit">Supprimer</button>
                    </div>
                </form>
                <form id="delete-setting-{{ $setting->id }}" method="POST" action="{{ route('admin.settings.destroy', $setting) }}" data-confirm="Supprimer définitivement ce paramètre ?">
                    @csrf
                    @method('DELETE')
                </form>
            @empty
                <div class="empty-state"><p>Aucun paramètre enregistré.</p></div>
            @endforelse
        </div>
    </div>
@endsection
