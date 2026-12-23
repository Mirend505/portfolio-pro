<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? 'Administration' }} · Personal Portfolio</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="admin-body">
    @if(auth()->check() && auth()->user()->isAdministrator())
        <div class="admin-app" data-admin-app>
            <aside class="admin-sidebar" id="admin-sidebar" aria-label="Navigation administrateur">
                <a class="admin-brand" href="{{ route('admin.dashboard') }}">
                    <span class="admin-brand-mark" aria-hidden="true">P.</span>
                    <span>PERSONAL PORTFOLIO<small>ESPACE ADMINISTRATEUR</small></span>
                </a>

                <nav class="admin-sidebar-nav">
                    <p class="admin-nav-label">Workspace</p>
                    <a href="{{ route('admin.dashboard') }}" @class(['is-active' => request()->routeIs('admin.dashboard')]) @if(request()->routeIs('admin.dashboard')) aria-current="page" @endif>
                        <span class="admin-nav-index">01</span> Tableau de bord
                    </a>

                    <p class="admin-nav-label">Gestion des contenus</p>
                    @foreach([
                        'projects' => 'Projets',
                        'posts' => 'Actualités',
                        'services' => 'Services',
                        'design-works' => 'Créations graphiques',
                        'categories' => 'Catégories',
                        'skills' => 'Compétences',
                        'skill-categories' => 'Catégories de compétences',
                        'tags' => 'Tags',
                    ] as $resource => $label)
                        @php($isActive = request()->routeIs('admin.content.*') && request()->route('type') === $resource)
                        <a href="{{ route('admin.content.index', ['type' => $resource]) }}" @class(['is-active' => $isActive]) @if($isActive) aria-current="page" @endif>
                            <span class="admin-nav-index">•</span> {{ $label }}
                        </a>
                    @endforeach

                    <p class="admin-nav-label">Configuration</p>
                    <a href="{{ route('admin.media.index') }}" @class(['is-active' => request()->routeIs('admin.media.*')]) @if(request()->routeIs('admin.media.*')) aria-current="page" @endif>
                        <span class="admin-nav-index">02</span> Médiathèque
                    </a>
                    <a href="{{ route('admin.messages.index') }}" @class(['is-active' => request()->routeIs('admin.messages.*')]) @if(request()->routeIs('admin.messages.*')) aria-current="page" @endif>
                        <span class="admin-nav-index">03</span> Messages
                    </a>
                    <a href="{{ route('admin.profile.edit') }}" @class(['is-active' => request()->routeIs('admin.profile.*')]) @if(request()->routeIs('admin.profile.*')) aria-current="page" @endif>
                        <span class="admin-nav-index">04</span> Présentation
                    </a>
                    <a href="{{ route('admin.settings.index') }}" @class(['is-active' => request()->routeIs('admin.settings.*')]) @if(request()->routeIs('admin.settings.*')) aria-current="page" @endif>
                        <span class="admin-nav-index">05</span> Paramètres & SEO
                    </a>
                </nav>

                <a class="admin-public-link" href="{{ route('public.home', ['locale' => 'fr']) }}" target="_blank" rel="noopener">
                    Voir le site <span aria-hidden="true">↗</span>
                </a>
            </aside>

            <button class="admin-sidebar-backdrop" type="button" data-admin-backdrop aria-label="Fermer la navigation"></button>

            <div class="admin-main">
                <header class="admin-topbar">
                    <button class="admin-menu-toggle" type="button" data-admin-menu-toggle aria-controls="admin-sidebar" aria-expanded="false" aria-label="Ouvrir la navigation">
                        <span></span><span></span>
                    </button>
                    <div class="admin-topbar-context">
                        <span>PERSONAL PORTFOLIO <span aria-hidden="true">/</span> ADMIN</span>
                        <strong>Gestion du portfolio</strong>
                    </div>
                    <div class="admin-topbar-user">
                        <span>{{ auth()->user()->name }}</span>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button class="admin-logout-button" type="submit">Déconnexion</button>
                        </form>
                    </div>
                </header>

                @if(session('success'))
                    <p class="admin-global-notice" role="status">{{ session('success') }}</p>
                @endif
                @if(session('status'))
                    <p class="admin-global-notice" role="status">{{ session('status') }}</p>
                @endif
                @if(session('warning'))
                    <p class="admin-global-notice" role="status">{{ session('warning') }}</p>
                @endif

                <main class="admin-content" id="main-content">
                    @yield('content')
                </main>
            </div>
        </div>

        <dialog class="admin-confirm-dialog" data-confirm-dialog aria-labelledby="admin-confirm-title">
            <form method="dialog">
                <p class="eyebrow"><span></span>CONFIRMATION</p>
                <h2 id="admin-confirm-title">Confirmer la suppression</h2>
                <p data-confirm-message>Cette action ne peut pas être annulée.</p>
                <div class="admin-confirm-actions">
                    <button class="button button-outline" type="button" data-confirm-cancel>Annuler</button>
                    <button class="admin-danger-button" type="button" data-confirm-submit>Supprimer</button>
                </div>
            </form>
        </dialog>
    @else
        <main class="admin-auth-layout">
            @yield('content')
        </main>
    @endif
</body>
</html>
