@extends('layouts.admin')

@section('content')
    <section class="auth-card">
        <p class="eyebrow"><span></span>ADMINISTRATION</p>
        <h1>Connexion</h1>
        @if(session('status'))
            <p class="success-message" role="status">{{ session('status') }}</p>
        @endif
        @if($errors->any())
            <div class="admin-errors" role="alert">
                @foreach($errors->all() as $error)<p>{{ $error }}</p>@endforeach
            </div>
        @endif
        <form method="POST" action="{{ route('login.store') }}">
            @csrf
            <div class="auth-form">
                <label for="email">E-mail</label>
                <input id="email" type="email" name="email" value="{{ old('email') }}" autocomplete="username" required autofocus>
                <label for="password">Mot de passe</label>
                <input id="password" type="password" name="password" autocomplete="current-password" required>
                <label class="admin-checkbox">
                    <input type="checkbox" name="remember" value="1">
                    Se souvenir de moi
                </label>
            </div>
            <a class="text-link" href="{{ route('password.request') }}">Mot de passe oublié ?</a>
            <button class="button button-primary" type="submit">Se connecter</button>
        </form>
    </section>
@endsection
