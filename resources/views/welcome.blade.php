<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>BookingFutsal &mdash; Sistem Pemesanan Lapangan Futsal</title>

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

        body {
            font-family: 'Plus Jakarta Sans', system-ui, -apple-system, 'Segoe UI', Roboto, sans-serif;
            background-color: var(--bf-bg-light);
            color: var(--bf-text-dark);
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }

        .bf-navbar {
            background-color: var(--bf-green-dark);
            border-bottom: 3px solid var(--bf-lime);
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

        .bf-brand-dot {
            color: var(--bf-lime);
        }

        .bf-hero {
            background: linear-gradient(135deg, var(--bf-green-dark) 0%, #1D3E32 100%);
            color: #FFFFFF;
            border-radius: 1rem;
            border-bottom: 4px solid var(--bf-lime);
            position: relative;
            overflow: hidden;
        }

        .bf-btn-lime {
            background-color: var(--bf-lime);
            border-color: var(--bf-lime);
            color: var(--bf-green-dark);
            font-weight: 700;
        }

        .bf-btn-lime:hover,
        .bf-btn-lime:focus {
            background-color: var(--bf-lime-hover);
            border-color: var(--bf-lime-hover);
            color: var(--bf-green-dark);
        }

        .bf-card {
            background-color: var(--bf-surface);
            border: 1px solid var(--bf-border);
            border-radius: 0.875rem;
            transition: transform 0.15s ease, box-shadow 0.15s ease;
        }

        .bf-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 25px rgba(20, 45, 36, 0.08);
        }

        .bf-footer {
            background-color: var(--bf-surface);
            color: var(--bf-text-muted);
            border-top: 1px solid var(--bf-border);
            margin-top: auto;
        }
    </style>
</head>
<body>
    @php
        $user = auth()->user();
    @endphp

    {{-- Navbar --}}
    <nav class="navbar navbar-expand-lg bf-navbar py-3 sticky-top shadow-sm" aria-label="Navigasi Utama">
        <div class="container">
            <a class="bf-brand fw-bold fs-4 d-inline-flex align-items-center gap-2" href="{{ url('/') }}">
                <span class="d-inline-flex align-items-center justify-content-center rounded-2 p-1" style="background-color: var(--bf-lime); color: var(--bf-green-dark);">
                    <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" fill="currentColor" viewBox="0 0 16 16" aria-hidden="true">
                        <path d="M8 15A7 7 0 1 1 8 1a7 7 0 0 1 0 14m0 1A8 8 0 1 0 8 0a8 8 0 0 0 0 16"/>
                        <path d="m8 4.43-2.61 1.9 1 3.07h3.22l1-3.07zm0-1.93 3.74 2.72L10.3 9.6H5.7L4.26 5.22z"/>
                    </svg>
                </span>
                <span>BOOKING<span class="bf-brand-dot">FUTSAL</span></span>
            </a>

            <div class="ms-auto d-flex align-items-center gap-2">
                @auth
                    @if ($user->isStaff())
                        <a href="{{ route('staff.dashboard') }}" class="btn bf-btn-lime btn-sm px-3 py-2 fw-bold">
                            Dashboard Staf
                        </a>
                    @else
                        <a href="{{ route('customer.dashboard') }}" class="btn bf-btn-lime btn-sm px-3 py-2 fw-bold">
                            Dashboard Pelanggan
                        </a>
                    @endif
                    <form method="POST" action="{{ route('logout') }}" class="m-0">
                        @csrf
                        <button type="submit" class="btn btn-outline-light btn-sm px-3 py-2">
                            Logout
                        </button>
                    </form>
                @else
                    <a href="{{ route('login') }}" class="btn bf-btn-lime btn-sm px-4 py-2 fw-bold">
                        Login
                    </a>
                    @if (Route::has('register'))
                        <a href="{{ route('register') }}" class="btn btn-outline-light btn-sm px-3 py-2">
                            Register
                        </a>
                    @endif
                @endauth
            </div>
        </div>
    </nav>

    {{-- Konten Utama --}}
    <main class="container py-5 my-2">
        {{-- Hero Section --}}
        <section class="bf-hero p-4 p-md-5 mb-5 shadow">
            <div class="row align-items-center g-4">
                <div class="col-12 col-lg-7">
                    <span class="badge mb-3 px-3 py-2 fs-6" style="background-color: rgba(139, 207, 69, 0.2); color: var(--bf-lime); border: 1px solid rgba(139, 207, 69, 0.35);">
                        Sistem Informasi Pemesanan &amp; Pengelolaan Lapangan
                    </span>
                    <h1 class="display-5 fw-bold mb-3 text-white">
                        Main Futsal Jadi Lebih Mudah &amp; Cepat
                    </h1>
                    <p class="lead text-white-50 mb-4" style="line-height: 1.6;">
                        BookingFutsal menyediakan layanan pemesanan lapangan futsal secara online, pengecekan jadwal real-time, pembayaran DP/transfer aman, dan konfirmasi langsung oleh pengelola.
                    </p>
                    <div class="d-flex flex-wrap gap-3">
                        @auth
                            <a href="{{ $user->isStaff() ? route('staff.dashboard') : route('customer.dashboard') }}" class="btn bf-btn-lime btn-lg px-4 fw-bold">
                                Buka Dashboard Saya
                            </a>
                        @else
                            <a href="{{ route('login') }}" class="btn bf-btn-lime btn-lg px-4 fw-bold">
                                Login Sekarang
                            </a>
                            @if (Route::has('register'))
                                <a href="{{ route('register') }}" class="btn btn-outline-light btn-lg px-4 fw-semibold">
                                    Daftar Akun Baru
                                </a>
                            @endif
                        @endauth
                    </div>
                </div>
                <div class="col-12 col-lg-5 text-center">
                    <div class="rounded-4 p-4 text-start" style="background-color: rgba(20, 45, 36, 0.65); border: 1px solid rgba(139, 207, 69, 0.25);">
                        <h2 class="h5 fw-bold text-white mb-3">Keunggulan Layanan Kami</h2>
                        <ul class="list-unstyled mb-0 d-flex flex-column gap-2.5 small text-white-50">
                            <li class="d-flex align-items-center gap-2">
                                <span style="color: var(--bf-lime);">&#10003;</span> Cek ketersediaan jadwal anti bentrok
                            </li>
                            <li class="d-flex align-items-center gap-2">
                                <span style="color: var(--bf-lime);">&#10003;</span> Pilihan pembayaran DP &amp; pelunasan fleksibel
                            </li>
                            <li class="d-flex align-items-center gap-2">
                                <span style="color: var(--bf-lime);">&#10003;</span> Unggah bukti transfer privat &amp; aman
                            </li>
                            <li class="d-flex align-items-center gap-2">
                                <span style="color: var(--bf-lime);">&#10003;</span> Konfirmasi operasional cepat oleh staf
                            </li>
                        </ul>
                    </div>
                </div>
            </div>
        </section>

        {{-- Daftar Lapangan Tersedia --}}
        <section aria-labelledby="lapangan-tersedia-heading" class="mb-5">
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-4">
                <div>
                    <h2 id="lapangan-tersedia-heading" class="h3 fw-bold mb-1" style="color: var(--bf-green-dark);">
                        Pilihan Lapangan Futsal
                    </h2>
                    <p class="text-muted small mb-0">Lapangan berkualitas tinggi yang siap dipesan untuk pertandingan Anda.</p>
                </div>
            </div>

            @if (isset($courts) && $courts->isNotEmpty())
                <div class="row g-4">
                    @foreach ($courts as $court)
                        <div class="col-12 col-md-6">
                            <div class="bf-card p-4 h-100 d-flex flex-column">
                                <div class="d-flex align-items-start justify-content-between gap-2 mb-3">
                                    <h3 class="h4 fw-bold mb-0" style="color: var(--bf-green-dark);">
                                        {{ $court->name }}
                                    </h3>
                                    <span class="badge text-bg-success">Tersedia</span>
                                </div>

                                <p class="text-muted small mb-3 flex-grow-1">
                                    {{ $court->description ?: 'Lapangan futsal berkualitas standar turnamen dengan pencahayaan dan lantai terbaik.' }}
                                </p>

                                <div class="pt-3 border-top d-flex align-items-center justify-content-between gap-2 mt-auto">
                                    <div>
                                        <div class="small text-muted">Tarif Sewa</div>
                                        <div class="fw-bold fs-5" style="color: var(--bf-green-dark);">
                                            Rp {{ number_format((int) $court->price_per_hour, 0, ',', '.') }} <span class="small fw-normal text-muted">/ jam</span>
                                        </div>
                                    </div>

                                    @auth
                                        @if (! $user->isStaff())
                                            <a href="{{ route('customer.courts.show', $court) }}" class="btn bf-btn-lime btn-sm px-3 fw-bold">
                                                Lihat &amp; Pesan
                                            </a>
                                        @else
                                            <a href="{{ route('staff.bookings.schedule') }}" class="btn btn-outline-secondary btn-sm px-3">
                                                Lihat Jadwal
                                            </a>
                                        @endif
                                    @else
                                        <a href="{{ route('login') }}" class="btn bf-btn-lime btn-sm px-3 fw-bold">
                                            Login untuk Pesan
                                        </a>
                                    @endauth
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            @else
                <div class="bf-card p-5 text-center">
                    <p class="text-muted mb-0">Belum ada data lapangan yang aktif atau sistem sedang dalam pemeliharaan.</p>
                </div>
            @endif
        </section>
    </main>

    {{-- Footer --}}
    <footer class="bf-footer py-4">
        <div class="container text-center text-md-start d-flex flex-column flex-md-row align-items-center justify-content-between gap-3 small">
            <div>
                &copy; {{ date('Y') }} <strong>BookingFutsal</strong> &mdash; Sistem Informasi Pemesanan Lapangan Futsal.
            </div>
            <div class="text-muted">
                Dibuat untuk pengelolaan pemesanan dan operasional futsal yang profesional.
            </div>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
</body>
</html>
