@extends('layouts.public')

@section('content')
    <section class="page-hero">
        <div class="container" data-reveal>
            <p class="eyebrow"><span></span>{{ app()->getLocale() === 'en' ? 'Contact' : 'Contact' }}</p>
            <h1>{{ app()->getLocale() === 'en' ? 'Let’s start' : 'Commençons' }} <span>{{ app()->getLocale() === 'en' ? 'a dialogue.' : 'une conversation.' }}</span></h1>
        </div>
    </section>
    <section class="section">
        <div class="container contact-layout">
            <div class="contact-details" data-reveal>
                <p class="eyebrow"><span></span>{{ app()->getLocale() === 'en' ? 'Project enquiry' : 'Demande de projet' }}</p>
                <p>{{ app()->getLocale() === 'en' ? 'Describe your objective, your context and the type of intervention you expect.' : 'Décrivez votre objectif, votre contexte et le type d’intervention attendue.' }}</p>
            </div>

            <div data-reveal>
                @if(session('contact_success'))
                    <p class="success-message" role="status">
                        {{ app()->getLocale() === 'en' ? 'Your message has been recorded.' : 'Votre message a bien été enregistré.' }}
                    </p>
                @endif

                <form class="contact-form" method="POST" action="{{ route('public.contact.store', ['locale' => app()->getLocale()]) }}">
                    @csrf
                    <div class="form-grid">
                        <div class="form-field">
                            <label for="name">{{ app()->getLocale() === 'en' ? 'Name' : 'Nom' }}</label>
                            <input id="name" name="name" type="text" value="{{ old('name') }}" required autocomplete="name">
                            @error('name')<span class="form-error">{{ $message }}</span>@enderror
                        </div>
                        <div class="form-field">
                            <label for="email">E-mail</label>
                            <input id="email" name="email" type="email" value="{{ old('email') }}" required autocomplete="email">
                            @error('email')<span class="form-error">{{ $message }}</span>@enderror
                        </div>
                    </div>
                    <div class="form-grid">
                        <div class="form-field">
                            <label for="phone">{{ app()->getLocale() === 'en' ? 'Phone (optional)' : 'Téléphone (facultatif)' }}</label>
                            <input id="phone" name="phone" type="tel" value="{{ old('phone') }}" autocomplete="tel">
                            @error('phone')<span class="form-error">{{ $message }}</span>@enderror
                        </div>
                        <div class="form-field">
                            <label for="subject">{{ app()->getLocale() === 'en' ? 'Subject (optional)' : 'Sujet (facultatif)' }}</label>
                            <input id="subject" name="subject" type="text" value="{{ old('subject') }}">
                            @error('subject')<span class="form-error">{{ $message }}</span>@enderror
                        </div>
                    </div>
                    <div class="form-field">
                        <label for="message">{{ app()->getLocale() === 'en' ? 'Message' : 'Message' }}</label>
                        <textarea id="message" name="message" required>{{ old('message') }}</textarea>
                        @error('message')<span class="form-error">{{ $message }}</span>@enderror
                    </div>
                    <div class="form-field" aria-hidden="true" hidden>
                        <label for="website">Website</label>
                        <input id="website" name="website" type="text" tabindex="-1" autocomplete="off">
                    </div>
                    <button class="button button-primary" type="submit">
                        {{ app()->getLocale() === 'en' ? 'Send message' : 'Envoyer le message' }} <span aria-hidden="true">↗</span>
                    </button>
                </form>
            </div>
        </div>
    </section>
@endsection
