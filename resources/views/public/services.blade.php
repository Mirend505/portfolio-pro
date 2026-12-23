@extends('layouts.public')

@section('content')
    <section class="page-hero">
        <div class="container" data-reveal>
            <p class="eyebrow"><span></span>{{ app()->getLocale() === 'en' ? 'Services' : 'Services' }}</p>
            <h1>{{ app()->getLocale() === 'en' ? 'From strategy' : 'De la stratégie' }} <span>{{ app()->getLocale() === 'en' ? 'to production.' : 'à la production.' }}</span></h1>
        </div>
    </section>
    <section class="section">
        <div class="container">
            @if($services->isNotEmpty())
                <div class="service-list">
                    @foreach($services as $index => $service)
                        <article class="service-card" data-reveal>
                            <span>0{{ $index + 1 }}</span>
                            <h3>{{ $service->translated(app()->getLocale(), 'title') }}</h3>
                            <p>{{ $service->translated(app()->getLocale(), 'description') }}</p>
                        </article>
                    @endforeach
                </div>
            @else
                <div class="empty-state" data-reveal>
                    <p>{{ app()->getLocale() === 'en' ? 'No service is published in this language yet.' : 'Aucun service n’est encore publié dans cette langue.' }}</p>
                </div>
            @endif
        </div>
    </section>
@endsection
