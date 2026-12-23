@extends('layouts.public')

@section('content')
    <section class="page-hero">
        <div class="container" data-reveal>
            <p class="eyebrow"><span></span>{{ app()->getLocale() === 'en' ? 'About' : 'À propos' }}</p>
            <h1>{{ app()->getLocale() === 'en' ? 'Building useful.' : 'Construire utile.' }} <span>{{ app()->getLocale() === 'en' ? 'Designing clear.' : 'Designer clair.' }}</span></h1>
        </div>
    </section>
    <section class="section">
        <div class="container">
            @if($profile && $profile->translated(app()->getLocale(), 'description'))
                <div class="about-grid">
                    <div class="about-visual" data-reveal>
                        @if($profile->photo)
                            <img class="profile-photo" src="{{ \Illuminate\Support\Facades\Storage::disk($profile->photo->disk)->url($profile->photo->path) }}" alt="{{ $profile->translated(app()->getLocale(), 'alt_text') ?? '' }}" @if($profile->photo->width && $profile->photo->height) width="{{ $profile->photo->width }}" height="{{ $profile->photo->height }}" @endif loading="lazy" decoding="async">
                        @endif
                    </div>
                    <div class="about-copy" data-reveal>
                        <p class="eyebrow"><span></span>{{ $profile->translated(app()->getLocale(), 'headline') }}</p>
                        <h2>{{ $profile->translated(app()->getLocale(), 'title') }}</h2>
                        <div class="content-copy">{!! nl2br(e($profile->translated(app()->getLocale(), 'description'))) !!}</div>
                    </div>
                </div>
            @else
                <div class="empty-state" data-reveal>
                    <p class="eyebrow"><span></span>{{ app()->getLocale() === 'en' ? 'Profile' : 'Présentation' }}</p>
                    <h2>{{ app()->getLocale() === 'en' ? 'The profile will be available in this language once its translation is published.' : 'La présentation sera disponible dans cette langue une fois sa traduction publiée.' }}</h2>
                </div>
            @endif
        </div>
    </section>
@endsection
