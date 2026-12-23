@extends('layouts.admin')

@section('content')
    <section class="auth-card">
        <p class="eyebrow"><span></span>ADMINISTRATION</p>
        <h1>Choisir un nouveau mot de passe</h1>

        @if($errors->any())
            <div class="admin-errors" role="alert">
                @foreach($errors->all() as $error)<p>{{ $error }}</p>@endforeach
            </div>
        @endif

        <form class="auth-form" method="POST" action="{{ route('password.update') }}">
            @csrf
            <input type="hidden" name="token" value="{{ $token }}">
            <label for="email">Adresse e-mail</label>
            <input id="email" type="email" name="email" value="{{ old('email', $email) }}" autocomplete="email" required>
            <label for="password">Nouveau mot de passe</label>
            <input id="password" type="password" name="password" autocomplete="new-password" minlength="12" required>
            @error('password')<span class="form-error">{{ $message }}</span>@enderror
            <label for="password_confirmation">Confirmer le mot de passe</label>
            <input id="password_confirmation" type="password" name="password_confirmation" autocomplete="new-password" minlength="12" required>
            <button class="button button-primary" type="submit">Réinitialiser le mot de passe</button>
        </form>
    </section>
@endsection
