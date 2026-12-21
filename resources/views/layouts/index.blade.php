<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <link rel="icon" type="image/png" href="{{ asset('') }}" />
    <link rel="icon" type="image/x-icon" href="{{ asset('favicon.ico') }}">
    <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('assets/img/favicon-32.png') }}">
    <link rel="icon" type="image/png" sizes="16x16" href="{{ asset('assets/img/favicon-16.png') }}">
    <link rel="apple-touch-icon" sizes="180x180" href="{{ asset('assets/img/apple-touch-icon.png') }}">

    <title>travel agency</title>
    <meta name="csrf-token" content="{{ csrf_token() }}">

    {{-- Bootstrap & FontAwesome (optionnel) --}}
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" />

    {{-- Inter font & Material Symbols --}}
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet" />
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Material+Symbols+Rounded:opsz,wght,FILL,GRAD@24,500,0,0" />

    {{-- Tailwind CDN + config --}}
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            darkMode: 'class',
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['Inter', 'sans-serif'],
                    },
                    colors: {
                        primary: 'var(--blue)',
                    },
                    boxShadow: {
                        'card-soft': '0 18px 45px rgba(15,23,42,0.08)',
                    },
                }
            }
        }
    </script>
    <link rel="stylesheet" href="{{ asset('workspace.css') }}">

    <style>
        .material-symbols-rounded {
            font-variation-settings: 'FILL' 0, 'wght' 500, 'GRAD' 0, 'opsz' 24;
            font-size: 20px;
        }

        [x-cloak] { display: none !important; }
    </style>

    {{-- AlpineJS --}}
    <script src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js" defer></script>

    {{-- State global pour Alpine --}}
    <script>
        function dashboardState() {
            return {
                openSidebar: false,
                darkMode: false,
                openSettings: false,
                openChat: false,
                toggleFullscreen() {
                    if (!document.fullscreenElement) {
                        document.documentElement.requestFullscreen();
                    } else if (document.exitFullscreen) {
                        document.exitFullscreen();
                    }
                }
            }
        }
    </script>
</head>

<body
    x-data="dashboardState()"
    :class="{ dark: darkMode }"
    class="antialiased"
>
<div class="flex h-screen overflow-hidden">

    {{-- SIDEBAR --}}
    <aside
        class="hidden md:flex w-72 shrink-0 flex-col sidebar-shell"
        :class="{ 'is-open': openSidebar }"
        @keydown.escape.window="openSidebar = false"
        aria-label="Menu principal"
    >
        <div class="sidebar-brand flex items-center gap-3 px-6 py-5">
            @php
                $user = auth()->user();
            @endphp

            @if ($user && $user->logo)
                <img src="{{ asset($user->logo) }}" alt="Logo de {{ $user->name }}" class="sidebar-brand-mark object-cover">
            @else
                <span class="sidebar-brand-mark">JWS</span>
            @endif

            @if (isset($centre) && $centre)
                <span class="text-sm font-semibold">{{ $centre->name }}</span>
            @endif

            <button type="button" @click="openSidebar = false" class="sidebar-close md:hidden" aria-label="Fermer le menu">
                <span class="material-symbols-rounded" aria-hidden="true">close</span>
            </button>
        </div>

        <nav class="sidebar-navigation flex-1 overflow-y-auto px-5 py-6">
            <a href="{{ route('dashboard') }}" class="nav-pill nav-pill-dashboard" @if (request()->routeIs('dashboard')) aria-current="page" @endif>
                <span class="nav-pill-icon material-symbols-rounded icon-accent-blue" aria-hidden="true">space_dashboard</span>
                <span class="nav-pill-copy">
                    <span>Tableau de bord</span>
                    <small>Vue d’ensemble</small>
                </span>
            </a>

            <div class="sidebar-nav-section" x-data="{ open: @js(request()->routeIs('voyages.*', 'destinations.*', 'agences.*', 'groupes.*', 'programmes.*')) }">
                <p class="sidebar-section-label">Gestion</p>
                <button type="button" @click="open = !open" :aria-expanded="open" aria-controls="sidebar-organisation" class="nav-pill w-full">
                    <span class="nav-pill-icon material-symbols-rounded icon-accent-violet" aria-hidden="true">travel_explore</span>
                    Organisation
                    <span class="nav-pill-chevron material-symbols-rounded" aria-hidden="true" x-text="open ? 'expand_less' : 'expand_more'"></span>
                </button>

                <ul id="sidebar-organisation" class="sidebar-subnav" x-show="open" x-transition>
                    @foreach ([
                        'voyages' => ['label' => 'Voyages', 'icon' => 'flight_takeoff', 'accent' => 'blue'],
                        'destinations' => ['label' => 'Destinations', 'icon' => 'public', 'accent' => 'teal'],
                        'agences' => ['label' => 'Agences', 'icon' => 'apartment', 'accent' => 'teal'],
                        'groupes' => ['label' => 'Groupes', 'icon' => 'groups', 'accent' => 'violet'],
                        'programmes' => ['label' => 'Programme', 'icon' => 'event_note', 'accent' => 'amber'],
                    ] as $module => $item)
                        <li>
                            <a href="{{ route($module.'.index') }}" class="nav-pill" @if (request()->routeIs($module.'.*')) aria-current="page" @endif>
                                <span class="nav-pill-icon material-symbols-rounded icon-accent-{{ $item['accent'] }}" aria-hidden="true">{{ $item['icon'] }}</span>
                                {{ $item['label'] }}
                            </a>
                        </li>
                    @endforeach
                </ul>
            </div>

            <div class="sidebar-nav-section">
                <p class="sidebar-section-label">Clients</p>
                <a href="{{ route('dossiers.index') }}" class="nav-pill" @if (request()->routeIs('dossiers.*', 'passager-documents.*')) aria-current="page" @endif>
                    <span class="nav-pill-icon material-symbols-rounded icon-accent-amber" aria-hidden="true">folder_shared</span>
                    Dossier client
                </a>
            </div>

            <div class="sidebar-nav-section" x-data="{ open: @js(request()->routeIs('hotels.*', 'transport.*', 'activites.*', 'intervenants.*', 'supplier-payments.*')) }">
                <p class="sidebar-section-label">Services</p>
                <button type="button" @click="open = !open" :aria-expanded="open" aria-controls="sidebar-services" class="nav-pill w-full">
                    <span class="nav-pill-icon material-symbols-rounded icon-accent-teal" aria-hidden="true">business_center</span>
                    Services &amp; Prestataires
                    <span class="nav-pill-chevron material-symbols-rounded" aria-hidden="true" x-text="open ? 'expand_less' : 'expand_more'"></span>
                </button>

                <ul id="sidebar-services" class="sidebar-subnav" x-show="open" x-transition x-cloak>
                    <li>
                        <a href="{{ route('hotels.index') }}" class="nav-pill" @if (request()->routeIs('hotels.*')) aria-current="page" @endif>
                            <span class="nav-pill-icon material-symbols-rounded icon-accent-teal" aria-hidden="true">hotel</span>
                            <span class="nav-pill-copy">
                                <span>Hôtels</span>
                                <small>Tarifs et réservations</small>
                            </span>
                        </a>
                    </li>
                    <li>
                        <a href="{{ route('transport.index') }}" class="nav-pill" @if (request()->routeIs('transport.*')) aria-current="page" @endif>
                            <span class="nav-pill-icon material-symbols-rounded icon-accent-blue" aria-hidden="true">directions_bus</span>
                            <span class="nav-pill-copy">
                                <span>Transport</span>
                                <small>Autocars, transferts et chauffeurs</small>
                            </span>
                        </a>
                    </li>
                    <li>
                        <a href="{{ route('intervenants.index') }}" class="nav-pill" @if (request()->routeIs('intervenants.*')) aria-current="page" @endif>
                            <span class="nav-pill-icon material-symbols-rounded icon-accent-amber" aria-hidden="true">badge</span>
                            <span class="nav-pill-copy">
                                <span>Guides &amp; Accompagnateurs</span>
                                <small>Guides locaux et escortes</small>
                            </span>
                        </a>
                    </li>
                    <li>
                        <a href="{{ route('activites.index') }}" class="nav-pill" @if (request()->routeIs('activites.*')) aria-current="page" @endif>
                            <span class="nav-pill-icon material-symbols-rounded icon-accent-violet" aria-hidden="true">confirmation_number</span>
                            <span class="nav-pill-copy">
                                <span>Entrées &amp; Activités</span>
                                <small>Tickets, excursions et visites</small>
                            </span>
                        </a>
                    </li>
                    <li>
                        <a href="{{ route('supplier-payments.index') }}" class="nav-pill" @if (request()->routeIs('supplier-payments.*')) aria-current="page" @endif>
                            <span class="nav-pill-icon material-symbols-rounded icon-accent-amber" aria-hidden="true">receipt_long</span>
                            <span class="nav-pill-copy">
                                <span>Paiements fournisseurs</span>
                                <small>Factures, contrats et reçus</small>
                            </span>
                        </a>
                    </li>
                </ul>
            </div>
        </nav>

        <div class="sidebar-copyright px-4 py-3">
            <form method="POST" action="{{ route('logout') }}" class="mb-3">
                @csrf
                <button type="submit" class="nav-pill sidebar-logout w-full">
                    <span class="nav-pill-icon material-symbols-rounded" aria-hidden="true">logout</span>
                    <span>Se déconnecter</span>
                </button>
            </form>
            <div class="text-center text-xs">
                &copy; {{ date('Y') }} <span class="font-medium">Travel Agency jarjinia</span>
            </div>
        </div>
    </aside>

    {{-- PARTIE DROITE --}}
    <div class="flex min-w-0 flex-1 flex-col overflow-hidden">

        {{-- HEADER blanc --}}
        <header
            class="workspace-topbar relative z-40 shrink-0"
        >
            <div class="px-4 sm:px-6 py-3 sm:py-4 flex justify-between items-center gap-4">
                <div class="flex items-center gap-3">
                    {{-- Bouton menu (mobile) --}}
                    <button
                        @click="openSidebar = !openSidebar"
                        class="workspace-control flex h-11 w-11 items-center justify-center rounded-xl md:hidden"
                        aria-label="Ouvrir le menu"
                    >
                        <span class="material-symbols-rounded text-[22px]">
                            menu
                        </span>
                    </button>

                    <div>
                        <nav class="text-xs text-slate-500 dark:text-slate-400" aria-label="Fil d'Ariane">
                            Pages / <span class="text-primary font-semibold">{{ request()->routeIs('transport.*') ? 'Transport' : 'Dashboard' }}</span>
                        </nav>
                        <h1 class="text-2xl font-bold text-slate-900 dark:text-slate-50 mt-1">
                            {{ request()->routeIs('transport.*') ? 'Transport' : 'Tableau de bord' }}
                        </h1>
                    </div>
                </div>

                <div class="flex items-center space-x-3">

                    {{-- Plein écran --}}
                    <button
                        @click="toggleFullscreen()"
                        class="workspace-control rounded-xl p-2.5 transition"
                    >
                        <span class="material-symbols-rounded">
                            fullscreen
                        </span>
                    </button>

                    {{-- Settings --}}
                    <button
                        @click="openSettings = true"
                        class="workspace-control rounded-xl p-2.5 transition"
                    >
                        <span class="material-symbols-rounded">
                            settings
                        </span>
                    </button>

                    {{-- Notifications --}}
                    @php
                        $unreadCount = 0;

                        if (auth()->check() && \Illuminate\Support\Facades\Schema::hasTable('notifications')) {
                            $unreadCount = auth()->user()->unreadNotifications()->count();
                        }
                    @endphp

                    <div class="relative" x-data="{ openNotif: false }" @click.away="openNotif = false">
                        <button
                            @click="openNotif = !openNotif"
                            class="workspace-control relative rounded-xl p-2.5 transition"
                        >
                            <span class="material-symbols-rounded">
                                notifications
                            </span>

                            @if($unreadCount > 0)
                                <span class="absolute -top-1 -right-1 flex items-center justify-center
                                             h-4 w-4 bg-red-500 text-white text-[10px] font-semibold rounded-full ring-2 ring-white">
                                    {{ $unreadCount }}
                                </span>
                            @endif
                        </button>

                        {{-- Panel notifications --}}
                        <div
                            x-show="openNotif"
                            x-transition
                            x-cloak
                            class="absolute right-0 mt-3 w-80 bg-white dark:bg-slate-900
                                   rounded-3xl shadow-2xl shadow-slate-900/40 border border-slate-100 dark:border-slate-700
                                   overflow-hidden z-40"
                        >
                            <div class="flex items-center justify-between px-4 py-3 border-b border-slate-100 dark:border-slate-800">
                                <div>
                                    <p class="text-sm font-semibold text-slate-800 dark:text-slate-100">Notifications</p>
                                    <p class="text-[11px] text-slate-400 dark:text-slate-500">
                                        Dernières activités
                                    </p>
                                </div>
                                
                            </div>

                            <div class="max-h-80 overflow-y-auto">
                                

                                    <div class="flex items-start px-4 py-3 hover:bg-slate-50 dark:hover:bg-slate-800/70 cursor-pointer">
                                        <div class="mr-3">
                                            <div class="w-9 h-9 rounded-full bg-slate-100 dark:bg-slate-700 flex items-center justify-center text-xs font-semibold text-slate-600 dark:text-slate-100">
                                                {{ strtoupper(substr('P', 0, 2)) }}
                                            </div>
                                        </div>
                                    </div>
                            </div>

                            <div class="border-t border-slate-100 dark:border-slate-800 p-3">
                                <a href=""
                                   class="button button-primary w-full">
                                    View All Notifications
                                </a>
                            </div>
                        </div>
                    </div>

                </div>
            </div>
        </header>

        {{-- CONTENU : fond blanc + carte blanche --}}
        <main class="workspace-main flex-1 overflow-y-auto p-4 sm:p-8">
            <div class="main-card p-6 md:p-10 min-h-[50vh]">
                @yield('content')
            </div>
        </main>

        {{-- FOOTER blanc --}}
        <footer class="workspace-footer shrink-0 px-6 py-4 text-center text-xs">
            &copy; {{ date('Y') }}
            <a href="" target="_blank"
               class="text-primary hover:underline font-medium ml-1">
                travels agency jarjinia
            </a> — Tous droits réservés.
        </footer>
    </div>
</div>

{{-- PANEL PARAMÈTRES (settings) --}}
<div
    x-show="openSettings"
    x-cloak
    x-transition.opacity
    class="fixed inset-0 z-40 flex justify-end bg-slate-900/40 backdrop-blur-sm"
    @click.self="openSettings = false"
    @keydown.escape.window="openSettings = false"
>
    <div class="w-full max-w-sm bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700
                shadow-2xl shadow-slate-900/40 h-full md:h-auto md:my-8 md:mr-6 rounded-none md:rounded-3xl
                p-5 flex flex-col space-y-5">
        <div class="flex items-center justify-between">
            <div>
                <h2 class="text-base font-semibold text-slate-900 dark:text-slate-50">Personnalisation</h2>
                <p class="text-xs text-slate-500 dark:text-slate-400">
                    Ajustez l’apparence du tableau de bord.
                </p>
            </div>
            <button
                @click="openSettings = false"
                class="p-1.5 rounded-full hover:bg-slate-100 dark:hover:bg-slate-800"
            >
                <span class="material-symbols-rounded text-slate-500 dark:text-slate-300 text-[18px]">
                    close
                </span>
            </button>
        </div>

        {{-- MODE D'AFFICHAGE --}}
        <div class="space-y-2">
            <h3 class="text-xs font-semibold uppercase tracking-[0.16em] text-slate-500 dark:text-slate-400">
                Mode d’affichage
            </h3>
            <button
                @click="darkMode = !darkMode"
                class="w-full flex items-center justify-between px-3 py-2.5 rounded-2xl
                       border border-slate-200 dark:border-slate-700
                       bg-slate-50/80 dark:bg-slate-900/70 hover:border-primary text-xs"
            >
                <div class="flex items-center space-x-2">
                    <span class="material-symbols-rounded text-slate-600 dark:text-slate-100">
                        dark_mode
                    </span>
                    <span class="text-slate-700 dark:text-slate-100">
                        Basculer en <span x-text="darkMode ? 'mode clair' : 'mode sombre'"></span>
                    </span>
                </div>
                <span class="workspace-mode-track inline-flex h-4 w-8 items-center rounded-full"
                      :class="darkMode ? 'workspace-mode-on justify-end' : 'justify-start'">
                    <span class="w-3 h-3 rounded-full bg-white shadow"></span>
                </span>
            </button>
        </div>

        <div class="space-y-2">
            <h3 class="text-xs font-semibold uppercase tracking-[0.16em] text-slate-500 dark:text-slate-400">
                Administration
            </h3>
            @if (app()->environment('local', 'testing') || auth()->user()?->isSuperAdmin())
                <a href="{{ route('settings.users.index') }}"
                   class="flex w-full items-center justify-between rounded-2xl border border-slate-200 px-3 py-2.5 text-xs hover:border-primary dark:border-slate-700">
                    <span class="flex items-center gap-2">
                        <span class="material-symbols-rounded text-slate-600 dark:text-slate-100">manage_accounts</span>
                        <span class="text-slate-700 dark:text-slate-100">Utilisateurs &amp; droits</span>
                    </span>
                    <span class="material-symbols-rounded text-slate-400" aria-hidden="true">chevron_right</span>
                </a>
            @endif
        </div>

    </div>
</div>



       
    </div>
</div>

</body>
</html>
