@extends('layouts.admin')

@section('content')
    <section class="auth-card">
        <p class="eyebrow"><span></span>ADMINISTRATION</p>
        <h1>Réinitialiser le mot de passe</h1>
        <p class="admin-help">Saisissez l’adresse e-mail liée à votre compte. Si elle existe, vous recevrez un lien temporaire.</p>

        @if(session('status'))
            <p class="success-message" role="status">{{ session('status') }}</p>
        @endif
        @if($errors->any())
            <div class="admin-errors" role="alert">
                @foreach($errors->all() as $error)<p>{{ $error }}</p>@endforeach
            </div>
        @endif

        <form class="auth-form" method="POST" action="{{ route('password.email') }}">
            @csrf
            <label for="email">Adresse e-mail</label>
            <input id="email" type="email" name="email" value="{{ old('email') }}" autocomplete="email" required autofocus>
            <button class="button button-primary" type="submit">Envoyer le lien</button>
        </form>

        <a class="text-link" href="{{ route('login') }}">Retour à la connexion</a>
    </section>
@endsection
