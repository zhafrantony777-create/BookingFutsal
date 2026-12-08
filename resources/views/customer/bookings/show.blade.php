@extends('layouts.customer')

@section('title', 'Detail Pesanan ' . ($booking->booking_code ?? '') . ' - BookingFutsal')

@php
    $startJakarta = $booking->start_at->copy()->timezone(\App\Models\Booking::TIMEZONE);
    $endJakarta = $booking->end_at->copy()->timezone(\App\Models\Booking::TIMEZONE);
    $expiresJakarta = $booking->payment_expires_at?->copy()->timezone(\App\Models\Booking::TIMEZONE);
    $effectiveExpiryMinutes = $expiryMinutes ?? \App\Models\AppSetting::paymentExpiryMinutes();
    $currentServerNowIso = $serverNowIso ?? \Illuminate\Support\Carbon::now(\App\Models\Booking::TIMEZONE)->toIso8601String();

    $effectiveRemainingAmount = $remainingAmount ?? $booking->computedRemainingAmount();
    $effectiveVerifiedPaidAmount = $verifiedPaidAmount ?? $booking->verifiedPaidAmount();
    $effectiveCanRequestCancellation = $canRequestCancellation ?? $booking->canRequestCancellation();
    $effectiveHasBookingStarted = $hasBookingStarted ?? ($booking->start_at !== null && $booking->start_at->lessThanOrEqualTo(\Illuminate\Support\Carbon::now(\App\Models\Booking::TIMEZONE)));
    $cancellationHasErrors = $errors->has('cancellation_reason') || $errors->has('cancellation');

    $isInitialPayment = $booking->status === \App\Models\Booking::STATUS_PENDING_PAYMENT;
    $isRemainingPayment = $booking->status === \App\Models\Booking::STATUS_DP_PAID;

    $defaultPaymentType = $isRemainingPayment
        ? \App\Models\Payment::TYPE_REMAINING
        : old('payment_type', \App\Models\Payment::TYPE_DP);

    if ($isInitialPayment && ! in_array($defaultPaymentType, [\App\Models\Payment::TYPE_DP, \App\Models\Payment::TYPE_FULL], true)) {
        $defaultPaymentType = \App\Models\Payment::TYPE_DP;
    }

    $hasActiveBanks = $activeBankAccounts->isNotEmpty();
    $defaultPaymentMethod = old(
        'payment_method',
        $hasActiveBanks ? \App\Models\Payment::METHOD_BANK_TRANSFER : \App\Models\Payment::METHOD_CASH
    );

    if (! in_array($defaultPaymentMethod, [\App\Models\Payment::METHOD_BANK_TRANSFER, \App\Models\Payment::METHOD_CASH], true)) {
        $defaultPaymentMethod = $hasActiveBanks ? \App\Models\Payment::METHOD_BANK_TRANSFER : \App\Models\Payment::METHOD_CASH;
    }

    $defaultBankId = old('bank_account_id', $activeBankAccounts->first()?->id);
@endphp

@push('styles')
<style>
    .bf-btn-lime {
        background-color: var(--bf-lime);
        border-color: var(--bf-lime);
        color: var(--bf-green-dark);
        font-weight: 700;
        border-radius: 10px;
        padding: 0.65rem 1.2rem;
    }

    .bf-btn-lime:hover,
    .bf-btn-lime:focus {
        background-color: var(--bf-lime-hover);
        border-color: var(--bf-lime-hover);
        color: var(--bf-green-dark);
    }

    .bf-btn-lime:disabled {
        background-color: #D6E0CF;
        border-color: #D6E0CF;
        color: #727D78;
    }

    .bf-btn-dark-outline {
        border: 1.5px solid var(--bf-green-dark);
        color: var(--bf-green-dark);
        background-color: transparent;
        font-weight: 600;
        border-radius: 10px;
        padding: 0.65rem 1.2rem;
    }

    .bf-btn-dark-outline:hover,
    .bf-btn-dark-outline:focus {
        background-color: var(--bf-green-dark);
        color: var(--bf-surface);
    }

    .bf-payment-stat {
        background-color: var(--bf-bg-light);
        border: 1px solid var(--bf-border);
        border-radius: 12px;
        padding: 0.9rem 1rem;
        height: 100%;
    }

    .bf-payment-stat-value {
        font-size: 1.12rem;
        font-weight: 800;
        color: var(--bf-green-dark);
        font-variant-numeric: tabular-nums;
    }

    .bf-countdown-box {
        background-color: #142D24;
        color: #FFFFFF;
        border-radius: 12px;
        border-bottom: 3px solid #8BCF45;
        padding: 1rem 1.25rem;
    }

    .bf-countdown-timer {
        font-size: 1.45rem;
        font-weight: 800;
        color: #8BCF45;
        font-variant-numeric: tabular-nums;
        letter-spacing: 0.03em;
    }

    .bf-payment-panel {
        background-color: #F4F6F3;
        border: 1px solid var(--bf-border);
        border-radius: 14px;
        padding: 1.35rem;
    }

    .bf-choice-card {
        display: block;
        border: 1.5px solid #D5DDD3;
        border-radius: 12px;
        background-color: #FFFFFF;
        padding: 0.9rem 1rem;
        cursor: pointer;
        height: 100%;
        transition: border-color 0.15s ease, background-color 0.15s ease;
    }

    .bf-choice-card:hover {
        border-color: #142D24;
    }

    .bf-choice-input:checked + .bf-choice-card {
        border-color: #142D24;
        background-color: #EEF7E5;
        box-shadow: inset 0 0 0 1px #8BCF45;
    }

    .bf-amount-highlight {
        background-color: #142D24;
        color: #FFFFFF;
        border-radius: 12px;
        padding: 0.95rem 1.1rem;
    }

    .bf-bank-card {
        display: block;
        border: 1.5px solid #D5DDD3;
        border-radius: 12px;
        background-color: #FFFFFF;
        padding: 0.85rem 1rem;
        cursor: pointer;
        transition: border-color 0.15s ease, background-color 0.15s ease;
    }

    .bf-choice-input:checked + .bf-bank-card {
        border-color: #142D24;
        background-color: #EEF7E5;
        box-shadow: inset 0 0 0 1px #8BCF45;
    }

    .bf-proof-preview {
        max-height: 240px;
        border-radius: 10px;
        border: 1px solid var(--bf-border);
        object-fit: contain;
        background-color: #FFFFFF;
    }
</style>
@endpush

@section('content')
<div class="row justify-content-center">
    <div class="col-12 col-lg-9">
        <div class="mb-3">
            <a href="{{ route('customer.bookings.index') }}" class="text-decoration-none fw-semibold small d-inline-flex align-items-center gap-1" style="color: var(--bf-green-dark);">
                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" viewBox="0 0 16 16" aria-hidden="true">
                    <path fill-rule="evenodd" d="M15 8a.5.5 0 0 0-.5-.5H2.707l3.147-3.146a.5.5 0 1 0-.708-.708l-4 4a.5.5 0 0 0 0 .708l4 4a.5.5 0 0 0 .708-.708L2.707 8.5H14.5A.5.5 0 0 0 15 8"/>
                </svg>
                <span>Kembali ke Daftar Pesanan</span>
            </a>
        </div>

        @if (session('success'))
            <div class="alert alert-success border-0 shadow-sm mb-4" role="alert">
                {{ session('success') }}
            </div>
        @endif

        @if ($errors->any())
            <div class="alert alert-danger border-0 shadow-sm mb-4" role="alert">
                <div class="fw-bold mb-1">Permintaan belum dapat diproses:</div>
                <ul class="mb-0 ps-3 small">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="bf-card shadow-sm p-4 p-md-5 mb-4">
            <div class="d-flex flex-wrap align-items-start justify-content-between gap-3 mb-4 pb-3 border-bottom">
                <div>
                    <div class="small text-muted mb-1">Kode Booking</div>
                    <h1 class="h3 fw-bold mb-1" style="color: var(--bf-green-dark);">{{ $booking->booking_code }}</h1>
                    <div class="small text-muted">
                        Dipesan pada {{ $booking->created_at->copy()->timezone(\App\Models\Booking::TIMEZONE)->locale('id')->translatedFormat('d F Y, H.i') }} WIB
                    </div>
                </div>
                <span class="badge {{ $booking->statusBadgeClass() }} px-3 py-2 fs-6">
                    {{ $booking->statusLabel() }}
                </span>
            </div>

            {{-- Informasi Jadwal & Lapangan --}}
            <h2 class="h6 fw-bold text-uppercase text-muted mb-3" style="letter-spacing: 0.04em;">Informasi Pemesanan</h2>
            <div class="rounded-3 p-4 mb-4" style="background-color: var(--bf-bg-light); border: 1px solid var(--bf-border);">
                <dl class="row mb-0">
                    <dt class="col-sm-5 text-muted fw-normal mb-3">Lapangan</dt>
                    <dd class="col-sm-7 fw-bold mb-3" style="color: var(--bf-green-dark);">{{ $booking->court?->name ?? '-' }}</dd>

                    <dt class="col-sm-5 text-muted fw-normal mb-3">Tanggal Bermain</dt>
                    <dd class="col-sm-7 fw-semibold mb-3">
                        {{ $startJakarta->locale('id')->translatedFormat('l, d F Y') }}
                    </dd>

                    <dt class="col-sm-5 text-muted fw-normal mb-3">Jam Bermain</dt>
                    <dd class="col-sm-7 fw-semibold mb-3">
                        {{ $startJakarta->format('H.i') }} – {{ $endJakarta->format('H.i') }} WIB
                    </dd>

                    <dt class="col-sm-5 text-muted fw-normal mb-3">Durasi</dt>
                    <dd class="col-sm-7 fw-semibold mb-3">{{ $booking->duration }} jam</dd>

                    <dt class="col-sm-5 text-muted fw-normal {{ $booking->notes ? 'mb-3' : 'mb-0' }}">Harga per Jam</dt>
                    <dd class="col-sm-7 fw-semibold {{ $booking->notes ? 'mb-3' : 'mb-0' }}">
                        Rp {{ number_format($booking->price_per_hour, 0, ',', '.') }}
                    </dd>

                    @if ($booking->notes)
                        <dt class="col-sm-5 text-muted fw-normal mb-0">Catatan</dt>
                        <dd class="col-sm-7 mb-0">{{ $booking->notes }}</dd>
                    @endif
                </dl>
            </div>

            {{-- Ringkasan Biaya & Pembayaran --}}
            <h2 class="h6 fw-bold text-uppercase text-muted mb-3" style="letter-spacing: 0.04em;">Ringkasan Pembayaran</h2>
            <div class="row g-3 mb-4">
                <div class="col-6 col-md-3">
                    <div class="bf-payment-stat">
                        <div class="small text-muted mb-1">Total Harga</div>
                        <div class="bf-payment-stat-value">Rp {{ number_format($booking->total_price, 0, ',', '.') }}</div>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="bf-payment-stat">
                        <div class="small text-muted mb-1">DP ({{ $booking->dp_percentage }}%)</div>
                        <div class="bf-payment-stat-value">Rp {{ number_format($booking->dp_amount, 0, ',', '.') }}</div>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="bf-payment-stat">
                        <div class="small text-muted mb-1">Sudah Diterima (Terverifikasi)</div>
                        <div class="bf-payment-stat-value">Rp {{ number_format($effectiveVerifiedPaidAmount, 0, ',', '.') }}</div>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="bf-payment-stat">
                        <div class="small text-muted mb-1">Sisa Tagihan</div>
                        <div class="bf-payment-stat-value">Rp {{ number_format($effectiveRemainingAmount, 0, ',', '.') }}</div>
                    </div>
                </div>
            </div>

            {{-- Countdown untuk status pending_payment --}}
            @if ($isInitialPayment)
                <div class="bf-countdown-box mb-3">
                    <div class="row align-items-center g-3">
                        <div class="col-12 col-md-8">
                            <div class="small text-white-50 mb-1">Batas Waktu Menentukan &amp; Mengajukan Pembayaran ({{ $effectiveExpiryMinutes }} menit)</div>
                            <div class="fw-semibold text-white">
                                @if ($expiresJakarta)
                                    Ajukan pembayaran sebelum {{ $expiresJakarta->locale('id')->translatedFormat('d F Y, H.i') }} WIB
                                @else
                                    Silakan ajukan pembayaran dalam {{ $effectiveExpiryMinutes }} menit sejak pemesanan dibuat.
                                @endif
                            </div>
                        </div>
                        @if ($expiresJakarta)
                            <div class="col-12 col-md-4 text-md-end">
                                <div class="small text-white-50 mb-1">Sisa Waktu</div>
                                <div
                                    id="paymentCountdownTimer"
                                    class="bf-countdown-timer"
                                    data-expires-at="{{ $expiresJakarta->toIso8601String() }}"
                                    data-server-now="{{ $currentServerNowIso }}"
                                    data-booking-key="bf-expired-reload-{{ $booking->id }}-{{ $expiresJakarta->timestamp }}"
                                >
                                    --:--:--
                                </div>
                            </div>
                        @endif
                    </div>
                </div>

                <div id="paymentExpiredNotice" class="alert alert-warning d-none mb-3" role="alert">
                    Waktu pembayaran telah berakhir. Memperbarui status pesanan dari server...
                </div>
            @endif

            {{-- Info penolakan sebelumnya jika ada dan pelanggan bisa mengajukan ulang --}}
            @if ($canSubmitPayment && $latestRejectedPayment)
                <div class="alert alert-warning border-0 mb-4" role="alert">
                    <div class="fw-bold mb-1">Pengajuan Pembayaran Sebelumnya Ditolak ({{ $latestRejectedPayment->payment_code }})</div>
                    <div class="small mb-0">
                        Alasan: {{ $latestRejectedPayment->rejection_reason ?: 'Bukti pembayaran tidak sesuai. Silakan ajukan ulang pembayaran dengan data yang valid.' }}
                    </div>
                </div>
            @endif

            {{-- Status-specific Area Pembayaran --}}
            @if ($canSubmitPayment)
                @if ($isRemainingPayment)
                    <div class="alert alert-success border-0 mb-3" role="alert">
                        <div class="fw-bold mb-1">DP Sudah Terverifikasi</div>
                        <div class="small mb-0">
                            Anda telah membayar sebesar <strong>Rp {{ number_format($effectiveVerifiedPaidAmount, 0, ',', '.') }}</strong>.
                            Ajukan pelunasan sisa tagihan sebesar <strong>Rp {{ number_format($effectiveRemainingAmount, 0, ',', '.') }}</strong> di bawah ini.
                        </div>
                    </div>
                @endif

                <div class="bf-payment-panel mb-4">
                    <h2 class="h5 fw-bold mb-1" style="color: var(--bf-green-dark);">
                        {{ $isRemainingPayment ? 'Ajukan Pelunasan Pembayaran' : 'Pilih & Ajukan Pembayaran' }}
                    </h2>
                    <p class="small text-muted mb-4">
                        Nominal pembayaran dihitung otomatis oleh sistem. Pilih jenis serta metode pembayaran yang Anda inginkan.
                    </p>

                    <form
                        id="customerPaymentForm"
                        method="POST"
                        action="{{ route('customer.bookings.payments.store', $booking) }}"
                        enctype="multipart/form-data"
                    >
                        @csrf

                        {{-- 1. Jenis Pembayaran --}}
                        @if ($isInitialPayment)
                            <div class="mb-4">
                                <label class="form-label fw-bold small text-uppercase text-muted mb-2" style="letter-spacing: 0.03em;">
                                    1. Jenis Pembayaran
                                </label>
                                <div class="row g-3">
                                    <div class="col-12 col-sm-6">
                                        <input
                                            type="radio"
                                            class="btn-check bf-choice-input"
                                            name="payment_type"
                                            id="paymentTypeDp"
                                            value="{{ \App\Models\Payment::TYPE_DP }}"
                                            @checked($defaultPaymentType === \App\Models\Payment::TYPE_DP)
                                        >
                                        <label class="bf-choice-card" for="paymentTypeDp">
                                            <div class="d-flex align-items-center justify-content-between mb-1">
                                                <span class="fw-bold" style="color: var(--bf-green-dark);">Bayar DP ({{ $booking->dp_percentage }}%)</span>
                                                <span class="badge text-bg-light border">Uang Muka</span>
                                            </div>
                                            <div class="fs-5 fw-bold" style="color: var(--bf-green-dark);">
                                                Rp {{ number_format($booking->dp_amount, 0, ',', '.') }}
                                            </div>
                                            <div class="small text-muted mt-1">
                                                Sisa Rp {{ number_format(max(0, $booking->total_price - $booking->dp_amount), 0, ',', '.') }} dibayar kemudian.
                                            </div>
                                        </label>
                                    </div>

                                    <div class="col-12 col-sm-6">
                                        <input
                                            type="radio"
                                            class="btn-check bf-choice-input"
                                            name="payment_type"
                                            id="paymentTypeFull"
                                            value="{{ \App\Models\Payment::TYPE_FULL }}"
                                            @checked($defaultPaymentType === \App\Models\Payment::TYPE_FULL)
                                        >
                                        <label class="bf-choice-card" for="paymentTypeFull">
                                            <div class="d-flex align-items-center justify-content-between mb-1">
                                                <span class="fw-bold" style="color: var(--bf-green-dark);">Pembayaran Penuh (100%)</span>
                                                <span class="badge text-bg-light border">Lunas</span>
                                            </div>
                                            <div class="fs-5 fw-bold" style="color: var(--bf-green-dark);">
                                                Rp {{ number_format($booking->total_price, 0, ',', '.') }}
                                            </div>
                                            <div class="small text-muted mt-1">
                                                Langsung melunasi seluruh tagihan pesanan ini.
                                            </div>
                                        </label>
                                    </div>
                                </div>
                            </div>
                        @else
                            <input type="hidden" name="payment_type" value="{{ \App\Models\Payment::TYPE_REMAINING }}">
                            <div class="mb-4">
                                <div class="bf-choice-card" style="border-color: #142D24; background-color: #EEF7E5; cursor: default;">
                                    <div class="small text-muted mb-1">Jenis Pembayaran</div>
                                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
                                        <span class="fw-bold" style="color: var(--bf-green-dark);">Pelunasan Sisa Pembayaran</span>
                                        <span class="fs-5 fw-bold" style="color: var(--bf-green-dark);">
                                            Rp {{ number_format($effectiveRemainingAmount, 0, ',', '.') }}
                                        </span>
                                    </div>
                                </div>
                            </div>
                        @endif

                        {{-- 2. Metode Pembayaran --}}
                        <div class="mb-4">
                            <label class="form-label fw-bold small text-uppercase text-muted mb-2" style="letter-spacing: 0.03em;">
                                {{ $isInitialPayment ? '2. Metode Pembayaran' : '1. Metode Pembayaran' }}
                            </label>
                            <div class="row g-3">
                                <div class="col-12 col-sm-6">
                                    <input
                                        type="radio"
                                        class="btn-check bf-choice-input"
                                        name="payment_method"
                                        id="methodBankTransfer"
                                        value="{{ \App\Models\Payment::METHOD_BANK_TRANSFER }}"
                                        @checked($defaultPaymentMethod === \App\Models\Payment::METHOD_BANK_TRANSFER)
                                    >
                                    <label class="bf-choice-card" for="methodBankTransfer">
                                        <div class="fw-bold mb-1" style="color: var(--bf-green-dark);">Transfer Bank</div>
                                        <div class="small text-muted">
                                            Transfer ke rekening tujuan dan unggah bukti transfer berupa gambar.
                                        </div>
                                    </label>
                                </div>

                                <div class="col-12 col-sm-6">
                                    <input
                                        type="radio"
                                        class="btn-check bf-choice-input"
                                        name="payment_method"
                                        id="methodCash"
                                        value="{{ \App\Models\Payment::METHOD_CASH }}"
                                        @checked($defaultPaymentMethod === \App\Models\Payment::METHOD_CASH)
                                    >
                                    <label class="bf-choice-card" for="methodCash">
                                        <div class="fw-bold mb-1" style="color: var(--bf-green-dark);">Bayar di Tempat (Kasir)</div>
                                        <div class="small text-muted">
                                            Tanpa upload bukti. Pembayaran dicatat Kasir saat uang diterima.
                                        </div>
                                    </label>
                                </div>
                            </div>
                        </div>

                        {{-- Nominal yang harus dibayar (Preview) --}}
                        <div class="bf-amount-highlight d-flex flex-wrap align-items-center justify-content-between gap-2 mb-4">
                            <div>
                                <div class="small text-white-50">Nominal Pembayaran Saat Ini</div>
                                <div class="small text-white-50" id="selectedPaymentTypeLabel">
                                    {{ $isRemainingPayment ? 'Pelunasan Sisa DP' : ($defaultPaymentType === \App\Models\Payment::TYPE_FULL ? 'Pembayaran Penuh (100%)' : 'DP (' . $booking->dp_percentage . '%)') }}
                                </div>
                            </div>
                            <div class="fs-4 fw-bold" style="color: #8BCF45;" id="selectedPaymentAmountLabel">
                                @if ($isRemainingPayment)
                                    Rp {{ number_format($effectiveRemainingAmount, 0, ',', '.') }}
                                @elseif ($defaultPaymentType === \App\Models\Payment::TYPE_FULL)
                                    Rp {{ number_format($booking->total_price, 0, ',', '.') }}
                                @else
                                    Rp {{ number_format($booking->dp_amount, 0, ',', '.') }}
                                @endif
                            </div>
                        </div>

                        {{-- Panel Transfer Bank --}}
                        <div id="bankTransferFields" class="{{ $defaultPaymentMethod === \App\Models\Payment::METHOD_BANK_TRANSFER ? '' : 'd-none' }}">
                            @if ($hasActiveBanks)
                                <div class="mb-3">
                                    <label class="form-label fw-bold small text-uppercase text-muted mb-2" style="letter-spacing: 0.03em;">
                                        Pilih Rekening Tujuan Transfer
                                    </label>
                                    <div class="row g-2">
                                        @foreach ($activeBankAccounts as $bank)
                                            <div class="col-12 col-md-6">
                                                <input
                                                    type="radio"
                                                    class="btn-check bf-choice-input"
                                                    name="bank_account_id"
                                                    id="bankAccount{{ $bank->id }}"
                                                    value="{{ $bank->id }}"
                                                    @checked((string) $defaultBankId === (string) $bank->id)
                                                >
                                                <label class="bf-bank-card" for="bankAccount{{ $bank->id }}">
                                                    <div class="fw-bold" style="color: var(--bf-green-dark);">{{ $bank->bank_name }}</div>
                                                    <div class="fs-6 fw-bold my-1" style="font-variant-numeric: tabular-nums; color: #142D24;">
                                                        {{ $bank->account_number }}
                                                    </div>
                                                    <div class="small text-muted">a.n. {{ $bank->account_holder }}</div>
                                                </label>
                                            </div>
                                        @endforeach
                                    </div>
                                </div>

                                <div class="mb-3">
                                    <label for="paymentProofInput" class="form-label fw-bold small text-uppercase text-muted mb-1" style="letter-spacing: 0.03em;">
                                        Unggah Bukti Transfer (Gambar)
                                    </label>
                                    <input
                                        type="file"
                                        class="form-control"
                                        id="paymentProofInput"
                                        name="proof"
                                        accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"
                                    >
                                    <div class="form-text">
                                        Format yang diterima: JPG, JPEG, PNG, atau WebP (maksimal 5 MB). PDF dan format lain akan ditolak.
                                    </div>
                                </div>
                            @else
                                <div class="alert alert-warning border-0 mb-3" role="alert">
                                    <div class="fw-bold mb-1">Transfer Bank Sementara Tidak Tersedia</div>
                                    <div class="small mb-0">
                                        Belum ada rekening bank aktif yang terdaftar oleh pengelola. Silakan pilih metode <strong>Bayar di Tempat (Kasir)</strong> atau hubungi pengelola.
                                    </div>
                                </div>
                            @endif
                        </div>

                        {{-- Panel Bayar di Tempat --}}
                        <div id="cashPaymentInfo" class="alert alert-light border mb-3 {{ $defaultPaymentMethod === \App\Models\Payment::METHOD_CASH ? '' : 'd-none' }}" role="alert">
                            <div class="fw-bold mb-1" style="color: var(--bf-green-dark);">Pembayaran di Tempat melalui Kasir</div>
                            <p class="small text-muted mb-0">
                                Anda tidak perlu mengunggah bukti transfer. Setelah pengajuan dikirim, jadwal Anda tetap diamankan dan tidak dibatalkan oleh batas waktu 60 menit. Pembayaran akan dicatat secara manual oleh Kasir ketika uang diterima.
                            </p>
                        </div>

                        <div class="mb-3">
                            <label for="paymentNotesInput" class="form-label small fw-semibold mb-1">Catatan Pembayaran (Opsional)</label>
                            <textarea
                                id="paymentNotesInput"
                                name="notes"
                                rows="2"
                                maxlength="500"
                                class="form-control form-control-sm"
                                placeholder="Contoh: Transfer dari rekening atas nama..."
                            >{{ old('notes') }}</textarea>
                        </div>

                        <button
                            type="submit"
                            id="submitPaymentBtn"
                            class="btn bf-btn-lime w-100"
                            @disabled($defaultPaymentMethod === \App\Models\Payment::METHOD_BANK_TRANSFER && ! $hasActiveBanks)
                        >
                            {{ $defaultPaymentMethod === \App\Models\Payment::METHOD_BANK_TRANSFER ? 'Kirim Bukti Pembayaran' : 'Pilih Bayar di Tempat' }}
                        </button>
                    </form>
                </div>
            @elseif ($booking->status === \App\Models\Booking::STATUS_PENDING_CONFIRMATION)
                <div class="bf-payment-panel mb-4">
                    @if ($activePayment && $activePayment->payment_method === \App\Models\Payment::METHOD_CASH)
                        <div class="alert alert-warning border-0 mb-3" role="alert">
                            <h2 class="h6 fw-bold mb-1">Menunggu Pembayaran di Tempat (Kasir)</h2>
                            <p class="small mb-0">
                                Anda telah memilih metode <strong>Bayar di Tempat</strong>. Jadwal Anda tetap diamankan dan pembayaran akan dicatat oleh Kasir ketika uang diterima.
                            </p>
                        </div>
                    @else
                        <div class="alert alert-info border-0 mb-3" role="alert">
                            <h2 class="h6 fw-bold mb-1">Menunggu Pemeriksaan Admin / Kasir</h2>
                            <p class="small mb-0">
                                Pengajuan pembayaran Anda telah diterima dan sedang menunggu verifikasi manual oleh Admin atau Kasir.
                            </p>
                        </div>
                    @endif

                    @if ($activePayment)
                        <div class="rounded-3 p-3 bg-white border">
                            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 pb-2 mb-3 border-bottom">
                                <span class="fw-bold" style="color: var(--bf-green-dark);">{{ $activePayment->payment_code }}</span>
                                <span class="badge {{ $activePayment->statusBadgeClass() }}">{{ $activePayment->statusLabel() }}</span>
                            </div>

                            <dl class="row small mb-0">
                                <dt class="col-sm-5 text-muted fw-normal mb-2">Jenis Pembayaran</dt>
                                <dd class="col-sm-7 fw-semibold mb-2">{{ $activePayment->typeLabel() }}</dd>

                                <dt class="col-sm-5 text-muted fw-normal mb-2">Metode Pembayaran</dt>
                                <dd class="col-sm-7 fw-semibold mb-2">{{ $activePayment->methodLabel() }}</dd>

                                <dt class="col-sm-5 text-muted fw-normal mb-2">Nominal Pengajuan</dt>
                                <dd class="col-sm-7 fw-bold mb-2" style="color: var(--bf-green-dark);">
                                    Rp {{ number_format($activePayment->amount, 0, ',', '.') }}
                                </dd>

                                @if ($activePayment->payment_method === \App\Models\Payment::METHOD_BANK_TRANSFER)
                                    <dt class="col-sm-5 text-muted fw-normal mb-2">Rekening Tujuan</dt>
                                    <dd class="col-sm-7 fw-semibold mb-2">
                                        {{ $activePayment->bank_name }} — {{ $activePayment->account_number }}
                                        <div class="text-muted fw-normal">a.n. {{ $activePayment->account_holder }}</div>
                                    </dd>

                                    <dt class="col-sm-5 text-muted fw-normal mb-2">Waktu Pengajuan</dt>
                                    <dd class="col-sm-7 fw-semibold mb-2">
                                        {{ ($activePayment->paid_at ?? $activePayment->created_at)->copy()->timezone(\App\Models\Booking::TIMEZONE)->locale('id')->translatedFormat('d F Y, H.i') }} WIB
                                    </dd>

                                    @if ($activePayment->proof_path)
                                        <dt class="col-sm-5 text-muted fw-normal mb-0">Bukti Transfer</dt>
                                        <dd class="col-sm-7 mb-0">
                                            <a href="{{ route('customer.payments.proof', $activePayment) }}" target="_blank" rel="noopener noreferrer" class="d-inline-block">
                                                <img
                                                    src="{{ route('customer.payments.proof', $activePayment) }}"
                                                    alt="Bukti Transfer {{ $activePayment->payment_code }}"
                                                    class="bf-proof-preview img-fluid"
                                                >
                                            </a>
                                        </dd>
                                    @else
                                        <dt class="col-sm-5 text-muted fw-normal mb-0">Bukti Transfer</dt>
                                        <dd class="col-sm-7 text-muted mb-0">Tidak ada file bukti transfer.</dd>
                                    @endif
                                @else
                                    <dt class="col-sm-5 text-muted fw-normal mb-2">Waktu Pengajuan</dt>
                                    <dd class="col-sm-7 fw-semibold mb-2">
                                        {{ $activePayment->created_at->copy()->timezone(\App\Models\Booking::TIMEZONE)->locale('id')->translatedFormat('d F Y, H.i') }} WIB
                                    </dd>

                                    <dt class="col-sm-5 text-muted fw-normal mb-0">Bukti Transfer</dt>
                                    <dd class="col-sm-7 text-muted mb-0">Tidak memerlukan bukti transfer (Bayar di Tempat melalui Kasir).</dd>
                                @endif
                            </dl>
                        </div>
                    @endif
                </div>
            @elseif ($booking->status === \App\Models\Booking::STATUS_CANCELLATION_REQUESTED)
                <div class="bf-payment-panel mb-4">
                    <div class="alert alert-warning border-0 mb-3" role="alert">
                        <h2 class="h6 fw-bold mb-1">Pengajuan Pembatalan Menunggu Konfirmasi Admin / Kasir</h2>
                        <p class="small mb-2">
                            Permintaan pembatalan pesanan Anda telah dikirim dan sedang menunggu tinjauan Admin atau Kasir. Jadwal Anda tetap ditahan serta data pembayaran yang ada tidak dihapus sampai keputusan final dibuat oleh staf.
                        </p>
                        <p class="small mb-0">
                            Pengembalian dana (jika ada) akan mengikuti keputusan Admin atau Kasir dan belum otomatis diproses oleh sistem.
                        </p>
                    </div>

                    <div class="rounded-3 p-3 bg-white border">
                        <dl class="row small mb-0">
                            @if ($booking->cancellation_requested_at)
                                <dt class="col-sm-5 text-muted fw-normal mb-2">Waktu Pengajuan</dt>
                                <dd class="col-sm-7 fw-semibold mb-2">
                                    {{ $booking->cancellation_requested_at->copy()->timezone(\App\Models\Booking::TIMEZONE)->locale('id')->translatedFormat('d F Y, H.i') }} WIB
                                </dd>
                            @endif

                            <dt class="col-sm-5 text-muted fw-normal mb-0">Alasan Pembatalan</dt>
                            <dd class="col-sm-7 mb-0" style="color: var(--bf-green-dark);">
                                {{ $booking->cancellation_reason ?: '-' }}
                            </dd>
                        </dl>
                    </div>
                </div>
            @elseif ($booking->status === \App\Models\Booking::STATUS_CONFIRMED)
                <div class="alert alert-success border-0 mb-4" role="alert">
                    <h2 class="h6 fw-bold mb-1">Pesanan Dikonfirmasi &amp; Pembayaran Lunas</h2>
                    <p class="small mb-0">
                        Seluruh pembayaran untuk pesanan ini telah lunas dan diverifikasi. Silakan datang sesuai tanggal dan jam bermain yang dipilih.
                    </p>
                </div>
            @elseif ($booking->status === \App\Models\Booking::STATUS_EXPIRED)
                <div class="alert alert-secondary border-0 mb-4" role="alert">
                    <h2 class="h6 fw-bold mb-1">Batas Waktu Pembayaran Berakhir</h2>
                    <p class="small mb-0">
                        Pesanan ini sudah kedaluwarsa karena melewati batas waktu pembayaran tanpa pengajuan pembayaran. Jadwal telah dilepas kembali.
                    </p>
                </div>
            @else
                <div class="alert alert-light border mb-4" role="alert">
                    <h2 class="h6 fw-bold mb-1">Status Pesanan: {{ $booking->statusLabel() }}</h2>
                    <p class="small text-muted mb-0">
                        Silakan lihat ringkasan di atas untuk detail lengkap pemesanan Anda.
                    </p>
                </div>
            @endif

            {{-- Riwayat Transaksi Pembayaran untuk Booking Ini --}}
            <div class="mb-4">
                <h2 class="h6 fw-bold text-uppercase text-muted mb-3" style="letter-spacing: 0.04em;">Riwayat Pembayaran</h2>
                @if ($booking->payments->isNotEmpty())
                    <div class="d-flex flex-column gap-2">
                        @foreach ($booking->payments as $paymentItem)
                            <div class="rounded-3 p-3 border bg-white">
                                <div class="d-flex flex-wrap align-items-start justify-content-between gap-2">
                                    <div>
                                        <div class="d-flex flex-wrap align-items-center gap-2">
                                            <span class="fw-bold small" style="color: var(--bf-green-dark);">{{ $paymentItem->payment_code }}</span>
                                            <span class="badge {{ $paymentItem->statusBadgeClass() }}">{{ $paymentItem->statusLabel() }}</span>
                                        </div>
                                        <div class="small text-muted mt-1">
                                            {{ $paymentItem->typeLabel() }} &bull; {{ $paymentItem->methodLabel() }}
                                            @if ($paymentItem->bank_name)
                                                ({{ $paymentItem->bank_name }} - {{ $paymentItem->account_number }})
                                            @endif
                                        </div>
                                    </div>
                                    <div class="text-sm-end">
                                        <div class="fw-bold" style="color: var(--bf-green-dark);">
                                            Rp {{ number_format($paymentItem->amount, 0, ',', '.') }}
                                        </div>
                                        <div class="small text-muted">
                                            {{ $paymentItem->created_at->copy()->timezone(\App\Models\Booking::TIMEZONE)->locale('id')->translatedFormat('d M Y, H.i') }} WIB
                                        </div>
                                    </div>
                                </div>

                                @if ($paymentItem->status === \App\Models\Payment::STATUS_PENDING_VERIFICATION)
                                    <div class="small text-muted mt-2">
                                        Menunggu pemeriksaan Admin atau Kasir. Nominal ini belum dihitung sebagai pembayaran diterima.
                                    </div>
                                @elseif ($paymentItem->status === \App\Models\Payment::STATUS_AWAITING_CASH)
                                    <div class="small text-muted mt-2">
                                        Menunggu pembayaran tunai diterima dan dicatat oleh Admin atau Kasir.
                                    </div>
                                @elseif ($paymentItem->status === \App\Models\Payment::STATUS_REJECTED)
                                    <div class="small text-danger mt-2">
                                        Alasan penolakan: {{ $paymentItem->rejection_reason ?: 'Bukti pembayaran tidak sesuai.' }}
                                    </div>
                                @endif

                                <div class="mt-2 pt-2 border-top d-flex flex-wrap align-items-center justify-content-between gap-2 small">
                                    <span class="text-muted">Bukti Transfer</span>
                                    @if ($paymentItem->proof_path)
                                        <a
                                            href="{{ route('customer.payments.proof', $paymentItem) }}"
                                            target="_blank"
                                            rel="noopener noreferrer"
                                            class="fw-semibold text-decoration-none"
                                            style="color: var(--bf-green-dark);"
                                        >
                                            Lihat Bukti Transfer
                                        </a>
                                    @elseif ($paymentItem->payment_method === \App\Models\Payment::METHOD_CASH)
                                        <span class="text-muted">Tidak memerlukan bukti transfer (Bayar di Tempat)</span>
                                    @else
                                        <span class="text-muted">Tidak ada bukti transfer</span>
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </div>
                @else
                    <div class="rounded-3 p-3 border bg-white small text-muted">
                        Belum ada pengajuan pembayaran untuk pesanan ini.
                    </div>
                @endif
            </div>

            {{-- Pengajuan Pembatalan Pesanan --}}
            @if ($effectiveCanRequestCancellation)
                <div class="rounded-3 p-3 p-md-4 border mb-4" style="background-color: #FFFDFB; border-color: #E7D8D3 !important;">
                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
                        <div>
                            <h2 class="h6 fw-bold mb-1" style="color: #842029;">Ajukan Pembatalan Pesanan</h2>
                            <p class="small text-muted mb-0">
                                Pembatalan memerlukan persetujuan Admin atau Kasir sebelum status pesanan berubah menjadi dibatalkan.
                            </p>
                        </div>
                        <button
                            type="button"
                            class="btn btn-sm btn-outline-danger fw-semibold"
                            data-bs-toggle="collapse"
                            data-bs-target="#cancellationRequestCollapse"
                            aria-expanded="{{ $cancellationHasErrors ? 'true' : 'false' }}"
                            aria-controls="cancellationRequestCollapse"
                        >
                            Ajukan Pembatalan
                        </button>
                    </div>

                    <div id="cancellationRequestCollapse" class="collapse {{ $cancellationHasErrors ? 'show' : '' }} mt-3 pt-3 border-top">
                        <div class="alert alert-light border small mb-3" role="alert">
                            <div class="fw-semibold mb-1" style="color: var(--bf-green-dark);">Ketentuan Pengajuan Pembatalan</div>
                            <ul class="mb-0 ps-3 text-muted">
                                <li>Status pesanan akan berubah menjadi <strong>Pengajuan Pembatalan</strong> dan menunggu konfirmasi Admin/Kasir.</li>
                                <li>Slot jadwal tetap ditahan dan riwayat pembayaran tidak dihapus sampai staf mengambil keputusan.</li>
                                <li>Pengembalian dana (jika ada) mengikuti keputusan Admin/Kasir dan belum otomatis diproses oleh sistem.</li>
                            </ul>
                        </div>

                        <form
                            id="cancellationRequestForm"
                            method="POST"
                            action="{{ route('customer.bookings.cancel-request', $booking) }}"
                        >
                            @csrf
                            <div class="mb-3">
                                <label for="cancellationReasonInput" class="form-label small fw-semibold mb-1">
                                    Alasan Pembatalan <span class="text-danger">*</span>
                                </label>
                                <textarea
                                    id="cancellationReasonInput"
                                    name="cancellation_reason"
                                    rows="3"
                                    minlength="5"
                                    maxlength="500"
                                    required
                                    class="form-control @error('cancellation_reason') is-invalid @enderror"
                                    placeholder="Tuliskan alasan pembatalan Anda dengan jelas (minimal 5 karakter)..."
                                >{{ old('cancellation_reason') }}</textarea>
                                @error('cancellation_reason')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <button type="submit" id="submitCancellationBtn" class="btn btn-danger fw-semibold">
                                Kirim Pengajuan Pembatalan
                            </button>
                        </form>
                    </div>
                </div>
            @elseif ($effectiveHasBookingStarted && in_array($booking->status, [
                \App\Models\Booking::STATUS_PENDING_PAYMENT,
                \App\Models\Booking::STATUS_PENDING_CONFIRMATION,
                \App\Models\Booking::STATUS_DP_PAID,
                \App\Models\Booking::STATUS_CONFIRMED,
            ], true))
                <div class="rounded-3 p-3 border bg-light small text-muted mb-4">
                    Pengajuan pembatalan tidak tersedia karena jadwal bermain untuk pesanan ini sudah dimulai atau telah lewat.
                </div>
            @endif

            <div class="d-flex flex-column flex-sm-row gap-2 justify-content-between pt-2">
                <a href="{{ route('customer.bookings.index') }}" class="btn bf-btn-dark-outline">
                    Daftar Pesanan
                </a>
                @if ($booking->status === \App\Models\Booking::STATUS_EXPIRED)
                    <a href="{{ route('customer.courts.index') }}" class="btn bf-btn-lime">
                        Pesan Lapangan Lagi
                    </a>
                @else
                    <a href="{{ route('customer.dashboard') }}" class="btn bf-btn-lime">
                        Kembali ke Beranda
                    </a>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
@if ($isInitialPayment && $expiresJakarta)
<script>
(() => {
    const timerEl = document.getElementById('paymentCountdownTimer');
    const expiredNoticeEl = document.getElementById('paymentExpiredNotice');
    if (!timerEl) return;

    const expiresAtMs = Date.parse(timerEl.dataset.expiresAt);
    const serverNowMs = Date.parse(timerEl.dataset.serverNow);
    const reloadGuardKey = timerEl.dataset.bookingKey || 'bf-expired-reload';

    if (Number.isNaN(expiresAtMs) || Number.isNaN(serverNowMs)) {
        return;
    }

    const serverOffsetMs = serverNowMs - Date.now();
    let intervalId = null;

    function pad2(n) {
        return String(n).padStart(2, '0');
    }

    function handleExpired() {
        timerEl.textContent = '00:00:00';
        if (expiredNoticeEl) {
            expiredNoticeEl.classList.remove('d-none');
        }
        if (intervalId !== null) {
            clearInterval(intervalId);
            intervalId = null;
        }

        try {
            if (!sessionStorage.getItem(reloadGuardKey)) {
                sessionStorage.setItem(reloadGuardKey, '1');
                setTimeout(() => {
                    window.location.reload();
                }, 1200);
            }
        } catch (_) {
            setTimeout(() => {
                window.location.reload();
            }, 1200);
        }
    }

    function updateCountdown() {
        const estimatedServerNowMs = Date.now() + serverOffsetMs;
        const remainingSeconds = Math.floor((expiresAtMs - estimatedServerNowMs) / 1000);

        if (remainingSeconds <= 0) {
            handleExpired();
            return;
        }

        const hours = Math.floor(remainingSeconds / 3600);
        const minutes = Math.floor((remainingSeconds % 3600) / 60);
        const seconds = remainingSeconds % 60;

        timerEl.textContent = `${pad2(hours)}:${pad2(minutes)}:${pad2(seconds)}`;
    }

    updateCountdown();
    intervalId = setInterval(updateCountdown, 1000);
})();
</script>
@endif

@if ($canSubmitPayment)
<script>
(() => {
    const formEl = document.getElementById('customerPaymentForm');
    if (!formEl) return;

    const config = {
        isRemaining: @json($isRemainingPayment),
        hasActiveBanks: @json($hasActiveBanks),
        dpPercentage: Number(@json($booking->dp_percentage)),
        dpAmount: Number(@json($booking->dp_amount)),
        totalPrice: Number(@json($booking->total_price)),
        remainingAmount: Number(@json($effectiveRemainingAmount)),
    };

    const typeRadios = formEl.querySelectorAll('input[name="payment_type"]');
    const methodRadios = formEl.querySelectorAll('input[name="payment_method"]');
    const bankAccountRadios = formEl.querySelectorAll('input[name="bank_account_id"]');
    const bankFieldsEl = document.getElementById('bankTransferFields');
    const cashInfoEl = document.getElementById('cashPaymentInfo');
    const selectedTypeLabelEl = document.getElementById('selectedPaymentTypeLabel');
    const selectedAmountLabelEl = document.getElementById('selectedPaymentAmountLabel');
    const proofInputEl = document.getElementById('paymentProofInput');
    const submitBtnEl = document.getElementById('submitPaymentBtn');
    let isSubmitting = false;

    function formatRupiah(amount) {
        return 'Rp ' + Number(amount || 0).toLocaleString('id-ID');
    }

    function getSelectedMethod() {
        const checked = formEl.querySelector('input[name="payment_method"]:checked');
        return checked ? checked.value : 'bank_transfer';
    }

    function getSelectedType() {
        if (config.isRemaining) return 'remaining';
        const checked = formEl.querySelector('input[name="payment_type"]:checked');
        return checked ? checked.value : 'dp';
    }

    function syncPaymentUi() {
        const method = getSelectedMethod();
        const type = getSelectedType();

        if (type === 'remaining') {
            selectedTypeLabelEl.textContent = 'Pelunasan Sisa DP';
            selectedAmountLabelEl.textContent = formatRupiah(config.remainingAmount);
        } else if (type === 'full') {
            selectedTypeLabelEl.textContent = 'Pembayaran Penuh (100%)';
            selectedAmountLabelEl.textContent = formatRupiah(config.totalPrice);
        } else {
            selectedTypeLabelEl.textContent = `DP (${config.dpPercentage}%)`;
            selectedAmountLabelEl.textContent = formatRupiah(config.dpAmount);
        }

        if (method === 'bank_transfer') {
            bankFieldsEl.classList.remove('d-none');
            cashInfoEl.classList.add('d-none');
            bankAccountRadios.forEach(radio => {
                radio.disabled = false;
            });
            if (proofInputEl) {
                proofInputEl.disabled = !config.hasActiveBanks;
                proofInputEl.required = config.hasActiveBanks;
            }
            submitBtnEl.disabled = !config.hasActiveBanks;
            submitBtnEl.textContent = 'Kirim Bukti Pembayaran';
        } else {
            bankFieldsEl.classList.add('d-none');
            cashInfoEl.classList.remove('d-none');
            bankAccountRadios.forEach(radio => {
                radio.disabled = true;
            });
            if (proofInputEl) {
                proofInputEl.disabled = true;
                proofInputEl.required = false;
            }
            submitBtnEl.disabled = false;
            submitBtnEl.textContent = 'Pilih Bayar di Tempat';
        }
    }

    typeRadios.forEach(radio => radio.addEventListener('change', syncPaymentUi));
    methodRadios.forEach(radio => radio.addEventListener('change', syncPaymentUi));

    formEl.addEventListener('submit', (event) => {
        if (isSubmitting || submitBtnEl.disabled) {
            event.preventDefault();
            return;
        }
        isSubmitting = true;
        submitBtnEl.disabled = true;
        submitBtnEl.textContent = 'Memproses Pembayaran...';
    });

    syncPaymentUi();
})();
</script>
@endif

@if ($effectiveCanRequestCancellation)
<script>
(() => {
    const cancelForm = document.getElementById('cancellationRequestForm');
    const cancelBtn = document.getElementById('submitCancellationBtn');
    if (!cancelForm || !cancelBtn) return;

    let isSubmitting = false;

    cancelForm.addEventListener('submit', (event) => {
        if (isSubmitting || cancelBtn.disabled) {
            event.preventDefault();
            return;
        }
        isSubmitting = true;
        cancelBtn.disabled = true;
        cancelBtn.textContent = 'Mengirim Pengajuan...';
    });
})();
</script>
@endif
@endpush
