@if (auth()->check() && auth()->user()->isCustomer())
    @php
        $customer = auth()->user();
        $initial = mb_strtoupper(mb_substr($customer->name, 0, 1));
    @endphp

    <nav class="navbar navbar-expand-lg navbar-dark bf-navbar sticky-top" aria-label="Navigasi Pelanggan">
        <div class="container">
            <a class="navbar-brand bf-brand fw-bold d-inline-flex align-items-center gap-2" href="{{ route('customer.dashboard') }}">
                <span class="d-inline-flex align-items-center justify-content-center rounded-2 p-1" style="background-color: var(--bf-lime); color: var(--bf-green-dark);">
                    <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="currentColor" viewBox="0 0 16 16" aria-hidden="true">
                        <path d="M8 15A7 7 0 1 1 8 1a7 7 0 0 1 0 14m0 1A8 8 0 1 0 8 0a8 8 0 0 0 0 16"/>
                        <path d="m8 4.43-2.61 1.9 1 3.07h3.22l1-3.07zm0-1.93 3.74 2.72L10.3 9.6H5.7L4.26 5.22z"/>
                    </svg>
                </span>
                <span>BOOKING<span class="bf-brand-dot">FUTSAL</span></span>
            </a>

            <button
                class="navbar-toggler border-0 shadow-none"
                type="button"
                data-bs-toggle="collapse"
                data-bs-target="#customerNavbar"
                aria-controls="customerNavbar"
                aria-expanded="false"
                aria-label="Toggle navigasi"
            >
                <span class="navbar-toggler-icon"></span>
            </button>

            <div class="collapse navbar-collapse" id="customerNavbar">
                <ul class="navbar-nav me-auto mb-2 mb-lg-0 ms-lg-4 gap-lg-1">
                    <li class="nav-item">
                        <a
                            class="nav-link {{ request()->routeIs('customer.dashboard') ? 'active' : '' }}"
                            href="{{ route('customer.dashboard') }}"
                            @if (request()->routeIs('customer.dashboard')) aria-current="page" @endif
                        >
                            Beranda
                        </a>
                    </li>
                    <li class="nav-item">
                        <a
                            class="nav-link {{ request()->routeIs('customer.courts.*') ? 'active' : '' }}"
                            href="{{ route('customer.courts.index') }}"
                            @if (request()->routeIs('customer.courts.*')) aria-current="page" @endif
                        >
                            Lapangan
                        </a>
                    </li>
                    <li class="nav-item">
                        <a
                            class="nav-link {{ request()->routeIs('customer.bookings.*') ? 'active' : '' }}"
                            href="{{ route('customer.bookings.index') }}"
                            @if (request()->routeIs('customer.bookings.*')) aria-current="page" @endif
                        >
                            Pesanan
                        </a>
                    </li>
                    <li class="nav-item">
                        <a
                            class="nav-link {{ request()->is('customer/riwayat*', 'customer/history*') ? 'active' : '' }}"
                            href="#riwayat"
                            title="Halaman Riwayat akan tersedia pada tahap berikutnya"
                        >
                            Riwayat
                        </a>
                    </li>
                </ul>

                <div class="d-flex align-items-center bf-account-wrapper">
                    <div class="dropdown">
                        <button
                            class="btn bf-account-btn dropdown-toggle d-flex align-items-center justify-content-between justify-content-lg-start gap-2"
                            type="button"
                            id="customerAccountDropdown"
                            data-bs-toggle="dropdown"
                            aria-expanded="false"
                        >
                            <span class="d-inline-flex align-items-center gap-2">
                                <span class="bf-avatar-badge">{{ $initial }}</span>
                                <span class="fw-semibold small">{{ $customer->name }}</span>
                            </span>
                        </button>

                        <ul class="dropdown-menu dropdown-menu-end bf-dropdown-menu mt-2" aria-labelledby="customerAccountDropdown">
                            <li class="px-2 py-1">
                                <div class="small text-muted" style="font-size: 0.75rem;">Akun Pelanggan</div>
                                <div class="fw-bold text-truncate" style="color: var(--bf-green-dark);">{{ $customer->name }}</div>
                            </li>
                            <li><hr class="dropdown-divider my-2"></li>
                            <li>
                                <a
                                    class="dropdown-item {{ request()->is('customer/profil*', 'customer/profile*') ? 'active' : '' }}"
                                    href="#profil"
                                    title="Halaman Profil akan tersedia pada tahap berikutnya"
                                >
                                    Profil
                                </a>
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
            </div>
        </div>
    </nav>
@endif
