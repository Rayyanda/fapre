@php
    $authUser = auth()->user();
    $initials = \Illuminate\Support\Str::upper(
        \Illuminate\Support\Str::of($authUser->name)
            ->explode(' ')
            ->filter()
            ->take(2)
            ->map(fn($w) => mb_substr($w, 0, 1))
            ->implode(''),
    );
@endphp
<!doctype html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Beranda') - {{ config('app.name') }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap"
        rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="{{ asset('css/theme.css') }}?v={{ filemtime(public_path('css/theme.css')) }}" rel="stylesheet">
    @stack('styles')
</head>

<body>

    {{-- Top bar (mobile) --}}
    <nav class="navbar topbar navbar-dark d-lg-none px-3 sticky-top">
        <div class="brand">
            <div class="brand-logo" style="width:34px;height:34px;font-size:1rem;border-radius:10px"><i
                    class="bi bi-folder2-open"></i></div>
            <span class="brand-name">{{ config('app.name') }}</span>
        </div>
        <button class="btn btn-outline-light border-0" type="button" data-bs-toggle="offcanvas"
            data-bs-target="#sidebar" aria-label="Menu">
            <i class="bi bi-list fs-3"></i>
        </button>
    </nav>

    <div class="d-lg-flex min-vh-100">

        {{-- Sidebar --}}
        <div class="offcanvas-lg offcanvas-start sidebar flex-shrink-0 text-white" tabindex="-1" id="sidebar"
            style="width:264px">
            <div class="offcanvas-header">
                <div class="brand">
                    <div class="brand-logo"><i class="bi bi-folder2-open"></i></div>
                    <div class="brand-name">{{ config('app.name') }}</div>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="offcanvas"
                    data-bs-target="#sidebar"></button>
            </div>

            <div class="offcanvas-body d-flex flex-column p-3 w-100">
                <div class="brand d-none d-lg-flex px-2 pt-2 pb-1">
                    <div class="brand-logo"><i class="bi bi-folder2-open"></i></div>
                    <div>
                        <div class="brand-name fs-5">{{ config('app.name') }}</div>
                        <div class="brand-sub">Manajemen berkas fakultas</div>
                    </div>
                </div>

                <div class="side-label">Menu</div>
                <ul class="nav flex-column gap-1">
                    <li><a href="{{ route('my-kpis.index') }}"
                            class="nav-link {{ request()->routeIs('my-kpis.*') ? 'active' : '' }}"><i
                                class="bi bi-check2-square"></i> Tugas Saya</a></li>
                    <li><a href="{{ route('calendar.index') }}"
                            class="nav-link {{ request()->routeIs('calendar.*') ? 'active' : '' }}"><i
                                class="bi bi-calendar3"></i> Kalender</a></li>
                    <li><a href="{{ route('files.index') }}"
                            class="nav-link {{ request()->routeIs('files.*') ? 'active' : '' }}"><i
                                class="bi bi-folder2-open"></i> File</a></li>
                </ul>

                @canany(['kpi.manage', 'kpi.view.all', 'kpi.view.unit', 'academic.manage', 'unit.manage', 'user.manage',
                    'user.manage.unit'])
                    <div class="side-label">Administrasi</div>
                    <ul class="nav flex-column gap-1">
                        @canany(['kpi.manage', 'kpi.view.all', 'kpi.view.unit'])
                            <li><a href="{{ route('kpis.index') }}"
                                    class="nav-link {{ request()->routeIs('kpis.*') ? 'active' : '' }}"><i
                                        class="bi bi-bar-chart-line"></i> Pantau KPI</a></li>
                        @endcanany
                        @can('academic.manage')
                            <li><a href="{{ route('years.index') }}"
                                    class="nav-link {{ request()->routeIs('years.*') ? 'active' : '' }}"><i
                                        class="bi bi-mortarboard"></i> Tahun Ajaran</a></li>
                        @endcan
                        @can('unit.manage')
                            <li><a href="{{ route('units.index') }}"
                                    class="nav-link {{ request()->routeIs('units.*') ? 'active' : '' }}"><i
                                        class="bi bi-diagram-3"></i> Unit</a></li>
                        @endcan
                        @canany(['user.manage', 'user.manage.unit'])
                            <li><a href="{{ route('users.index') }}"
                                    class="nav-link {{ request()->routeIs('users.*') ? 'active' : '' }}"><i
                                        class="bi bi-people"></i> User</a></li>
                        @endcanany
                    </ul>
                @endcanany

                <div class="mt-auto pt-4">
                    <div class="user-card mb-2">
                        <div class="avatar">{{ $initials }}</div>
                        <div class="overflow-hidden">
                            <div class="user-name text-truncate">{{ $authUser->name }}</div>
                            <div class="user-role text-truncate">
                                {{ str_replace('_', ' ', $authUser->getRoleNames()->first() ?? 'user') }}</div>
                        </div>
                    </div>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button class="btn btn-logout"><i class="bi bi-box-arrow-right me-1"></i> Keluar</button>
                    </form>
                </div>
            </div>
        </div>

        {{-- Konten --}}
        <main class="flex-grow-1" style="min-width:0">
            @yield('content')
        </main>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    @stack('scripts')
</body>

</html>
