@extends('layouts.customer')

@section('title', ($court['name'] ?? 'Detail Lapangan') . ' - Detail Lapangan - BookingFutsal')

@push('styles')
<style>
    .bf-detail-media {
        width: 100%;
        height: 360px;
        object-fit: cover;
        display: block;
        background-color: #E7ECE5;
    }

    .bf-detail-fallback {
        width: 100%;
        height: 360px;
        background: linear-gradient(135deg, #17352A 0%, var(--bf-green-dark) 100%);
        color: var(--bf-lime);
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        gap: 0.75rem;
        padding: 1.5rem;
        text-align: center;
    }

    .bf-badge-active {
        background-color: var(--bf-lime);
        color: var(--bf-green-dark);
        font-weight: 700;
    }

    .bf-price-box {
        background-color: var(--bf-bg-light);
        border: 1px solid var(--bf-border);
        border-radius: 0.75rem;
    }

    .bf-price-highlight {
        color: var(--bf-green-dark);
        font-size: 1.65rem;
        font-weight: 800;
        font-variant-numeric: tabular-nums;
    }

    .bf-facility-pill {
        background-color: var(--bf-bg-light);
        border: 1px solid var(--bf-border);
        color: var(--bf-text-dark);
        border-radius: 0.5rem;
        padding: 0.45rem 0.75rem;
        font-size: 0.875rem;
        font-weight: 500;
        display: inline-flex;
        align-items: center;
        gap: 0.4rem;
    }

    .bf-btn-lime {
        background-color: var(--bf-lime);
        border-color: var(--bf-lime);
        color: var(--bf-green-dark);
        font-weight: 700;
        border-radius: 0.65rem;
        padding: 0.75rem 1.25rem;
        transition: background-color 0.15s ease, border-color 0.15s ease;
    }

    .bf-btn-lime:hover,
    .bf-btn-lime:focus {
        background-color: var(--bf-lime-hover);
        border-color: var(--bf-lime-hover);
        color: var(--bf-green-dark);
    }

    .bf-btn-dark-outline {
        border: 1.5px solid #142D24;
        color: #142D24;
        background-color: transparent;
        font-weight: 600;
        border-radius: 0.65rem;
        padding: 0.65rem 1.15rem;
        transition: background-color 0.15s ease, color 0.15s ease;
    }

    .bf-btn-dark-outline:hover,
    .bf-btn-dark-outline:focus {
        background-color: #142D24;
        color: #FFFFFF;
    }

    @media (max-width: 767.98px) {
        .bf-detail-media,
        .bf-detail-fallback {
            height: 240px;
        }
    }
</style>
@endpush

@section('content')
<div class="mb-3">
    <a href="{{ route('customer.courts.index') }}" class="text-decoration-none fw-semibold small d-inline-flex align-items-center gap-1" style="color: var(--bf-green-dark);">
        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" viewBox="0 0 16 16" aria-hidden="true">
            <path fill-rule="evenodd" d="M15 8a.5.5 0 0 0-.5-.5H2.707l3.147-3.146a.5.5 0 1 0-.708-.708l-4 4a.5.5 0 0 0 0 .708l4 4a.5.5 0 0 0 .708-.708L2.707 8.5H14.5A.5.5 0 0 0 15 8"/>
        </svg>
        <span>Kembali ke Daftar Lapangan</span>
    </a>
</div>

@if (session('error'))
    <div class="alert alert-warning border-0 shadow-sm mb-4" role="alert">
        {{ session('error') }}
    </div>
@endif

<div class="row g-4">
    <div class="col-12 col-lg-8">
        <div class="bf-card shadow-sm overflow-hidden">
            @if (! empty($court['image_url']))
                <img
                    src="{{ $court['image_url'] }}"
                    alt="{{ $court['name'] }}"
                    class="bf-detail-media"
                    onerror="this.classList.add('d-none'); this.nextElementSibling.classList.remove('d-none');"
                >
                <div class="bf-detail-fallback d-none" aria-hidden="true">
                    <svg xmlns="http://www.w3.org/2000/svg" width="88" height="60" viewBox="0 0 64 44" fill="none">
                        <rect x="2" y="2" width="60" height="40" rx="4" stroke="currentColor" stroke-width="2.2"/>
                        <line x1="32" y1="2" x2="32" y2="42" stroke="currentColor" stroke-width="2"/>
                        <circle cx="32" cy="22" r="7" stroke="currentColor" stroke-width="2"/>
                        <rect x="2" y="12" width="9" height="20" stroke="currentColor" stroke-width="2"/>
                        <rect x="53" y="12" width="9" height="20" stroke="currentColor" stroke-width="2"/>
                    </svg>
                    <span class="fw-semibold text-white-50">{{ $court['name'] }}</span>
                </div>
            @else
                <div class="bf-detail-fallback" aria-hidden="true">
                    <svg xmlns="http://www.w3.org/2000/svg" width="88" height="60" viewBox="0 0 64 44" fill="none">
                        <rect x="2" y="2" width="60" height="40" rx="4" stroke="currentColor" stroke-width="2.2"/>
                        <line x1="32" y1="2" x2="32" y2="42" stroke="currentColor" stroke-width="2"/>
                        <circle cx="32" cy="22" r="7" stroke="currentColor" stroke-width="2"/>
                        <rect x="2" y="12" width="9" height="20" stroke="currentColor" stroke-width="2"/>
                        <rect x="53" y="12" width="9" height="20" stroke="currentColor" stroke-width="2"/>
                    </svg>
                    <span class="fw-semibold text-white-50">{{ $court['name'] }}</span>
                </div>
            @endif

            <div class="p-4">
                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                    <h1 class="h3 fw-bold mb-0" style="color: var(--bf-green-dark);">{{ $court['name'] }}</h1>
                    <span class="badge {{ $court['status_badge_class'] }} px-3 py-2">
                        {{ $court['status_label'] }}
                    </span>
                </div>

                @if (! empty($court['description']))
                    <h2 class="h6 fw-bold text-uppercase text-muted mb-2" style="letter-spacing: 0.04em;">Deskripsi Lapangan</h2>
                    <p class="mb-0" style="line-height: 1.7; color: var(--bf-text-dark);">
                        {{ $court['description'] }}
                    </p>
                @else
                    <h2 class="h6 fw-bold text-uppercase text-muted mb-2" style="letter-spacing: 0.04em;">Deskripsi Lapangan</h2>
                    <p class="text-muted mb-0">
                        Belum ada deskripsi tambahan untuk lapangan ini.
                    </p>
                @endif

                @if (! empty($court['facilities']))
                    <hr class="my-4">
                    <h2 class="h6 fw-bold text-uppercase text-muted mb-3" style="letter-spacing: 0.04em;">Fasilitas</h2>
                    <div class="d-flex flex-wrap gap-2">
                        @foreach ($court['facilities'] as $facility)
                            <span class="bf-facility-pill">
                                <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" fill="#142D24" viewBox="0 0 16 16" aria-hidden="true">
                                    <path d="M13.854 3.646a.5.5 0 0 1 0 .708l-7 7a.5.5 0 0 1-.708 0l-3.5-3.5a.5.5 0 1 1 .708-.708L6.5 10.293l6.646-6.647a.5.5 0 0 1 .708 0"/>
                                </svg>
                                <span>{{ $facility }}</span>
                            </span>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>
    </div>

    <div class="col-12 col-lg-4">
        <div class="bf-card shadow-sm p-4">
            <div class="bf-price-box p-3 mb-4">
                <div class="small text-muted mb-1">Harga Sewa Lapangan</div>
                <div class="bf-price-highlight">
                    @if ($court['price_per_hour'] !== null)
                        Rp {{ number_format($court['price_per_hour'], 0, ',', '.') }}
                        <span class="fs-6 fw-normal text-muted">/ jam</span>
                    @else
                        -
                    @endif
                </div>
            </div>

            <div class="d-flex align-items-center justify-content-between small mb-4 pb-3 border-bottom">
                <span class="text-muted">Status Ketersediaan</span>
                <span class="badge {{ $court['status_badge_class'] }}">{{ $court['status_label'] }}</span>
            </div>

            @if (! empty($court['is_bookable']) && ! empty($bookingCreateUrl))
                <a href="{{ $bookingCreateUrl }}" class="btn bf-btn-lime w-100">
                    Pesan Lapangan
                </a>
            @else
                <button type="button" class="btn btn-secondary w-100" disabled aria-disabled="true">
                    Pesan Lapangan Tidak Tersedia
                </button>
                <p class="small text-muted mt-3 mb-0">
                    @if (($court['status_key'] ?? '') === 'maintenance')
                        Lapangan ini sedang dalam perawatan dan sementara tidak dapat dipesan.
                    @elseif (empty($court['is_bookable']))
                        Lapangan ini sedang tidak aktif dan sementara tidak dapat dipesan.
                    @else
                        Pemesanan lapangan sedang tidak tersedia saat ini.
                    @endif
                </p>
            @endif

            <a href="{{ route('customer.courts.index') }}" class="btn bf-btn-dark-outline w-100 mt-3">
                Lihat Lapangan Lain
            </a>
        </div>
    </div>
</div>
@endsection
