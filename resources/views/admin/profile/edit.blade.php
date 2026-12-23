@extends('layouts.admin')

@section('content')
    @php
        $translations = $profile?->translations?->keyBy(fn ($translation) => $translation->locale.'.'.$translation->field) ?? collect();
    @endphp
    <div class="admin-shell">
        <header class="admin-heading">
            <div><p class="eyebrow"><span></span>ADMINISTRATION</p><h1>Présentation personnelle</h1></div>
            <a class="text-link" href="{{ route('admin.dashboard') }}">Dashboard <span aria-hidden="true">←</span></a>
        </header>
        @if($errors->any())<div class="admin-errors" role="alert">@foreach($errors->all() as $error)<p>{{ $error }}</p>@endforeach</div>@endif

        <form class="admin-content-form" method="POST" action="{{ route('admin.profile.update') }}">
            @csrf
            @method('PUT')
            <section class="admin-form-section">
                <h2>Informations générales</h2>
                <div class="admin-fields-grid">
                    <label>Nom affiché<input name="full_name" value="{{ old('full_name', $profile?->full_name) }}" required></label>
                    <label>Email public<input type="email" name="email" value="{{ old('email', $profile?->email) }}" required></label>
                    <label>Téléphone<input name="phone" value="{{ old('phone', $profile?->phone) }}"></label>
                    <label>Localisation<input name="location" value="{{ old('location', $profile?->location) }}"></label>
                    <label>Disponibilité<input name="availability_status" value="{{ old('availability_status', $profile?->availability_status ?? 'unavailable') }}" required></label>
                    <label>Portrait
                        <select name="photo_media_id">
                            <option value="">Aucun</option>
                            @foreach($media as $item)<option value="{{ $item->id }}" @selected((string) old('photo_media_id', $profile?->photo_media_id) === (string) $item->id)>{{ $item->original_name }}</option>@endforeach
                        </select>
                    </label>
                    <label>CV / document
                        <select name="cv_media_id">
                            <option value="">Aucun</option>
                            @foreach($media as $item)<option value="{{ $item->id }}" @selected((string) old('cv_media_id', $profile?->cv_media_id) === (string) $item->id)>{{ $item->original_name }}</option>@endforeach
                        </select>
                    </label>
                </div>
            </section>

            <div class="admin-locale-grid">
                @foreach(['fr' => 'Français', 'en' => 'English'] as $locale => $label)
                    <fieldset class="admin-locale">
                        <legend>{{ $label }}</legend>
                        @foreach(['headline' => 'Accroche', 'title' => 'Titre', 'description' => 'Présentation', 'alt_text' => 'Texte alternatif du portrait'] as $field => $fieldLabel)
                            <label>{{ $fieldLabel }}
                                @if($field === 'description')
                                    <textarea name="translations[{{ $locale }}][{{ $field }}]" rows="8">{{ old("translations.$locale.$field", $translations[$locale.'.'.$field]->value ?? '') }}</textarea>
                                @else
                                    <input name="translations[{{ $locale }}][{{ $field }}]" value="{{ old("translations.$locale.$field", $translations[$locale.'.'.$field]->value ?? '') }}">
                                @endif
                            </label>
                        @endforeach
                    </fieldset>
                @endforeach
            </div>
            <button class="button button-primary" type="submit">Enregistrer la présentation</button>
        </form>
    </div>
@endsection
