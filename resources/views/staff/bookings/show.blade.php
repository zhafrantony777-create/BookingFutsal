@extends('layouts.staff')

@section('title', 'Detail Booking ' . ($booking->booking_code ?? '') . ' - BookingFutsal')
@section('page-title', 'Detail Booking')

@push('styles')
<style>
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

    .bf-btn-dark {
        background-color: var(--bf-green-dark);
        border-color: var(--bf-green-dark);
        color: #FFFFFF;
        font-weight: 600;
    }

    .bf-btn-dark:hover,
    .bf-btn-dark:focus {
        background-color: var(--bf-green-dark-hover);
        border-color: var(--bf-green-dark-hover);
        color: #FFFFFF;
    }

    .bf-stat-box {
        background-color: var(--bf-bg-light);
        border: 1px solid var(--bf-border);
        border-radius: 0.65rem;
        padding: 0.9rem 1rem;
        height: 100%;
    }

    .bf-proof-thumb {
        max-height: 220px;
        border-radius: 0.6rem;
        border: 1px solid var(--bf-border);
        background-color: #FFFFFF;
        object-fit: contain;
    }
</style>
@endpush

@section('content')
@php
    $tz = \App\Models\Booking::TIMEZONE;
    $startAt = $booking->start_at?->copy()->timezone($tz);
    $endAt = $booking->end_at?->copy()->timezone($tz);
    $createdAt = $booking->created_at?->copy()->timezone($tz);
    $expiresAt = $booking->payment_expires_at?->copy()->timezone($tz);
    $cancelRequestedAt = $booking->cancellation_requested_at?->copy()->timezone($tz);

    $rejectHasErrors = $errors->rejectBooking->any();
    $rejectCancelHasErrors = $errors->rejectCancellation->any();
    $rejectTransferHasErrors = $errors->rejectTransfer->any();
    $recordCashHasErrors = $errors->recordCashPayment->any();
    $confirmCashHasErrors = $errors->confirmCashPayment->any();

    $bookingPaymentBlocked = in_array($booking->status, [
        \App\Models\Booking::STATUS_CANCELLED,
        \App\Models\Booking::STATUS_EXPIRED,
        \App\Models\Booking::STATUS_REJECTED,
        \App\Models\Booking::STATUS_COMPLETED,
        \App\Models\Booking::STATUS_CANCELLATION_REQUESTED,
    ], true);
@endphp

<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
    <a href="{{ route('staff.bookings.index') }}" class="text-decoration-none fw-semibold small d-inline-flex align-items-center gap-1" style="color: var(--bf-green-dark);">
        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" viewBox="0 0 16 16" aria-hidden="true">
            <path fill-rule="evenodd" d="M15 8a.5.5 0 0 0-.5-.5H2.707l3.147-3.146a.5.5 0 1 0-.708-.708l-4 4a.5.5 0 0 0 0 .708l4 4a.5.5 0 0 0 .708-.708L2.707 8.5H14.5A.5.5 0 0 0 15 8"/>
        </svg>
        <span>Kembali ke Daftar Booking</span>
    </a>

    @if ($startAt)
        <a href="{{ route('staff.bookings.schedule', ['date' => $startAt->toDateString()]) }}" class="btn btn-sm btn-outline-secondary">
            Lihat Jadwal Tanggal Ini
        </a>
    @endif
</div>

@if (session('success'))
    <div class="alert alert-success border-0 shadow-sm mb-4" role="alert">
        {{ session('success') }}
    </div>
@endif

@if ($errors->any() || $rejectHasErrors || $rejectCancelHasErrors || $errors->approveCancellation->any() || $rejectTransferHasErrors || $recordCashHasErrors || $confirmCashHasErrors)
    <div class="alert alert-danger border-0 shadow-sm mb-4" role="alert">
        <div class="fw-bold mb-1">Tindakan tidak dapat diproses:</div>
        <ul class="mb-0 ps-3 small">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
            @foreach ($errors->rejectBooking->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
            @foreach ($errors->approveCancellation->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
            @foreach ($errors->rejectCancellation->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
            @foreach ($errors->rejectTransfer->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
            @foreach ($errors->recordCashPayment->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
            @foreach ($errors->confirmCashPayment->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

{{-- Header & Ringkasan Booking --}}
<div class="bf-card shadow-sm p-4 mb-4">
    <div class="d-flex flex-wrap align-items-start justify-content-between gap-3 pb-3 mb-4 border-bottom">
        <div>
            <div class="small text-muted mb-1">Kode Booking</div>
            <h1 class="h3 fw-bold mb-1" style="color: var(--bf-green-dark);">{{ $booking->booking_code }}</h1>
            <div class="small text-muted">
                Dibuat pada {{ $createdAt?->locale('id')->translatedFormat('d F Y, H.i') ?? '-' }} WIB
            </div>
        </div>
        <div class="d-flex flex-wrap align-items-center gap-2">
            <span class="badge {{ $booking->paymentSummaryBadgeClass() }} px-3 py-2">
                Pembayaran: {{ $booking->paymentSummaryStatusLabel() }}
            </span>
            <span class="badge {{ $booking->statusBadgeClass() }} px-3 py-2 fs-6">
                {{ $booking->statusLabel() }}
            </span>
        </div>
    </div>

    <div class="row g-4 mb-4">
        {{-- Identitas Pelanggan --}}
        <div class="col-12 col-lg-6">
            <div class="bf-stat-box">
                <h2 class="h6 fw-bold text-uppercase text-muted mb-3" style="letter-spacing: 0.04em;">Identitas Pelanggan</h2>
                <dl class="row small mb-0">
                    <dt class="col-sm-4 text-muted fw-normal mb-2">Nama / Username</dt>
                    <dd class="col-sm-8 fw-bold mb-2" style="color: var(--bf-green-dark);">{{ $booking->user?->name ?? '-' }}</dd>

                    <dt class="col-sm-4 text-muted fw-normal mb-2">Nomor HP</dt>
                    <dd class="col-sm-8 fw-semibold mb-2">{{ $booking->user?->phone ?? '-' }}</dd>

                    <dt class="col-sm-4 text-muted fw-normal mb-0">Email</dt>
                    <dd class="col-sm-8 mb-0">{{ $booking->user?->email ?? '-' }}</dd>
                </dl>
            </div>
        </div>

        {{-- Informasi Jadwal & Lapangan --}}
        <div class="col-12 col-lg-6">
            <div class="bf-stat-box">
                <h2 class="h6 fw-bold text-uppercase text-muted mb-3" style="letter-spacing: 0.04em;">Jadwal &amp; Lapangan</h2>
                <dl class="row small mb-0">
                    <dt class="col-sm-4 text-muted fw-normal mb-2">Lapangan</dt>
                    <dd class="col-sm-8 fw-bold mb-2" style="color: var(--bf-green-dark);">{{ $booking->court?->name ?? '-' }}</dd>

                    <dt class="col-sm-4 text-muted fw-normal mb-2">Tanggal Bermain</dt>
                    <dd class="col-sm-8 fw-semibold mb-2">
                        {{ $startAt?->locale('id')->translatedFormat('l, d F Y') ?? '-' }}
                    </dd>

                    <dt class="col-sm-4 text-muted fw-normal mb-2">Waktu</dt>
                    <dd class="col-sm-8 fw-semibold mb-2">
                        {{ $startAt?->format('H:i') ?? '-' }} &ndash; {{ $endAt?->format('H:i') ?? '-' }} WIB ({{ $booking->duration }} jam)
                    </dd>

                    <dt class="col-sm-4 text-muted fw-normal mb-0">Harga per Jam</dt>
                    <dd class="col-sm-8 fw-semibold mb-0">Rp {{ number_format((int) $booking->price_per_hour, 0, ',', '.') }}</dd>
                </dl>
            </div>
        </div>
    </div>

    @if ($booking->notes)
        <div class="rounded-3 p-3 border mb-4" style="background-color: #FFFDFB; border-color: var(--bf-border);">
            <div class="small fw-bold text-muted mb-1">Catatan Pelanggan</div>
            <div class="small mb-0">{{ $booking->notes }}</div>
        </div>
    @endif

    {{-- Ringkasan Nominal Pembayaran --}}
    <h2 class="h6 fw-bold text-uppercase text-muted mb-3" style="letter-spacing: 0.04em;">Ringkasan Biaya</h2>
    <div class="row g-3 mb-4">
        <div class="col-6 col-md-3">
            <div class="bf-stat-box">
                <div class="small text-muted mb-1">Total Harga</div>
                <div class="fs-5 fw-bold" style="color: var(--bf-green-dark);">Rp {{ number_format((int) $booking->total_price, 0, ',', '.') }}</div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="bf-stat-box">
                <div class="small text-muted mb-1">DP ({{ $booking->dp_percentage }}%)</div>
                <div class="fs-5 fw-bold" style="color: var(--bf-green-dark);">Rp {{ number_format((int) $booking->dp_amount, 0, ',', '.') }}</div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="bf-stat-box">
                <div class="small text-muted mb-1">Jumlah Dibayar (Terverifikasi)</div>
                <div class="fs-5 fw-bold text-success">Rp {{ number_format($eligibility['verified_paid_amount'], 0, ',', '.') }}</div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="bf-stat-box">
                <div class="small text-muted mb-1">Sisa Tagihan</div>
                <div class="fs-5 fw-bold" style="color: var(--bf-green-dark);">Rp {{ number_format($eligibility['remaining_amount'], 0, ',', '.') }}</div>
            </div>
        </div>
    </div>

    @if ($booking->status === \App\Models\Booking::STATUS_PENDING_PAYMENT && $expiresAt)
        <div class="alert alert-warning border-0 small mb-4" role="alert">
            Batas waktu pengajuan pembayaran pelanggan: <strong>{{ $expiresAt->locale('id')->translatedFormat('d F Y, H.i') }} WIB</strong>.
        </div>
    @endif

    {{-- Panel Aksi Staf Berdasarkan Status --}}
    @if ($eligibility['can_confirm'] || $eligibility['can_reject'] || $eligibility['can_process_cancellation'])
        <div class="rounded-3 p-3 p-md-4 border" style="background-color: var(--bf-bg-light); border-color: var(--bf-border);">
            <h2 class="h6 fw-bold mb-2" style="color: var(--bf-green-dark);">Tindakan Admin / Kasir</h2>

            @if ($eligibility['can_process_cancellation'])
                <div class="alert alert-warning border-0 mb-3" role="alert">
                    <div class="fw-bold mb-1">Permintaan Pembatalan dari Pelanggan</div>
                    <div class="small mb-1">
                        <strong>Alasan pelanggan:</strong> {{ $booking->cancellation_reason ?: '-' }}
                    </div>
                    @if ($cancelRequestedAt)
                        <div class="small text-muted mb-1">
                            Diajukan pada: {{ $cancelRequestedAt->locale('id')->translatedFormat('d F Y, H.i') }} WIB
                        </div>
                    @endif
                    @if ($eligibility['verified_paid_amount'] > 0)
                        <div class="small text-danger fw-semibold mt-2">
                            Catatan: Sudah terdapat pembayaran terverifikasi sebesar Rp {{ number_format($eligibility['verified_paid_amount'], 0, ',', '.') }}. Penanganan pengembalian dana dilakukan manual (tidak ada refund otomatis).
                        </div>
                    @endif
                </div>

                <div class="d-flex flex-wrap gap-2">
                    <button
                        type="button"
                        class="btn btn-danger fw-semibold"
                        data-bs-toggle="modal"
                        data-bs-target="#approveCancellationModal"
                    >
                        Setujui Pembatalan
                    </button>
                    <button
                        type="button"
                        class="btn bf-btn-dark"
                        data-bs-toggle="modal"
                        data-bs-target="#rejectCancellationModal"
                    >
                        Tolak Pembatalan
                    </button>
                </div>
            @else
                @if (! $eligibility['can_confirm'] && $eligibility['confirm_block_reason'])
                    <div class="alert alert-info border-0 small mb-3" role="alert">
                        {{ $eligibility['confirm_block_reason'] }}
                    </div>
                @endif

                <div class="d-flex flex-wrap gap-2">
                    @if ($eligibility['can_confirm'])
                        <form method="POST" action="{{ route('staff.bookings.confirm', $booking) }}" class="m-0">
                            @csrf
                            <button type="submit" class="btn bf-btn-lime">
                                Konfirmasi Booking ({{ \App\Models\Booking::labelForStatus($eligibility['confirm_target_status']) }})
                            </button>
                        </form>
                    @endif

                    @if ($eligibility['can_reject'])
                        <button
                            type="button"
                            class="btn btn-outline-danger fw-semibold"
                            data-bs-toggle="modal"
                            data-bs-target="#rejectBookingModal"
                        >
                            Tolak Booking
                        </button>
                    @endif
                </div>
            @endif
        </div>
    @elseif ($eligibility['confirm_block_reason'] && in_array($booking->status, [\App\Models\Booking::STATUS_PENDING_PAYMENT, \App\Models\Booking::STATUS_DP_PAID], true))
        <div class="alert alert-light border small mb-0" role="alert">
            <strong>Status Konfirmasi:</strong> {{ $eligibility['confirm_block_reason'] }}
        </div>
    @endif
</div>

{{-- Catat Pembayaran Tunai Langsung (Kasir/Admin) --}}
@if ($cashEligibility['eligible'])
    <section class="bf-card shadow-sm p-4 mb-4" aria-labelledby="catat-tunai-heading">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
            <div>
                <h2 id="catat-tunai-heading" class="h6 fw-bold text-uppercase text-muted mb-1" style="letter-spacing: 0.04em;">
                    Catat Pembayaran Tunai di Kasir
                </h2>
                <div class="small text-muted">
                    Nominal dihitung otomatis oleh sistem berdasarkan tagihan booking dan pembayaran yang sudah terverifikasi.
                </div>
            </div>
            <span class="badge {{ $booking->paymentSummaryBadgeClass() }}">{{ $booking->paymentSummaryStatusLabel() }}</span>
        </div>

        <form method="POST" action="{{ route('staff.payments.cash.store') }}" class="row g-3 align-items-end">
            @csrf
            <input type="hidden" name="booking_id" value="{{ $booking->id }}">
            <input type="hidden" name="redirect_to" value="booking">

            <div class="col-12 col-md-5">
                <label for="bookingCashPaymentType" class="form-label small fw-semibold text-muted mb-1">
                    Pilih Jenis Pembayaran Tunai <span class="text-danger">*</span>
                </label>
                <select
                    id="bookingCashPaymentType"
                    name="payment_type"
                    required
                    class="form-select @error('payment_type', 'recordCashPayment') is-invalid @enderror"
                >
                    @foreach ($cashEligibility['options'] as $typeKey => $meta)
                        <option value="{{ $typeKey }}" @selected(old('payment_type') === $typeKey)>
                            {{ $meta['label'] }} &mdash; Rp {{ number_format((int) $meta['amount'], 0, ',', '.') }}
                        </option>
                    @endforeach
                </select>
                @error('payment_type', 'recordCashPayment')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="col-12 col-md-4">
                <label for="bookingCashNotes" class="form-label small fw-semibold text-muted mb-1">
                    Catatan Kasir (Opsional)
                </label>
                <input
                    type="text"
                    id="bookingCashNotes"
                    name="notes"
                    maxlength="500"
                    value="{{ old('notes') }}"
                    class="form-control @error('notes', 'recordCashPayment') is-invalid @enderror"
                    placeholder="Contoh: Diterima tunai di meja kasir"
                >
                @error('notes', 'recordCashPayment')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="col-12 col-md-3">
                <button type="submit" class="btn bf-btn-lime w-100">
                    Catat &amp; Verifikasi Tunai
                </button>
            </div>
        </form>
    </section>
@endif

<div class="row g-4">
    {{-- Riwayat Pembayaran --}}
    <div class="col-12 col-xl-6">
        <section class="bf-card shadow-sm p-4 h-100" aria-labelledby="riwayat-pembayaran-heading">
            <h2 id="riwayat-pembayaran-heading" class="h6 fw-bold text-uppercase text-muted mb-3" style="letter-spacing: 0.04em;">
                Riwayat Pembayaran
            </h2>

            @if ($booking->payments->isNotEmpty())
                <div class="d-flex flex-column gap-3">
                    @foreach ($booking->payments as $payment)
                        @php
                            $paymentTime = ($payment->verified_at ?? $payment->rejected_at ?? $payment->paid_at ?? $payment->created_at)?->copy()->timezone($tz);
                            $isPendingTransfer = $payment->payment_method === \App\Models\Payment::METHOD_BANK_TRANSFER
                                && $payment->status === \App\Models\Payment::STATUS_PENDING_VERIFICATION;
                            $isAwaitingCash = $payment->payment_method === \App\Models\Payment::METHOD_CASH
                                && $payment->status === \App\Models\Payment::STATUS_AWAITING_CASH;
                        @endphp
                        <div class="rounded-3 p-3 border" style="background-color: var(--bf-bg-light); border-color: var(--bf-border);">
                            <div class="d-flex flex-wrap align-items-start justify-content-between gap-2 mb-2">
                                <div>
                                    <div class="d-flex flex-wrap align-items-center gap-2">
                                        <a href="{{ route('staff.payments.show', $payment) }}" class="fw-bold small text-decoration-none" style="color: var(--bf-green-dark);">
                                            {{ $payment->payment_code }}
                                        </a>
                                        <span class="badge {{ $payment->statusBadgeClass() }}">{{ $payment->statusLabel() }}</span>
                                    </div>
                                    <div class="small text-muted mt-1">
                                        {{ $payment->typeLabel() }} &bull; {{ $payment->methodLabel() }}
                                    </div>
                                </div>
                                <div class="text-sm-end">
                                    <div class="fw-bold" style="color: var(--bf-green-dark);">
                                        Rp {{ number_format((int) $payment->amount, 0, ',', '.') }}
                                    </div>
                                    <div class="small text-muted">
                                        {{ $paymentTime?->format('d/m/Y H:i') ?? '-' }} WIB
                                    </div>
                                </div>
                            </div>

                            @if ($payment->bank_name)
                                <div class="small text-muted mb-2">
                                    Rekening: {{ $payment->bank_name }} &mdash; {{ $payment->account_number }} (a.n. {{ $payment->account_holder }})
                                </div>
                            @endif

                            @if ($payment->verifiedBy)
                                <div class="small text-muted mb-2">
                                    Diproses oleh: <strong>{{ $payment->verifiedBy->name }}</strong>
                                    @if ($payment->verified_at)
                                        ({{ $payment->verified_at->copy()->timezone($tz)->format('d/m/Y H:i') }} WIB)
                                    @elseif ($payment->rejected_at)
                                        ({{ $payment->rejected_at->copy()->timezone($tz)->format('d/m/Y H:i') }} WIB)
                                    @endif
                                </div>
                            @endif

                            @if ($payment->rejection_reason)
                                <div class="small text-danger mb-2">
                                    Alasan penolakan pembayaran: {{ $payment->rejection_reason }}
                                </div>
                            @endif

                            @if ($payment->notes)
                                <div class="small text-muted mb-2">
                                    Catatan: {{ $payment->notes }}
                                </div>
                            @endif

                            <div class="pt-2 border-top d-flex flex-column gap-2">
                                @if ($payment->proof_path)
                                    <div>
                                        <div class="small fw-semibold mb-2" style="color: var(--bf-green-dark);">Bukti Transfer (Privat)</div>
                                        <a href="{{ route('staff.payments.proof', $payment) }}" target="_blank" rel="noopener noreferrer" class="d-inline-block">
                                            <img
                                                src="{{ route('staff.payments.proof', $payment) }}"
                                                alt="Bukti Transfer {{ $payment->payment_code }}"
                                                class="bf-proof-thumb img-fluid"
                                            >
                                        </a>
                                    </div>
                                @elseif ($payment->payment_method === \App\Models\Payment::METHOD_CASH)
                                    <span class="small text-muted">Tidak memerlukan bukti transfer (Bayar di Tempat).</span>
                                @else
                                    <span class="small text-muted">Tidak ada bukti transfer.</span>
                                @endif

                                <div class="d-flex flex-wrap align-items-center gap-2 pt-1">
                                    <a href="{{ route('staff.payments.show', $payment) }}" class="btn btn-sm btn-outline-secondary">
                                        Detail Pembayaran
                                    </a>

                                    @if ($isPendingTransfer && ! $bookingPaymentBlocked)
                                        <form method="POST" action="{{ route('staff.payments.verify', $payment) }}" class="m-0">
                                            @csrf
                                            <input type="hidden" name="redirect_to" value="booking">
                                            <button type="submit" class="btn btn-sm bf-btn-lime">
                                                Verifikasi Pembayaran
                                            </button>
                                        </form>
                                    @endif

                                    @if ($isPendingTransfer)
                                        <button
                                            type="button"
                                            class="btn btn-sm btn-outline-danger fw-semibold"
                                            data-bs-toggle="modal"
                                            data-bs-target="#rejectTransferModal"
                                            data-reject-action="{{ route('staff.payments.reject', $payment) }}"
                                            data-payment-code="{{ $payment->payment_code }}"
                                        >
                                            Tolak Pembayaran
                                        </button>
                                    @endif

                                    @if ($isAwaitingCash && ! $bookingPaymentBlocked)
                                        <form method="POST" action="{{ route('staff.payments.cash.confirm', $payment) }}" class="m-0">
                                            @csrf
                                            <input type="hidden" name="redirect_to" value="booking">
                                            <button type="submit" class="btn btn-sm bf-btn-lime">
                                                Konfirmasi Pembayaran Tunai
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            @else
                <div class="text-center py-4 text-muted small">
                    Belum ada pengajuan atau riwayat pembayaran untuk booking ini.
                </div>
            @endif
        </section>
    </div>

    {{-- Riwayat Perubahan Status --}}
    <div class="col-12 col-xl-6">
        <section class="bf-card shadow-sm p-4 h-100" aria-labelledby="riwayat-status-heading">
            <h2 id="riwayat-status-heading" class="h6 fw-bold text-uppercase text-muted mb-3" style="letter-spacing: 0.04em;">
                Riwayat Perubahan Status
            </h2>

            @if ($booking->statusHistories->isNotEmpty())
                <div class="d-flex flex-column gap-3">
                    @foreach ($booking->statusHistories as $history)
                        @php
                            $changedAt = $history->created_at?->copy()->timezone($tz);
                            $actorName = $history->changedBy?->name ?? 'Sistem Otomatis';
                            $actorRole = $history->changedBy
                                ? match ($history->changedBy->role) {
                                    \App\Models\User::ROLE_ADMIN => 'Admin',
                                    \App\Models\User::ROLE_CASHIER => 'Kasir',
                                    default => 'Pelanggan',
                                }
                                : 'Sistem';
                        @endphp
                        <div class="rounded-3 p-3 border bg-white">
                            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2">
                                <div class="d-flex flex-wrap align-items-center gap-2">
                                    <span class="badge {{ $history->oldStatusBadgeClass() }}">{{ $history->oldStatusLabel() }}</span>
                                    <span class="small text-muted">&rarr;</span>
                                    <span class="badge {{ $history->newStatusBadgeClass() }}">{{ $history->newStatusLabel() }}</span>
                                </div>
                                <span class="small text-muted">
                                    {{ $changedAt?->format('d/m/Y H:i') ?? '-' }} WIB
                                </span>
                            </div>

                            <div class="small mb-1">
                                <span class="text-muted">Oleh:</span>
                                <strong>{{ $actorName }}</strong>
                                <span class="badge text-bg-light border ms-1">{{ $actorRole }}</span>
                            </div>

                            @if ($history->reason)
                                <div class="small text-danger mt-1">
                                    <strong>Alasan:</strong> {{ $history->reason }}
                                </div>
                            @endif

                            @if ($history->notes)
                                <div class="small text-muted mt-1">
                                    {{ $history->notes }}
                                </div>
                            @endif
                        </div>
                    @endforeach
                </div>
            @else
                <div class="text-center py-4 text-muted small">
                    Belum ada catatan riwayat perubahan status untuk booking ini.
                </div>
            @endif
        </section>
    </div>
</div>

{{-- Modal Tolak Booking --}}
@if ($eligibility['can_reject'])
    <div class="modal fade" id="rejectBookingModal" tabindex="-1" aria-labelledby="rejectBookingModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <form method="POST" action="{{ route('staff.bookings.reject', $booking) }}">
                    @csrf
                    <div class="modal-header">
                        <h3 class="modal-title h5 fw-bold" id="rejectBookingModalLabel">Tolak Booking {{ $booking->booking_code }}</h3>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                    </div>
                    <div class="modal-body">
                        <p class="small text-muted">
                            Penolakan akan mengubah status booking menjadi <strong>Ditolak</strong> dan melepaskan jadwal lapangan. Data booking serta riwayat pembayaran tetap disimpan.
                        </p>

                        @if ($eligibility['verified_paid_amount'] > 0)
                            <div class="alert alert-warning small" role="alert">
                                Booking ini memiliki pembayaran terverifikasi sebesar <strong>Rp {{ number_format($eligibility['verified_paid_amount'], 0, ',', '.') }}</strong>. Pengembalian dana ditangani secara manual (tidak otomatis).
                            </div>
                        @endif

                        <div class="mb-0">
                            <label for="rejectBookingReason" class="form-label fw-semibold">Alasan Penolakan <span class="text-danger">*</span></label>
                            <textarea
                                id="rejectBookingReason"
                                name="reason"
                                rows="3"
                                minlength="5"
                                maxlength="500"
                                required
                                class="form-control @error('reason', 'rejectBooking') is-invalid @enderror"
                                placeholder="Tuliskan alasan penolakan yang jelas (minimal 5 karakter)..."
                            >{{ old('reason') }}</textarea>
                            @error('reason', 'rejectBooking')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-danger fw-semibold">Tolak Booking</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endif

{{-- Modal Setujui & Tolak Permintaan Pembatalan --}}
@if ($eligibility['can_process_cancellation'])
    <div class="modal fade" id="approveCancellationModal" tabindex="-1" aria-labelledby="approveCancellationModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <form method="POST" action="{{ route('staff.bookings.cancel-approve', $booking) }}">
                    @csrf
                    <div class="modal-header">
                        <h3 class="modal-title h5 fw-bold" id="approveCancellationModalLabel">Setujui Pembatalan {{ $booking->booking_code }}</h3>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                    </div>
                    <div class="modal-body">
                        <p class="small text-muted">
                            Status booking akan berubah menjadi <strong>Dibatalkan</strong> dan slot jadwal akan dilepaskan kembali.
                        </p>
                        <div class="mb-0">
                            <label for="approveCancellationNotes" class="form-label fw-semibold">Catatan Staf (Opsional)</label>
                            <textarea
                                id="approveCancellationNotes"
                                name="notes"
                                rows="3"
                                maxlength="500"
                                class="form-control @error('notes', 'approveCancellation') is-invalid @enderror"
                                placeholder="Catatan tambahan jika diperlukan..."
                            >{{ old('notes') }}</textarea>
                            @error('notes', 'approveCancellation')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-danger fw-semibold">Ya, Setujui Pembatalan</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="modal fade" id="rejectCancellationModal" tabindex="-1" aria-labelledby="rejectCancellationModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <form method="POST" action="{{ route('staff.bookings.cancel-reject', $booking) }}">
                    @csrf
                    <div class="modal-header">
                        <h3 class="modal-title h5 fw-bold" id="rejectCancellationModalLabel">Tolak Pembatalan {{ $booking->booking_code }}</h3>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                    </div>
                    <div class="modal-body">
                        <p class="small text-muted">
                            Jika permintaan pembatalan ditolak, status booking akan dikembalikan ke
                            <strong>{{ \App\Models\Booking::labelForStatus((string) $eligibility['cancellation_restore_status']) }}</strong>.
                        </p>
                        <div class="mb-0">
                            <label for="rejectCancellationReason" class="form-label fw-semibold">Alasan Penolakan Pembatalan <span class="text-danger">*</span></label>
                            <textarea
                                id="rejectCancellationReason"
                                name="reason"
                                rows="3"
                                minlength="5"
                                maxlength="500"
                                required
                                class="form-control @error('reason', 'rejectCancellation') is-invalid @enderror"
                                placeholder="Tuliskan alasan penolakan pembatalan (minimal 5 karakter)..."
                            >{{ old('reason') }}</textarea>
                            @error('reason', 'rejectCancellation')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn bf-btn-dark">Tolak Pembatalan</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endif
{{-- Modal Tolak Bukti Transfer dari Halaman Detail Booking --}}
@php
    $pendingTransferForReject = $booking->payments->first(function (\App\Models\Payment $item): bool {
        return $item->payment_method === \App\Models\Payment::METHOD_BANK_TRANSFER
            && $item->status === \App\Models\Payment::STATUS_PENDING_VERIFICATION;
    });
@endphp
@if ($pendingTransferForReject)
    <div class="modal fade" id="rejectTransferModal" tabindex="-1" aria-labelledby="rejectTransferModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <form id="rejectTransferForm" method="POST" action="{{ route('staff.payments.reject', $pendingTransferForReject) }}">
                    @csrf
                    <input type="hidden" name="redirect_to" value="booking">
                    <div class="modal-header">
                        <h3 class="modal-title h5 fw-bold" id="rejectTransferModalLabel">
                            Tolak Bukti Transfer <span id="rejectTransferCode">{{ $pendingTransferForReject->payment_code }}</span>
                        </h3>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                    </div>
                    <div class="modal-body">
                        <p class="small text-muted">
                            Pembayaran akan berstatus <strong>Ditolak</strong> tanpa menambah jumlah dibayar, dan bukti transfer tetap disimpan sebagai riwayat.
                        </p>
                        <div class="mb-0">
                            <label for="rejectTransferReason" class="form-label fw-semibold">Alasan Penolakan <span class="text-danger">*</span></label>
                            <textarea
                                id="rejectTransferReason"
                                name="reason"
                                rows="3"
                                minlength="5"
                                maxlength="500"
                                required
                                class="form-control @error('reason', 'rejectTransfer') is-invalid @enderror"
                                placeholder="Tuliskan alasan penolakan bukti transfer (minimal 5 karakter)..."
                            >{{ old('reason') }}</textarea>
                            @error('reason', 'rejectTransfer')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-danger fw-semibold">Tolak Pembayaran</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endif
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const rejectTransferModalEl = document.getElementById('rejectTransferModal');
        const rejectTransferForm = document.getElementById('rejectTransferForm');
        const rejectTransferCode = document.getElementById('rejectTransferCode');

        if (rejectTransferModalEl && rejectTransferForm) {
            rejectTransferModalEl.addEventListener('show.bs.modal', function (event) {
                const trigger = event.relatedTarget;
                if (!trigger) {
                    return;
                }
                const actionUrl = trigger.getAttribute('data-reject-action');
                const code = trigger.getAttribute('data-payment-code');
                if (actionUrl) {
                    rejectTransferForm.setAttribute('action', actionUrl);
                }
                if (code && rejectTransferCode) {
                    rejectTransferCode.textContent = code;
                }
            });
        }

        @if ($rejectHasErrors || $rejectCancelHasErrors || $errors->approveCancellation->any() || $rejectTransferHasErrors)
            if (typeof window.bootstrap === 'undefined') {
                return;
            }

            @if ($rejectHasErrors)
                const rejectEl = document.getElementById('rejectBookingModal');
                if (rejectEl) {
                    new window.bootstrap.Modal(rejectEl).show();
                }
            @elseif ($rejectCancelHasErrors)
                const rejectCancelEl = document.getElementById('rejectCancellationModal');
                if (rejectCancelEl) {
                    new window.bootstrap.Modal(rejectCancelEl).show();
                }
            @elseif ($errors->approveCancellation->any())
                const approveCancelEl = document.getElementById('approveCancellationModal');
                if (approveCancelEl) {
                    new window.bootstrap.Modal(approveCancelEl).show();
                }
            @elseif ($rejectTransferHasErrors)
                if (rejectTransferModalEl) {
                    new window.bootstrap.Modal(rejectTransferModalEl).show();
                }
            @endif
        @endif
    });
</script>
@endpush
