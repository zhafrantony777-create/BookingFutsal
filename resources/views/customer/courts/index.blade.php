@extends('layouts.customer')

@section('title', 'Daftar Lapangan - BookingFutsal')

@push('styles')
<style>
    .bf-page-hero {
        background: linear-gradient(135deg, var(--bf-green-dark) 0%, #1D3E32 100%);
        border-radius: 0.875rem;
        color: var(--bf-surface);
        position: relative;
        overflow: hidden;
    }

    .bf-page-hero-accent {
        position: absolute;
        top: -45px;
        right: -45px;
        width: 210px;
        height: 210px;
        border-radius: 50%;
        background: radial-gradient(circle, rgba(139, 207, 69, 0.22) 0%, rgba(139, 207, 69, 0) 70%);
        pointer-events: none;
    }

    .bf-court-card {
        background-color: var(--bf-surface);
        border: 1px solid var(--bf-border);
        border-radius: 0.75rem;
        overflow: hidden;
        height: 100%;
        display: flex;
        flex-direction: column;
        transition: border-color 0.15s ease, box-shadow 0.15s ease;
    }

    .bf-court-card:hover {
        border-color: rgba(20, 45, 36, 0.28);
        box-shadow: 0 10px 24px rgba(20, 45, 36, 0.08);
    }

    .bf-court-media {
        height: 195px;
        width: 100%;
        object-fit: cover;
        display: block;
        background-color: #E7ECE5;
    }

    .bf-court-fallback {
        height: 195px;
        width: 100%;
        background: linear-gradient(135deg, #17352A 0%, var(--bf-green-dark) 100%);
        color: var(--bf-lime);
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        gap: 0.5rem;
        padding: 1rem;
        text-align: center;
    }

    .bf-badge-active {
        background-color: var(--bf-lime);
        color: var(--bf-green-dark);
        font-weight: 700;
    }

    .bf-price-tag {
        color: var(--bf-green-dark);
        font-weight: 800;
        font-size: 1.15rem;
        font-variant-numeric: tabular-nums;
    }

    .bf-btn-lime {
        background-color: var(--bf-lime);
        border-color: var(--bf-lime);
        color: var(--bf-green-dark);
        font-weight: 700;
        border-radius: 0.55rem;
    }

    .bf-btn-lime:hover,
    .bf-btn-lime:focus {
        background-color: var(--bf-lime-hover);
        border-color: var(--bf-lime-hover);
        color: var(--bf-green-dark);
    }

    .bf-btn-dark-outline {
        border: 1px solid var(--bf-green-dark);
        color: var(--bf-green-dark);
        background-color: transparent;
        font-weight: 600;
        border-radius: 0.55rem;
    }

    .bf-btn-dark-outline:hover,
    .bf-btn-dark-outline:focus {
        background-color: var(--bf-green-dark);
        color: var(--bf-surface);
    }

    .bf-empty-state {
        padding: 2.75rem 1.25rem;
        text-align: center;
    }
</style>
@endpush

@section('content')
<section class="bf-page-hero p-4 p-md-5 mb-4 shadow-sm">
    <div class="bf-page-hero-accent" aria-hidden="true"></div>
    <div class="row align-items-center g-3 position-relative">
        <div class="col-12 col-lg-8">
            <span class="badge rounded-2 mb-2 px-3 py-2" style="background-color: rgba(139, 207, 69, 0.16); color: var(--bf-lime); border: 1px solid rgba(139, 207, 69, 0.35);">
                Arena Futsal
            </span>
            <h1 class="h2 fw-bold text-white mb-2">Daftar Lapangan</h1>
            <p class="text-white-50 mb-0" style="max-width: 56ch;">
                Pilih lapangan futsal sesuai kebutuhan tim Anda. Periksa harga sewa per jam, status ketersediaan, dan detail fasilitas sebelum memesan.
            </p>
        </div>

        <div class="col-12 col-lg-4 text-lg-end">
            <a href="{{ route('customer.dashboard') }}" class="btn btn-outline-light btn-sm px-3 py-2">
                Kembali ke Beranda
            </a>
        </div>
    </div>
</section>

@if ($courts->isNotEmpty())
    <div class="row g-3 g-md-4">
        @foreach ($courts as $court)
            <div class="col-12 col-md-6 col-lg-4">
                <article class="bf-court-card shadow-sm">
                    @if ($court['image_url'])
                        <img
                            src="{{ $court['image_url'] }}"
                            alt="{{ $court['name'] }}"
                            class="bf-court-media"
                            onerror="this.classList.add('d-none'); this.nextElementSibling.classList.remove('d-none');"
                        >
                        <div class="bf-court-fallback d-none" aria-hidden="true">
                            <svg xmlns="http://www.w3.org/2000/svg" width="64" height="44" viewBox="0 0 64 44" fill="none">
                                <rect x="2" y="2" width="60" height="40" rx="4" stroke="currentColor" stroke-width="2.2"/>
                                <line x1="32" y1="2" x2="32" y2="42" stroke="currentColor" stroke-width="2"/>
                                <circle cx="32" cy="22" r="7" stroke="currentColor" stroke-width="2"/>
                                <rect x="2" y="12" width="9" height="20" stroke="currentColor" stroke-width="2"/>
                                <rect x="53" y="12" width="9" height="20" stroke="currentColor" stroke-width="2"/>
                            </svg>
                            <span class="small fw-semibold text-white-50">{{ $court['name'] }}</span>
                        </div>
                    @else
                        <div class="bf-court-fallback" aria-hidden="true">
                            <svg xmlns="http://www.w3.org/2000/svg" width="64" height="44" viewBox="0 0 64 44" fill="none">
                                <rect x="2" y="2" width="60" height="40" rx="4" stroke="currentColor" stroke-width="2.2"/>
                                <line x1="32" y1="2" x2="32" y2="42" stroke="currentColor" stroke-width="2"/>
                                <circle cx="32" cy="22" r="7" stroke="currentColor" stroke-width="2"/>
                                <rect x="2" y="12" width="9" height="20" stroke="currentColor" stroke-width="2"/>
                                <rect x="53" y="12" width="9" height="20" stroke="currentColor" stroke-width="2"/>
                            </svg>
                            <span class="small fw-semibold text-white-50">{{ $court['name'] }}</span>
                        </div>
                    @endif

                    <div class="p-3 p-md-4 d-flex flex-column flex-grow-1">
                        <div class="d-flex align-items-start justify-content-between gap-2 mb-2">
                            <h2 class="h5 fw-bold mb-0" style="color: var(--bf-green-dark);">{{ $court['name'] }}</h2>
                            <span class="badge {{ $court['status_badge_class'] }} flex-shrink-0">
                                {{ $court['status_label'] }}
                            </span>
                        </div>

                        <p class="text-muted small mb-3 flex-grow-1">
                            {{ $court['description'] ? \Illuminate\Support\Str::limit($court['description'], 110) : 'Informasi detail lapangan tersedia pada halaman detail.' }}
                        </p>

                        <div class="pt-3 border-top d-flex align-items-center justify-content-between gap-2 mb-3">
                            <span class="small text-muted">Harga per jam</span>
                            <span class="bf-price-tag">
                                @if ($court['price_per_hour'] !== null)
                                    Rp {{ number_format($court['price_per_hour'], 0, ',', '.') }}
                                @else
                                    -
                                @endif
                            </span>
                        </div>

                        <a
                            href="{{ route('customer.courts.show', $court['id']) }}"
                            class="btn {{ $court['is_bookable'] ? 'bf-btn-lime' : 'bf-btn-dark-outline' }} w-100"
                        >
                            Lihat Detail
                        </a>
                    </div>
                </article>
            </div>
        @endforeach
    </div>
@else
    <div class="bf-card shadow-sm bf-empty-state">
        <div class="mx-auto mb-3 rounded-3 d-inline-flex align-items-center justify-content-center" style="width: 56px; height: 56px; background-color: var(--bf-bg-light); color: var(--bf-green-dark);" aria-hidden="true">
            <svg xmlns="http://www.w3.org/2000/svg" width="28" height="28" viewBox="0 0 64 44" fill="none">
                <rect x="2" y="2" width="60" height="40" rx="4" stroke="currentColor" stroke-width="3"/>
                <line x1="32" y1="2" x2="32" y2="42" stroke="currentColor" stroke-width="2.5"/>
                <circle cx="32" cy="22" r="7" stroke="currentColor" stroke-width="2.5"/>
            </svg>
        </div>
        <h2 class="h5 fw-bold mb-1" style="color: var(--bf-green-dark);">Belum ada data lapangan</h2>
        <p class="text-muted small mb-3">
            @if ($hasCourtsDataSource)
                Saat ini belum ada lapangan futsal yang terdaftar di sistem.
            @else
                Data lapangan belum tersedia saat ini dan akan muncul setelah modul lapangan dikonfigurasi.
            @endif
        </p>
        <a href="{{ route('customer.dashboard') }}" class="btn bf-btn-dark-outline btn-sm px-3">
            Kembali ke Beranda
        </a>
    </div>
@endif
@endsection
