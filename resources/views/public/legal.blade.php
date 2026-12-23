@extends('layouts.public')

@section('content')
    <section class="page-hero">
        <div class="container" data-reveal>
            <p class="eyebrow"><span></span>{{ app()->getLocale() === 'en' ? 'Legal notice' : 'Mentions légales' }}</p>
            <h1>{{ app()->getLocale() === 'en' ? 'Legal' : 'Informations' }} <span>{{ app()->getLocale() === 'en' ? 'information.' : 'légales.' }}</span></h1>
        </div>
    </section>
    <section class="section">
        <div class="container content-copy" data-reveal>
            <p>{{ app()->getLocale() === 'en' ? 'The publisher, hosting and data processing details must be completed before production.' : 'Les informations d’éditeur, d’hébergement et de traitement des données doivent être complétées avant mise en production.' }}</p>
        </div>
    </section>
@endsection
