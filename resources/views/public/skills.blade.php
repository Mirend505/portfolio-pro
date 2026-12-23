@extends('layouts.public')

@section('content')
    <section class="page-hero">
        <div class="container" data-reveal>
            <p class="eyebrow"><span></span>{{ app()->getLocale() === 'en' ? 'Skills' : 'Compétences' }}</p>
            <h1>{{ app()->getLocale() === 'en' ? 'Method, code,' : 'Méthode, code,' }} <span>{{ app()->getLocale() === 'en' ? 'and craft.' : 'et savoir-faire.' }}</span></h1>
        </div>
    </section>
    <section class="section">
        <div class="container">
            @if($skills->isNotEmpty())
                <div class="skills-board">
                    @foreach($skills as $index => $skill)
                        <article class="skill-row" data-reveal>
                            <span>{{ str_pad((string) ($index + 1), 2, '0', STR_PAD_LEFT) }}</span>
                            <h3>{{ $skill->translated(app()->getLocale(), 'title') }}</h3>
                            <p>{{ $skill->category?->translated(app()->getLocale(), 'title') }}</p>
                        </article>
                    @endforeach
                </div>
            @else
                <div class="empty-state" data-reveal>
                    <p>{{ app()->getLocale() === 'en' ? 'No skill is published in this language yet.' : 'Aucune compétence n’est encore publiée dans cette langue.' }}</p>
                </div>
            @endif
        </div>
    </section>
@endsection
