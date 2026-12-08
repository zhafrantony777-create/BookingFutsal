@extends('layouts.staff')

@section('title', 'Detail Pembayaran ' . ($payment->payment_code ?? '') . ' - BookingFutsal')
@section('page-title', 'Detail Pembayaran')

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

    .bf-proof-image {
        max-height: 460px;
        border-radius: 0.65rem;
        border: 1px solid var(--bf-border);
        background-color: #FFFFFF;
        object-fit: contain;
    }
</style>
@endpush

@section('content')
@php
    $tz = \App\Models\Booking::TIMEZONE;
    $booking = $payment->booking;
    $createdAt = $payment->created_at?->copy()->timezone($tz);
    $paidAt = $payment->paid_at?->copy()->timezone($tz);
    $verifiedAt = $payment->verified_at?->copy()->timezone($tz);
    $rejectedAt = $payment->rejected_at?->copy()->timezone($tz);
    $startAt = $booking?->start_at?->copy()->timezone($tz);
    $endAt = $booking?->end_at?->copy()->timezone($tz);

    $rejectHasErrors = $errors->rejectTransfer->any();
    $confirmCashHasErrors = $errors->confirmCashPayment->any();

    $verifiedPaidAmount = $booking ? $booking->verifiedPaidAmount() : 0;
    $remainingAmount = $booking ? $booking->computedRemainingAmount() : 0;
@endphp

<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
    <a href="{{ route('staff.payments.index') }}" class="text-decoration-none fw-semibold small d-inline-flex align-items-center gap-1" style="color: var(--bf-green-dark);">
        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" viewBox="0 0 16 16" aria-hidden="true">
            <path fill-rule="evenodd" d="M15 8a.5.5 0 0 0-.5-.5H2.707l3.147-3.146a.5.5 0 1 0-.708-.708l-4 4a.5.5 0 0 0 0 .708l4 4a.5.5 0 0 0 .708-.708L2.707 8.5H14.5A.5.5 0 0 0 15 8"/>
        </svg>
        <span>Kembali ke Daftar Pembayaran</span>
    </a>

    @if ($booking)
        <a href="{{ route('staff.bookings.show', $booking) }}" class="btn btn-sm btn-outline-secondary">
            Buka Detail Booking {{ $booking->booking_code }}
        </a>
    @endif
</div>

@if (session('success'))
    <div class="alert alert-success border-0 shadow-sm mb-4" role="alert">
        {{ session('success') }}
    </div>
@endif

@if ($errors->any() || $rejectHasErrors || $confirmCashHasErrors)
    <div class="alert alert-danger border-0 shadow-sm mb-4" role="alert">
        <div class="fw-bold mb-1">Tindakan pembayaran tidak dapat diproses:</div>
        <ul class="mb-0 ps-3 small">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
            @foreach ($errors->rejectTransfer->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
            @foreach ($errors->confirmCashPayment->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

<div class="bf-card shadow-sm p-4 mb-4">
    <div class="d-flex flex-wrap align-items-start justify-content-between gap-3 pb-3 mb-4 border-bottom">
        <div>
            <div class="small text-muted mb-1">Kode Pembayaran</div>
            <h1 class="h3 fw-bold mb-1" style="color: var(--bf-green-dark);">{{ $payment->payment_code }}</h1>
            <div class="small text-muted">
                Dibuat pada {{ $createdAt?->locale('id')->translatedFormat('d F Y, H.i') ?? '-' }} WIB
            </div>
        </div>

        <span class="badge {{ $payment->statusBadgeClass() }} px-3 py-2 fs-6">
            {{ $payment->statusLabel() }}
        </span>
    </div>

    <div class="row g-4 mb-4">
        {{-- Rincian Pembayaran --}}
        <div class="col-12 col-lg-6">
            <div class="bf-stat-box">
                <h2 class="h6 fw-bold text-uppercase text-muted mb-3" style="letter-spacing: 0.04em;">Informasi Pembayaran</h2>
                <dl class="row small mb-0">
                    <dt class="col-sm-5 text-muted fw-normal mb-2">Nominal Pembayaran</dt>
                    <dd class="col-sm-7 fw-bold fs-6 mb-2" style="color: var(--bf-green-dark);">
                        Rp {{ number_format((int) $payment->amount, 0, ',', '.') }}
                    </dd>

                    <dt class="col-sm-5 text-muted fw-normal mb-2">Jenis Pembayaran</dt>
                    <dd class="col-sm-7 fw-semibold mb-2">{{ $payment->typeLabel() }}</dd>

                    <dt class="col-sm-5 text-muted fw-normal mb-2">Metode Pembayaran</dt>
                    <dd class="col-sm-7 fw-semibold mb-2">{{ $payment->methodLabel() }}</dd>

                    <dt class="col-sm-5 text-muted fw-normal mb-2">Waktu Bayar / Ajuan</dt>
                    <dd class="col-sm-7 mb-2">{{ $paidAt?->locale('id')->translatedFormat('d F Y, H.i') ?? '-' }} {{ $paidAt ? 'WIB' : '' }}</dd>

                    <dt class="col-sm-5 text-muted fw-normal mb-2">Waktu Verifikasi</dt>
                    <dd class="col-sm-7 mb-2">{{ $verifiedAt?->locale('id')->translatedFormat('d F Y, H.i') ?? '-' }} {{ $verifiedAt ? 'WIB' : '' }}</dd>

                    <dt class="col-sm-5 text-muted fw-normal mb-2">Waktu Ditolak</dt>
                    <dd class="col-sm-7 mb-2">{{ $rejectedAt?->locale('id')->translatedFormat('d F Y, H.i') ?? '-' }} {{ $rejectedAt ? 'WIB' : '' }}</dd>

                    <dt class="col-sm-5 text-muted fw-normal mb-0">Diproses Oleh</dt>
                    <dd class="col-sm-7 fw-semibold mb-0">{{ $payment->verifiedBy?->name ?? '-' }}</dd>
                </dl>
            </div>
        </div>

        {{-- Informasi Booking & Pelanggan --}}
        <div class="col-12 col-lg-6">
            <div class="bf-stat-box">
                <h2 class="h6 fw-bold text-uppercase text-muted mb-3" style="letter-spacing: 0.04em;">Informasi Booking &amp; Pelanggan</h2>
                @if ($booking)
                    <dl class="row small mb-0">
                        <dt class="col-sm-5 text-muted fw-normal mb-2">Kode Booking</dt>
                        <dd class="col-sm-7 fw-bold mb-2">
                            <a href="{{ route('staff.bookings.show', $booking) }}" class="text-decoration-none" style="color: var(--bf-green-dark);">
                                {{ $booking->booking_code }}
                            </a>
                        </dd>

                        <dt class="col-sm-5 text-muted fw-normal mb-2">Status Booking</dt>
                        <dd class="col-sm-7 mb-2">
                            <span class="badge {{ $booking->statusBadgeClass() }}">{{ $booking->statusLabel() }}</span>
                            <span class="badge {{ $booking->paymentSummaryBadgeClass() }} ms-1">{{ $booking->paymentSummaryStatusLabel() }}</span>
                        </dd>

                        <dt class="col-sm-5 text-muted fw-normal mb-2">Nama Pelanggan</dt>
                        <dd class="col-sm-7 fw-semibold mb-2">{{ $payment->user?->name ?? $booking->user?->name ?? '-' }}</dd>

                        <dt class="col-sm-5 text-muted fw-normal mb-2">Nomor HP</dt>
                        <dd class="col-sm-7 mb-2">{{ $payment->user?->phone ?? $booking->user?->phone ?? '-' }}</dd>

                        <dt class="col-sm-5 text-muted fw-normal mb-2">Lapangan</dt>
                        <dd class="col-sm-7 fw-semibold mb-2">{{ $booking->court?->name ?? '-' }}</dd>

                        <dt class="col-sm-5 text-muted fw-normal mb-2">Jadwal Bermain</dt>
                        <dd class="col-sm-7 mb-2">
                            @if ($startAt && $endAt)
                                {{ $startAt->locale('id')->translatedFormat('d M Y') }}, {{ $startAt->format('H:i') }}&ndash;{{ $endAt->format('H:i') }} WIB
                            @else
                                -
                            @endif
                        </dd>

                        <dt class="col-sm-5 text-muted fw-normal mb-0">Ringkasan Tagihan</dt>
                        <dd class="col-sm-7 mb-0">
                            Total Rp {{ number_format((int) $booking->total_price, 0, ',', '.') }} &bull;
                            Dibayar Rp {{ number_format($verifiedPaidAmount, 0, ',', '.') }} &bull;
                            Sisa Rp {{ number_format($remainingAmount, 0, ',', '.') }}
                        </dd>
                    </dl>
                @else
                    <div class="small text-muted">Data booking tidak ditemukan.</div>
                @endif
            </div>
        </div>
    </div>

    {{-- Rekening Tujuan & Catatan --}}
    @if ($payment->bank_name || $payment->rejection_reason || $payment->notes)
        <div class="row g-3 mb-4">
            @if ($payment->bank_name)
                <div class="col-12 col-md-6">
                    <div class="rounded-3 p-3 border h-100" style="background-color: #FFFFFF; border-color: var(--bf-border);">
                        <div class="small fw-bold text-muted mb-1">Rekening Bank Tujuan (Snapshot)</div>
                        <div class="fw-bold" style="color: var(--bf-green-dark);">{{ $payment->bank_name }}</div>
                        <div class="small">{{ $payment->account_number }} &bull; a.n. {{ $payment->account_holder }}</div>
                    </div>
                </div>
            @endif

            @if ($payment->rejection_reason || $payment->notes)
                <div class="col-12 {{ $payment->bank_name ? 'col-md-6' : '' }}">
                    <div class="rounded-3 p-3 border h-100" style="background-color: #FFFFFF; border-color: var(--bf-border);">
                        @if ($payment->rejection_reason)
                            <div class="small fw-bold text-danger mb-1">Alasan Penolakan</div>
                            <div class="small text-danger mb-2">{{ $payment->rejection_reason }}</div>
                        @endif
                        @if ($payment->notes)
                            <div class="small fw-bold text-muted mb-1">Catatan</div>
                            <div class="small mb-0">{{ $payment->notes }}</div>
                        @endif
                    </div>
                </div>
            @endif
        </div>
    @endif

    {{-- Panel Aksi Staf --}}
    @if ($bookingBlocked && in_array($payment->status, \App\Models\Payment::ACTIVE_STATUSES, true))
        <div class="alert alert-warning border-0 small mb-4" role="alert">
            Booking terkait saat ini berstatus <strong>{{ $booking->statusLabel() }}</strong>. Pembayaran tidak dapat diverifikasi atau dikonfirmasi sebagai pembayaran sah.
            @if ($canRejectTransfer)
                Jika diperlukan, pengajuan bukti transfer tetap dapat ditolak agar tercatat alasannya.
            @endif
        </div>
    @endif

    @if ($canVerifyTransfer || $canRejectTransfer || $canConfirmCash)
        <div class="rounded-3 p-3 p-md-4 border mb-4" style="background-color: var(--bf-bg-light); border-color: var(--bf-border);">
            <h2 class="h6 fw-bold mb-2" style="color: var(--bf-green-dark);">Tindakan Admin / Kasir</h2>

            <div class="d-flex flex-wrap gap-2">
                @if ($canVerifyTransfer)
                    <button
                        type="button"
                        class="btn bf-btn-lime"
                        data-bs-toggle="modal"
                        data-bs-target="#verifyTransferModal"
                    >
                        Verifikasi Pembayaran
                    </button>
                @endif

                @if ($canRejectTransfer)
                    <button
                        type="button"
                        class="btn btn-outline-danger fw-semibold"
                        data-bs-toggle="modal"
                        data-bs-target="#rejectTransferModal"
                    >
                        Tolak Pembayaran
                    </button>
                @endif

                @if ($canConfirmCash)
                    <button
                        type="button"
                        class="btn bf-btn-lime"
                        data-bs-toggle="modal"
                        data-bs-target="#confirmCashModal"
                    >
                        Konfirmasi Pembayaran Tunai
                    </button>
                @endif
            </div>
        </div>
    @endif

    {{-- Preview Bukti Transfer Privat --}}
    <div class="rounded-3 p-3 p-md-4 border" style="background-color: #FFFFFF; border-color: var(--bf-border);">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
            <h2 class="h6 fw-bold mb-0" style="color: var(--bf-green-dark);">Bukti Pembayaran</h2>
            @if ($payment->proof_path)
                <a href="{{ route('staff.payments.proof', $payment) }}" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-outline-secondary">
                    Buka Gambar di Tab Baru
                </a>
            @endif
        </div>

        @if ($payment->proof_path)
            <div class="text-center p-2 rounded-3" style="background-color: var(--bf-bg-light);">
                <img
                    src="{{ route('staff.payments.proof', $payment) }}"
                    alt="Bukti Transfer {{ $payment->payment_code }}"
                    class="bf-proof-image img-fluid"
                >
            </div>
        @elseif ($payment->payment_method === \App\Models\Payment::METHOD_CASH)
            <div class="small text-muted">
                Metode pembayaran ini adalah <strong>Bayar di Tempat (Kasir)</strong> sehingga tidak memerlukan unggahan bukti transfer.
            </div>
        @else
            <div class="small text-muted">Tidak ada bukti transfer yang tersimpan.</div>
        @endif
    </div>
</div>

{{-- Daftar Seluruh Pembayaran pada Booking Terkait --}}
@if ($booking && $booking->payments->isNotEmpty())
    <section class="bf-card shadow-sm p-4" aria-labelledby="booking-payments-heading">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
            <h2 id="booking-payments-heading" class="h6 fw-bold text-uppercase text-muted mb-0" style="letter-spacing: 0.04em;">
                Semua Riwayat Pembayaran Booking {{ $booking->booking_code }}
            </h2>
            <a href="{{ route('staff.bookings.show', $booking) }}" class="small fw-semibold text-decoration-none" style="color: var(--bf-green-dark);">
                Lihat Detail Booking &rarr;
            </a>
        </div>

        <div class="table-responsive">
            <table class="table table-sm align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Kode</th>
                        <th>Jenis &amp; Metode</th>
                        <th>Nominal</th>
                        <th>Status</th>
                        <th>Diproses Oleh</th>
                        <th class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($booking->payments as $item)
                        <tr @class(['table-active' => $item->id === $payment->id])>
                            <td class="fw-semibold" style="color: var(--bf-green-dark);">
                                {{ $item->payment_code }}
                                @if ($item->id === $payment->id)
                                    <span class="badge text-bg-light border ms-1">Sedang Dibuka</span>
                                @endif
                            </td>
                            <td class="small">{{ $item->typeLabel() }} &bull; {{ $item->methodLabel() }}</td>
                            <td class="fw-semibold">Rp {{ number_format((int) $item->amount, 0, ',', '.') }}</td>
                            <td>
                                <span class="badge {{ $item->statusBadgeClass() }}">{{ $item->statusLabel() }}</span>
                            </td>
                            <td class="small text-muted">{{ $item->verifiedBy?->name ?? '-' }}</td>
                            <td class="text-end">
                                @if ($item->id !== $payment->id)
                                    <a href="{{ route('staff.payments.show', $item) }}" class="btn btn-sm btn-outline-secondary">Detail</a>
                                @else
                                    <span class="small text-muted">-</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>
@endif

{{-- Modal Verifikasi Transfer --}}
@if ($canVerifyTransfer)
    <div class="modal fade" id="verifyTransferModal" tabindex="-1" aria-labelledby="verifyTransferModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <form method="POST" action="{{ route('staff.payments.verify', $payment) }}">
                    @csrf
                    <div class="modal-header">
                        <h3 class="modal-title h5 fw-bold" id="verifyTransferModalLabel">Verifikasi Pembayaran {{ $payment->payment_code }}</h3>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                    </div>
                    <div class="modal-body">
                        <p class="small text-muted mb-2">
                            Pastikan mutasi rekening telah menerima dana sebesar:
                        </p>
                        <div class="rounded-3 p-3 border mb-3" style="background-color: var(--bf-bg-light); border-color: var(--bf-border);">
                            <div class="fs-5 fw-bold" style="color: var(--bf-green-dark);">
                                Rp {{ number_format((int) $payment->amount, 0, ',', '.') }}
                            </div>
                            <div class="small text-muted">
                                {{ $payment->typeLabel() }} &bull; {{ $payment->bank_name ?? 'Transfer Bank' }}
                            </div>
                        </div>
                        <p class="small text-muted mb-0">
                            Setelah diverifikasi, total pembayaran booking akan diperbarui. Untuk pembayaran penuh atau pelunasan, booking tetap menunggu konfirmasi jadwal manual oleh Admin/Kasir pada halaman detail booking.
                        </p>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn bf-btn-lime">Ya, Verifikasi Pembayaran</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endif

{{-- Modal Tolak Bukti Transfer --}}
@if ($canRejectTransfer)
    <div class="modal fade" id="rejectTransferModal" tabindex="-1" aria-labelledby="rejectTransferModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <form method="POST" action="{{ route('staff.payments.reject', $payment) }}">
                    @csrf
                    <div class="modal-header">
                        <h3 class="modal-title h5 fw-bold" id="rejectTransferModalLabel">Tolak Bukti Transfer {{ $payment->payment_code }}</h3>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                    </div>
                    <div class="modal-body">
                        <p class="small text-muted">
                            Pembayaran akan berstatus <strong>Ditolak</strong> tanpa menambah jumlah dibayar, dan file bukti transfer tetap disimpan sebagai arsip.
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
                                placeholder="Tuliskan alasan penolakan yang jelas (minimal 5 karakter)..."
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

{{-- Modal Konfirmasi Pembayaran Tunai (Awaiting Cash) --}}
@if ($canConfirmCash)
    <div class="modal fade" id="confirmCashModal" tabindex="-1" aria-labelledby="confirmCashModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <form method="POST" action="{{ route('staff.payments.cash.confirm', $payment) }}">
                    @csrf
                    <div class="modal-header">
                        <h3 class="modal-title h5 fw-bold" id="confirmCashModalLabel">Konfirmasi Tunai {{ $payment->payment_code }}</h3>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                    </div>
                    <div class="modal-body">
                        <div class="rounded-3 p-3 border mb-3" style="background-color: var(--bf-bg-light); border-color: var(--bf-border);">
                            <div class="small text-muted mb-1">Nominal yang Diterima Kasir (Sesuai Tagihan Sistem)</div>
                            <div class="fs-5 fw-bold" style="color: var(--bf-green-dark);">
                                Rp {{ number_format((int) $payment->amount, 0, ',', '.') }}
                            </div>
                            <div class="small text-muted">{{ $payment->typeLabel() }}</div>
                        </div>

                        <div class="mb-0">
                            <label for="confirmCashNotes" class="form-label fw-semibold">Catatan Kasir (Opsional)</label>
                            <textarea
                                id="confirmCashNotes"
                                name="notes"
                                rows="2"
                                maxlength="500"
                                class="form-control @error('notes', 'confirmCashPayment') is-invalid @enderror"
                                placeholder="Catatan penerimaan uang tunai jika diperlukan..."
                            >{{ old('notes') }}</textarea>
                            @error('notes', 'confirmCashPayment')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn bf-btn-lime">Ya, Konfirmasi Tunai Diterima</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endif
@endsection

@push('scripts')
@if ($rejectHasErrors || $confirmCashHasErrors)
<script>
    document.addEventListener('DOMContentLoaded', function () {
        if (typeof window.bootstrap === 'undefined') {
            return;
        }

        @if ($rejectHasErrors)
            const rejectEl = document.getElementById('rejectTransferModal');
            if (rejectEl) {
                new window.bootstrap.Modal(rejectEl).show();
            }
        @elseif ($confirmCashHasErrors)
            const confirmCashEl = document.getElementById('confirmCashModal');
            if (confirmCashEl) {
                new window.bootstrap.Modal(confirmCashEl).show();
            }
        @endif
    });
</script>
@endif
@endpush
