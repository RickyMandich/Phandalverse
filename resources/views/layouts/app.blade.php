<!doctype html>
<html data-bs-theme="dark" lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <!-- CSRF Token -->
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="icon" type="image/x-icon" href="{{ file_exists(public_path('build/icons/favicon.ico')) ? '/build/icons/favicon.ico' : '/favicon.ico' }}?v={{ time() }}">
    @if (file_exists(public_path('build/icons/logo.svg')))
        <link rel="apple-touch-icon" href="/build/icons/apple-touch-icon.png?v={{ time() }}">
        <link rel="manifest" href="/build/icons/site.webmanifest?v={{ time() }}">
    @endif

    <title>@yield('title', config('app.name'))</title>

    <!-- Fonts -->
    <link rel="dns-prefetch" href="//fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=Nunito" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.5.0/font/bootstrap-icons.css">

    <!-- Scripts -->
    @vite(['resources/css/app.css', 'resources/scss/app.scss', 'resources/js/app.js'])

    <!-- inclusion -->
    @yield('include')
</head>

@yield('style')

<body>
    <div id="app" class="d-flex flex-column justify-content-between min-vh-100">
        <nav class="navbar navbar-expand-md shadow-sm bg-secondary">
            <div class="container">
                <a class="navbar-brand d-flex align-items-center" href="{{ route('index') }}">
                    <img src="{{ file_exists(public_path('build/icons/logo.svg')) ? '/build/icons/android-chrome-192x192.png' : '/favicon.ico' }}?v={{ time() }}" alt="Logo" style="height: 3rem;" class="me-2">
                    {{ config('app.name', 'Laravel') }}
                </a>
                <button class="navbar-toggler" type="button" data-bs-toggle="collapse"
                    data-bs-target="#navbarSupportedContent" aria-controls="navbarSupportedContent"
                    aria-expanded="false">
                    <span class="navbar-toggler-icon"></span>
                </button>

                <div class="collapse navbar-collapse" id="navbarSupportedContent">
                    @auth
                        @php
                            $navCampaignFolder = session('current_campaign');
                            if (!$navCampaignFolder) {
                                try {
                                    if (Auth::user()->defaultCampaign) {
                                        $navCampaignFolder = Auth::user()->defaultCampaign->folder_name;
                                    } else {
                                        $firstCamp = \App\Models\Campaign::orderBy('order')->first();
                                        $navCampaignFolder = $firstCamp ? $firstCamp->folder_name : 'newCampaign';
                                    }
                                } catch (\Throwable $e) {
                                    $navCampaignFolder = 'newCampaign';
                                }
                            }

                            // Campagne accessibili all'utente loggato (master: tutte), usate dal dropdown del pulsante Vault
                            try {
                                $navCampaigns = Auth::user()->accessibleCampaigns();

                                // La campagna di default dell'utente (se accessibile) va in cima, le altre restano in ordine di `order`
                                $navDefaultCampaignId = Auth::user()->default_campaign_id;
                                if ($navDefaultCampaignId) {
                                    $navCampaigns = $navCampaigns
                                        ->sortBy(fn($c) => $c->id === $navDefaultCampaignId ? 0 : 1)
                                        ->values();
                                }
                            } catch (\Throwable $e) {
                                $navCampaigns = collect();
                            }
                        @endphp
                        <!-- Left Side Of Navbar -->
                        <ul class="navbar-nav me-auto">
                            @if($navCampaigns->count() > 1)
                                {{-- Pulsante Vault "split": il link apre il Vault della campagna iniziale (comportamento storico),
                                     la freccetta apre l'elenco delle campagne accessibili per sceglierne una --}}
                                <li class="nav-item dropdown d-flex align-items-center">
                                    <a class="nav-link pe-1" href="{{ route('vault.index') }}">
                                        <i class="bi bi-folder2-open"></i> {{ __('Vault') }}
                                    </a>
                                    <a id="vaultCampaignDropdown" class="nav-link dropdown-toggle ps-1" href="#" role="button"
                                        data-bs-toggle="dropdown" aria-haspopup="true" aria-expanded="false"
                                        title="Scegli la campagna" aria-label="Scegli la campagna di cui aprire il Vault"></a>
                                    <ul class="dropdown-menu" aria-labelledby="vaultCampaignDropdown">
                                        <li>
                                            <h6 class="dropdown-header"><i class="bi bi-compass"></i> Campagna</h6>
                                        </li>
                                        @foreach($navCampaigns as $navCamp)
                                            <li>
                                                <a class="dropdown-item {{ $navCamp->folder_name === $navCampaignFolder ? 'active' : '' }}"
                                                    href="{{ route('vault.show', ['campaign' => $navCamp->folder_name]) }}"
                                                    @if($navCamp->folder_name === $navCampaignFolder) aria-current="true" @endif>
                                                    {{ $navCamp->display_name }}
                                                    @if($navCamp->id === Auth::user()->default_campaign_id)
                                                        <i class="bi bi-star-fill text-warning ms-1" title="Campagna predefinita"></i>
                                                    @endif
                                                </a>
                                            </li>
                                        @endforeach
                                    </ul>
                                </li>
                            @else
                                <li class="nav-item">
                                    <a class="nav-link" href="{{ route('vault.index') }}">
                                        <i class="bi bi-folder2-open"></i> {{ __('Vault') }}
                                    </a>
                                </li>
                            @endif
                            <li class="nav-item">
                                <a class="nav-link" href="{{ route('materiale.show') }}">
                                    <i class="bi bi-folder2-open"></i> {{ __('Materiali') }}
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link" href="{{ route('vault.changelog.index', ['campaign' => $navCampaignFolder]) }}">
                                    <i class="bi bi-clock-history"></i> {{ __('Changelog') }}
                                </a>
                            </li>
                        </ul>

                        <!-- Search Form -->
                        <form class="d-flex mx-auto col-12 col-lg-5 my-2 my-lg-0" action="{{ route('vault.search') }}"
                            method="GET">
                            <div class="input-group">
                                <input class="form-control bg-dark text-white border-secondary" type="search" name="q"
                                    placeholder="Cerca nel Vault..." aria-label="Search" value="{{ is_string(request('q')) ? request('q') : '' }}">
                                <button class="btn btn-outline-warning" type="submit">
                                    <i class="bi-search"></i>
                                </button>
                            </div>
                        </form>
                    @endauth

                    <!-- Right Side Of Navbar -->
                    <ul class="navbar-nav ms-auto">
                        @guest
                            <li class="nav-item">
                                <a class="nav-link" href="{{ route('materiale.show') }}">
                                    <i class="bi bi-folder2-open"></i> {{ __('Materiali') }}
                                </a>
                            </li>
                        @endguest
                        <li class="nav-item">
                            <a class="nav-link" href="{{ route('dm.player.index') }}">
                                <i class="bi bi-eye"></i> Visuale Giocatori
                            </a>
                        </li>
                        <!-- Authentication Links -->
                        @guest
                            @if (Route::has('login'))
                                <li class="nav-item">
                                    <a class="nav-link"
                                        href="{{ route('login', ['from' => request()->fullUrl()]) }}">{{ __('Login') }}</a>
                                </li>
                            @endif

                            @if (Route::has('register'))
                                <li class="nav-item">
                                    <a class="nav-link" href="{{ route('register') }}">{{ __('Register') }}</a>
                                </li>
                            @endif
                        @else
                            <li class="nav-item dropdown">
                                <a id="navbarDropdown" class="nav-link dropdown-toggle" href="#" role="button"
                                    data-bs-toggle="dropdown" aria-haspopup="true" aria-expanded="false" v-pre>
                                    {{ Auth::user()->name }}
                                </a>

                                <div class="dropdown-menu dropdown-menu-end" aria-labelledby="navbarDropdown">
                                    {{-- Sezione Admin (solo per amministratori) --}}
                                    @if(Auth::user()->isAdmin())
                                        <h6 class="dropdown-header">
                                            <i class="fas fa-shield-alt"></i> Admin
                                        </h6>
                                        <a class="dropdown-item" href="{{ route('admin.campaigns') }}">
                                            <i class="bi bi-compass"></i> Campagne
                                        </a>
                                        <a class="dropdown-item" href="{{ route('admin.telegram.index') }}">
                                            <i class="bi bi-telegram"></i> Iscrizioni Telegram
                                        </a>
                                        <a class="dropdown-item" href="{{ route('admin.users') }}">
                                            <i class="bi bi-people"></i> Utenti
                                        </a>
                                        <a class="dropdown-item" href="{{ route('admin.access_groups') }}">
                                            <i class="bi bi-shield-lock"></i> Gruppi di Accesso
                                        </a>
                                        <a class="dropdown-item" href="{{ route('admin.reports') }}">
                                            📢 Segnalazioni
                                        </a>
                                        <a class="dropdown-item" href="{{ route('admin.statistics') }}">
                                            <i class="bi bi-graph-up"></i> Statistiche Accessi
                                        </a>
                                        <a class="dropdown-item" href="{{ route('admin.errors') }}">
                                            <i class="fas fa-exclamation-triangle"></i> Errori Sistema
                                        </a>
                                        <a class="dropdown-item" href="{{ route('admin.logs') }}">
                                            <i class="fas fa-file-alt"></i> Log
                                        </a>
                                        <a class="dropdown-item" href="{{ route('admin.database') }}">
                                            <i class="bi bi-database"></i> Accedi al DB
                                        </a>
                                        <div class="dropdown-divider"></div>
                                    @endif

                                    @if(Auth::user()->isMasterUtils())
                                        <h6 class="dropdown-header">
                                            <i
                                                class="bi {{ Auth::user()->isMaster() ? 'bi-dice-6' : 'bi-gear-wide-connected' }}"></i>
                                            {{ Auth::user()->isMaster() ? 'Dungeon Master' : 'DM Utilities' }}
                                        </h6>
                                        <a class="dropdown-item" href="{{ route('dm.screen') }}">
                                            <i class="bi bi-person-badge"></i> DM Screen (D&D 5e)
                                        </a>
                                        <a class="dropdown-item" href="{{ route('dm.powerfail') }}">
                                            💥 DM Screen (Inabion (Powerfail System 5.3))
                                        </a>
                                        <a class="dropdown-item" href="{{ route('dm.manage') }}">
                                            <i class="bi bi-gear"></i> Gestione Risorse
                                        </a>
                                        <a class="dropdown-item" href="{{ route('dm.player.index') }}">
                                            <i class="bi bi-eye"></i> Visuale Giocatori
                                        </a>
                                        <div class="dropdown-divider"></div>
                                    @endif

                                    <a class="dropdown-item" href="{{ route('dashboard') }}">
                                        <i class="bi bi-person-circle"></i> Il mio Profilo
                                    </a>

                                    <a class="dropdown-item" href="{{ route('logout') }}"
                                        onclick="event.preventDefault();
                                                                                                                             document.getElementById('logout-form').submit();">
                                        {{ __('Logout') }}
                                    </a>

                                    <form id="logout-form" action="{{ route('logout') }}" method="POST" class="d-none">
                                        @csrf
                                    </form>
                                </div>
                            </li>
                        @endguest
                    </ul>
                </div>
            </div>
        </nav>


        <main class="@yield('main-class', 'py-4') flex-grow-1 d-flex flex-column">
            <div class="@yield('container-class', 'container') content @yield('content-class')">
                @yield('content')
            </div>
        </main>

        <footer class="bg-secondary mt-auto pt-2">
            <div class="container">
                <div class="row">
                    <div class="col text-center">
                        <p class="mb-2">
                            <a href="{{ route('report.create', ['from' => url()->current()]) }}" class="text-warning">
                                📢 Segnala un problema
                            </a>
                        </p>
                        <p class="mb-1">
                            <span class="text-info">🕐 {{ now()->format('d/m/Y H:i:s') }}</span>
                        </p>
                        <p>
                            {{ env('APP_VERSION') }}
                            Created by
                            <small class="text-muted text-uppercase">
                                <a href="https://github.com/RickyMandich" target="_blank"
                                    rel="author noopener noreferrer">Mandich Riccardo</a>
                            </small>
                            <br>
                            with
                            <small class="text-muted text-uppercase">
                                <a href="https://laravel.com/docs/12.x" target="_blank"
                                    rel="noopener noreferrer">laravel</a>
                            </small>
                        </p>
                    </div>
                </div>
            </div>
        </footer>
    </div>
    @yield('script')
</body>

</html>
