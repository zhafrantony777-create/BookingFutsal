<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard BookingFutsal')</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">

    <style>
        :root {
            --bf-green-dark: #142D24;
            --bf-green-dark-hover: #1D3E32;
            --bf-lime: #8BCF45;
            --bf-lime-hover: #7AB839;
            --bf-bg-light: #F4F6F3;
            --bf-surface: #FFFFFF;
            --bf-text-dark: #252B29;
            --bf-text-muted: #5E6864;
            --bf-border: #E1E7DF;
        }

        body.bf-body {
            font-family: 'Plus Jakarta Sans', system-ui, -apple-system, 'Segoe UI', Roboto, sans-serif;
            background-color: var(--bf-bg-light);
            color: var(--bf-text-dark);
        }

        .bf-shell {
            min-height: 100vh;
        }

        .bf-sidebar {
            background-color: var(--bf-green-dark);
            color: #000000;
            border-right: 3px solid var(--bf-lime);
            width: 272px;
            flex-shrink: 0;
        }

        @media (min-width: 992px) {
            .bf-sidebar.offcanvas-lg {
                position: sticky;
                top: 0;
                height: 100vh;
                overflow-y: auto;
            }
        }

        .bf-brand {
            letter-spacing: 0.04em;
            color: var(--bf-surface);
            text-decoration: none;
        }

        .bf-brand:hover,
        .bf-brand:focus {
            color: var(--bf-surface);
        }

        .bf-sidebar .bf-brand,
        .bf-sidebar .bf-brand:hover,
        .bf-sidebar .bf-brand:focus {
            color: #000000;
        }

        .bf-brand-dot {
            color: var(--bf-lime);
        }

        .bf-sidebar-section-label {
            font-size: 0.7rem;
            letter-spacing: 0.08em;
            text-transform: uppercase;
            color: #000000;
            font-weight: 700;
        }

        .bf-sidebar-nav .nav-link,
        .bf-sidebar-nav ul .nav-link {
            color: #000000;
            font-weight: 500;
            font-size: 0.92rem;
            padding: 0.62rem 0.85rem;
            border-radius: 0.55rem;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 0.5rem;
            transition: background-color 0.15s ease, color 0.15s ease;
        }

        .bf-sidebar-nav .nav-link svg,
        .bf-sidebar-nav .nav-link i,
        .bf-sidebar-nav ul .nav-link svg,
        .bf-sidebar-nav ul .nav-link i {
            color: #000000;
        }

        .bf-sidebar-nav .nav-link:hover,
        .bf-sidebar-nav .nav-link:focus,
        .bf-sidebar-nav ul .nav-link:hover,
        .bf-sidebar-nav ul .nav-link:focus {
            color: #000000;
            background-color: rgba(20, 45, 36, 0.08);
        }

        .bf-sidebar-nav .nav-link:hover svg,
        .bf-sidebar-nav .nav-link:hover i,
        .bf-sidebar-nav .nav-link:focus svg,
        .bf-sidebar-nav .nav-link:focus i {
            color: #000000;
        }

        .bf-sidebar-nav .nav-link.active,
        .bf-sidebar-nav .nav-link.active:hover,
        .bf-sidebar-nav .nav-link.active:focus {
            background-color: var(--bf-lime);
            color: var(--bf-green-dark);
            font-weight: 700;
        }

        .bf-sidebar-nav .nav-link.active svg,
        .bf-sidebar-nav .nav-link.active i {
            color: var(--bf-green-dark);
        }

        .bf-sidebar-nav .nav-link.disabled,
        .bf-sidebar-nav .nav-link.disabled:hover,
        .bf-sidebar-nav .nav-link.disabled:focus {
            color: #000000;
            background-color: transparent;
            cursor: not-allowed;
        }

        .bf-sidebar-nav .nav-link.disabled svg,
        .bf-sidebar-nav .nav-link.disabled i {
            color: #000000;
        }

        .bf-menu-soon {
            font-size: 0.66rem;
            font-weight: 600;
            padding: 0.18rem 0.45rem;
            border-radius: 0.35rem;
            background-color: rgba(255, 255, 255, 0.08);
            color: rgba(255, 255, 255, 0.55);
        }

        .bf-topbar {
            background-color: var(--bf-surface);
            border-bottom: 1px solid var(--bf-border);
        }

        .bf-account-btn {
            background-color: var(--bf-bg-light);
            border: 1px solid var(--bf-border);
            color: var(--bf-text-dark);
            border-radius: 0.55rem;
            padding: 0.4rem 0.75rem;
            transition: border-color 0.15s ease, background-color 0.15s ease;
        }

        .bf-account-btn:hover,
        .bf-account-btn:focus,
        .bf-account-btn.show {
            background-color: #EBF0E8;
            border-color: var(--bf-green-dark);
            color: var(--bf-green-dark);
        }

        .bf-avatar-badge {
            width: 30px;
            height: 30px;
            border-radius: 0.45rem;
            background-color: var(--bf-green-dark);
            color: var(--bf-lime);
            font-weight: 700;
            font-size: 0.85rem;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }

        .bf-role-badge {
            background-color: rgba(139, 207, 69, 0.24);
            color: var(--bf-green-dark);
            border: 1px solid rgba(20, 45, 36, 0.16);
            font-weight: 700;
            font-size: 0.72rem;
            padding: 0.2rem 0.5rem;
            border-radius: 0.4rem;
        }

        .bf-role-badge-dark {
            background-color: rgba(139, 207, 69, 0.2);
            color: var(--bf-lime);
            border: 1px solid rgba(139, 207, 69, 0.35);
            font-weight: 700;
            font-size: 0.72rem;
            padding: 0.2rem 0.5rem;
            border-radius: 0.4rem;
        }

        .bf-dropdown-menu {
            border: 1px solid var(--bf-border);
            border-radius: 0.625rem;
            box-shadow: 0 10px 25px rgba(20, 45, 36, 0.12);
            padding: 0.5rem;
            min-width: 220px;
        }

        .bf-dropdown-menu .dropdown-item {
            border-radius: 0.4rem;
            padding: 0.5rem 0.75rem;
            font-weight: 500;
        }

        .bf-card {
            background-color: var(--bf-surface);
            border: 1px solid var(--bf-border);
            border-radius: 0.75rem;
        }

        .bf-footer {
            background-color: var(--bf-surface);
            color: var(--bf-text-muted);
            border-top: 1px solid var(--bf-border);
        }
    </style>

    @stack('styles')
</head>
<body class="bf-body">
    @php
        $staff = auth()->user();
        $isStaff = $staff && $staff->isStaff();
    @endphp

    @if ($isStaff)
        @php
            $initial = mb_strtoupper(mb_substr($staff->name, 0, 1));
            $staffRoleLabel = $staff->isAdmin() ? 'Admin' : 'Kasir';
            $headerDateLabel = \Illuminate\Support\Carbon::now(\App\Models\Booking::TIMEZONE)
                ->locale('id')
                ->translatedFormat('l, d F Y');

            if ($staff->isAdmin()) {
                $sidebarMenus = [
                    ['label' => 'Dashboard', 'route' => 'staff.dashboard', 'active' => request()->routeIs('staff.dashboard')],
                    ['label' => 'Manajemen Booking', 'route' => 'staff.bookings.index', 'active' => request()->routeIs('staff.bookings.index', 'staff.bookings.show')],
                    ['label' => 'Jadwal Lapangan', 'route' => 'staff.bookings.schedule', 'active' => request()->routeIs('staff.bookings.schedule')],
                    ['label' => 'Pembayaran', 'route' => 'staff.payments.index', 'active' => request()->routeIs('staff.payments.*')],
                    ['label' => 'Riwayat Transaksi', 'route' => 'staff.transactions.index', 'active' => request()->routeIs('staff.transactions.*')],
                    ['label' => 'Laporan Booking', 'route' => 'staff.reports.bookings', 'active' => request()->routeIs('staff.reports.bookings')],
                    ['label' => 'Laporan Pembayaran', 'route' => 'staff.reports.payments', 'active' => request()->routeIs('staff.reports.payments')],
                    ['label' => 'Laporan Pendapatan', 'route' => 'staff.reports.revenue', 'active' => request()->routeIs('staff.reports.revenue')],
                ];
            } else {
                $sidebarMenus = [
                    ['label' => 'Dashboard', 'route' => 'staff.dashboard', 'active' => request()->routeIs('staff.dashboard')],
                    ['label' => 'Manajemen Booking', 'route' => 'staff.bookings.index', 'active' => request()->routeIs('staff.bookings.index', 'staff.bookings.show')],
                    ['label' => 'Jadwal Lapangan', 'route' => 'staff.bookings.schedule', 'active' => request()->routeIs('staff.bookings.schedule')],
                    ['label' => 'Pembayaran', 'route' => 'staff.payments.index', 'active' => request()->routeIs('staff.payments.*')],
                    ['label' => 'Riwayat Transaksi', 'route' => 'staff.transactions.index', 'active' => request()->routeIs('staff.transactions.*')],
                    ['label' => 'Laporan Booking', 'route' => 'staff.reports.bookings', 'active' => request()->routeIs('staff.reports.bookings')],
                    ['label' => 'Laporan Pembayaran', 'route' => 'staff.reports.payments', 'active' => request()->routeIs('staff.reports.payments')],
                    ['label' => 'Laporan Pendapatan', 'route' => 'staff.reports.revenue', 'active' => request()->routeIs('staff.reports.revenue')],
                    ['label' => 'Walk-in Booking', 'route' => null, 'active' => false],
                ];
            }
        @endphp

        <div class="d-flex bf-shell">
            {{-- Sidebar Navigasi (Desktop sticky + Mobile Offcanvas) --}}
            <aside
                class="offcanvas-lg offcanvas-start bf-sidebar d-flex flex-column"
                tabindex="-1"
                id="staffSidebar"
                aria-labelledby="staffSidebarLabel"
            >
                <div class="p-3 p-lg-4 border-bottom border-white border-opacity-10 d-flex align-items-center justify-content-between">
                    <a class="bf-brand fw-bold d-inline-flex align-items-center gap-2 fs-5" href="{{ route('staff.dashboard') }}" id="staffSidebarLabel">
                        <span class="d-inline-flex align-items-center justify-content-center rounded-2 p-1" style="background-color: var(--bf-lime); color: var(--bf-green-dark);">
                            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="currentColor" viewBox="0 0 16 16" aria-hidden="true">
                                <path d="M8 15A7 7 0 1 1 8 1a7 7 0 0 1 0 14m0 1A8 8 0 1 0 8 0a8 8 0 0 0 0 16"/>
                                <path d="m8 4.43-2.61 1.9 1 3.07h3.22l1-3.07zm0-1.93 3.74 2.72L10.3 9.6H5.7L4.26 5.22z"/>
                            </svg>
                        </span>
                        <span>BOOKING<span class="bf-brand-dot">FUTSAL</span></span>
                    </a>

                    <button
                        type="button"
                        class="btn-close btn-close-white d-lg-none"
                        data-bs-dismiss="offcanvas"
                        data-bs-target="#staffSidebar"
                        aria-label="Tutup menu"
                    ></button>
                </div>

                <div class="p-3 flex-grow-1 d-flex flex-column">
                    <div class="px-2 mb-2 bf-sidebar-section-label">
                        Menu {{ $staffRoleLabel }}
                    </div>

                    <nav aria-label="Navigasi Utama Staf">
                        <ul class="nav flex-column gap-1 bf-sidebar-nav">
                            @foreach ($sidebarMenus as $menu)
                                <li class="nav-item">
                                    @if ($menu['route'] && \Illuminate\Support\Facades\Route::has($menu['route']))
                                        <a
                                            class="nav-link {{ $menu['active'] ? 'active' : '' }}"
                                            href="{{ route($menu['route']) }}"
                                            @if ($menu['active']) aria-current="page" @endif
                                        >
                                            <span>{{ $menu['label'] }}</span>
                                        </a>
                                    @else
                                        <span
                                            class="nav-link disabled"
                                            aria-disabled="true"
                                            title="Fitur {{ $menu['label'] }} akan tersedia pada tahap berikutnya"
                                        >
                                            <span>{{ $menu['label'] }}</span>
                                            <span class="bf-menu-soon">Segera</span>
                                        </span>
                                    @endif
                                </li>
                            @endforeach
                        </ul>
                    </nav>

                    <div class="mt-auto pt-4">
                        <div class="rounded-3 p-3" style="background-color: rgba(255, 255, 255, 0.06); border: 1px solid rgba(255, 255, 255, 0.1);">
                            <div class="d-flex align-items-center justify-content-between gap-2 mb-1">
                                <span class="small text-white-50">Masuk sebagai</span>
                                <span class="bf-role-badge-dark">{{ $staffRoleLabel }}</span>
                            </div>
                            <div class="fw-semibold text-white text-truncate mb-3">{{ $staff->name }}</div>
                            <form method="POST" action="{{ route('logout') }}" class="m-0">
                                @csrf
                                <button type="submit" class="btn btn-outline-light btn-sm w-100">
                                    Logout
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </aside>

            {{-- Konten Utama --}}
            <div class="flex-grow-1 d-flex flex-column min-w-0">
                <header class="bf-topbar sticky-top py-2 py-md-3">
                    <div class="container-fluid px-3 px-lg-4 d-flex align-items-center justify-content-between gap-3">
                        <div class="d-flex align-items-center gap-2 gap-md-3 min-w-0">
                            <button
                                class="btn btn-outline-secondary btn-sm d-lg-none d-inline-flex align-items-center justify-content-center"
                                type="button"
                                data-bs-toggle="offcanvas"
                                data-bs-target="#staffSidebar"
                                aria-controls="staffSidebar"
                                aria-label="Buka menu navigasi"
                            >
                                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="currentColor" viewBox="0 0 16 16" aria-hidden="true">
                                    <path fill-rule="evenodd" d="M2.5 12a.5.5 0 0 1 .5-.5h10a.5.5 0 0 1 0 1H3a.5.5 0 0 1-.5-.5m0-4a.5.5 0 0 1 .5-.5h10a.5.5 0 0 1 0 1H3a.5.5 0 0 1-.5-.5m0-4a.5.5 0 0 1 .5-.5h10a.5.5 0 0 1 0 1H3a.5.5 0 0 1-.5-.5"/>
                                </svg>
                            </button>

                            <div class="min-w-0">
                                <div class="fw-bold text-truncate" style="color: var(--bf-green-dark);">
                                    @yield('page-title', 'Dashboard Operasional')
                                </div>
                                <div class="small text-muted d-none d-sm-block">
                                    {{ $headerDateLabel }} &bull; WIB (Asia/Jakarta)
                                </div>
                            </div>
                        </div>

                        <div class="dropdown">
                            <button
                                class="btn bf-account-btn dropdown-toggle d-flex align-items-center gap-2"
                                type="button"
                                id="staffAccountDropdown"
                                data-bs-toggle="dropdown"
                                aria-expanded="false"
                            >
                                <span class="bf-avatar-badge">{{ $initial }}</span>
                                <span class="fw-semibold small d-none d-sm-inline">{{ $staff->name }}</span>
                                <span class="bf-role-badge">{{ $staffRoleLabel }}</span>
                            </button>

                            <ul class="dropdown-menu dropdown-menu-end bf-dropdown-menu mt-2" aria-labelledby="staffAccountDropdown">
                                <li class="px-2 py-1">
                                    <div class="small text-muted" style="font-size: 0.75rem;">Akun {{ $staffRoleLabel }}</div>
                                    <div class="fw-bold text-truncate" style="color: var(--bf-green-dark);">{{ $staff->name }}</div>
                                </li>
                                <li><hr class="dropdown-divider my-2"></li>
                                <li>
                                    <form method="POST" action="{{ route('logout') }}" class="m-0">
                                        @csrf
                                        <button type="submit" class="dropdown-item text-danger fw-semibold">
                                            Logout
                                        </button>
                                    </form>
                                </li>
                            </ul>
                        </div>
                    </div>
                </header>

                <main class="flex-grow-1 py-4">
                    <div class="container-fluid px-3 px-lg-4">
                        @yield('content')
                    </div>
                </main>

                <footer class="bf-footer py-3 mt-auto">
                    <div class="container-fluid px-3 px-lg-4 d-flex flex-column flex-sm-row align-items-center justify-content-between gap-2 small">
                        <span>&copy; {{ date('Y') }} BookingFutsal &mdash; Portal Staf ({{ $staffRoleLabel }})</span>
                        <span>Sistem Manajemen Operasional Lapangan Futsal</span>
                    </div>
                </footer>
            </div>
        </div>
    @else
        <main class="container py-5">
            @yield('content')
        </main>
    @endif

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
    @stack('scripts')
</body>
</html>
