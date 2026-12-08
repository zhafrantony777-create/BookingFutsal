<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable([
    'booking_code',
    'user_id',
    'court_id',
    'start_at',
    'end_at',
    'duration',
    'price_per_hour',
    'total_price',
    'dp_percentage',
    'dp_amount',
    'paid_amount',
    'remaining_amount',
    'payment_expires_at',
    'notes',
    'cancellation_reason',
    'cancellation_requested_at',
])]
class Booking extends Model
{
    use HasFactory;

    public const TIMEZONE = 'Asia/Jakarta';

    public const STATUS_PENDING_CONFIRMATION = 'pending_confirmation';
    public const STATUS_PENDING_PAYMENT = 'pending_payment';
    public const STATUS_DP_PAID = 'dp_paid';
    public const STATUS_CONFIRMED = 'confirmed';
    public const STATUS_CANCELLATION_REQUESTED = 'cancellation_requested';

    public const STATUS_CANCELLED = 'cancelled';
    public const STATUS_EXPIRED = 'expired';
    public const STATUS_COMPLETED = 'completed';
    public const STATUS_REJECTED = 'rejected';

    /**
     * @var list<string>
     */
    public const BLOCKING_STATUSES = [
        self::STATUS_PENDING_CONFIRMATION,
        self::STATUS_PENDING_PAYMENT,
        self::STATUS_DP_PAID,
        self::STATUS_CONFIRMED,
        self::STATUS_CANCELLATION_REQUESTED,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'start_at' => 'datetime',
            'end_at' => 'datetime',
            'duration' => 'integer',
            'price_per_hour' => 'integer',
            'total_price' => 'integer',
            'dp_percentage' => 'integer',
            'dp_amount' => 'integer',
            'paid_amount' => 'integer',
            'remaining_amount' => 'integer',
            'payment_expires_at' => 'datetime',
            'cancellation_requested_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function court(): BelongsTo
    {
        return $this->belongsTo(Court::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function latestPayment(): HasOne
    {
        return $this->hasOne(Payment::class)->latestOfMany();
    }

    public function statusHistories(): HasMany
    {
        return $this->hasMany(BookingStatusHistory::class)
            ->orderByDesc('created_at')
            ->orderByDesc('id');
    }

    public function scopeBlocking(Builder $query): Builder
    {
        return $query->whereIn('status', self::BLOCKING_STATUSES);
    }

    public function scopeOverlapping(Builder $query, CarbonInterface $startAt, CarbonInterface $endAt): Builder
    {
        return $query
            ->where('start_at', '<', $endAt)
            ->where('end_at', '>', $startAt);
    }

    public function verifiedPaidAmount(): int
    {
        if ($this->relationLoaded('payments')) {
            return (int) $this->payments
                ->where('status', Payment::STATUS_VERIFIED)
                ->sum('amount');
        }

        return (int) $this->payments()
            ->where('status', Payment::STATUS_VERIFIED)
            ->sum('amount');
    }

    public function computedRemainingAmount(): int
    {
        return max(0, (int) $this->total_price - $this->verifiedPaidAmount());
    }

    public function paymentSummaryStatusLabel(): string
    {
        $verifiedPaid = $this->verifiedPaidAmount();
        $totalPrice = (int) $this->total_price;
        $dpAmount = (int) $this->dp_amount;

        if ($verifiedPaid <= 0) {
            return 'Belum Bayar';
        }

        if ($totalPrice > 0 && $verifiedPaid >= $totalPrice) {
            return 'Lunas';
        }

        if ($dpAmount > 0 && $verifiedPaid === $dpAmount) {
            return 'DP Terbayar';
        }

        return 'Sebagian';
    }

    public function paymentSummaryBadgeClass(): string
    {
        return match ($this->paymentSummaryStatusLabel()) {
            'Lunas' => 'text-bg-success',
            'DP Terbayar', 'Sebagian' => 'text-bg-info',
            default => 'text-bg-warning',
        };
    }

    public function canRequestCancellation(?CarbonInterface $referenceTime = null): bool
    {
        if (! in_array($this->status, [
            self::STATUS_PENDING_PAYMENT,
            self::STATUS_PENDING_CONFIRMATION,
            self::STATUS_DP_PAID,
            self::STATUS_CONFIRMED,
        ], true)) {
            return false;
        }

        if ($this->start_at === null) {
            return false;
        }

        $now = $referenceTime ?? now(self::TIMEZONE);

        return $this->start_at->greaterThan($now);
    }

    public static function labelForStatus(string $status): string
    {
        return match ($status) {
            self::STATUS_PENDING_CONFIRMATION => 'Menunggu Konfirmasi',
            self::STATUS_PENDING_PAYMENT => 'Menunggu Pembayaran',
            self::STATUS_DP_PAID => 'DP Terbayar',
            self::STATUS_CONFIRMED => 'Terkonfirmasi',
            self::STATUS_CANCELLATION_REQUESTED => 'Pengajuan Pembatalan',
            self::STATUS_CANCELLED => 'Dibatalkan',
            self::STATUS_EXPIRED => 'Kedaluwarsa',
            self::STATUS_COMPLETED => 'Selesai',
            self::STATUS_REJECTED => 'Ditolak',
            default => ucwords(str_replace('_', ' ', $status)),
        };
    }

    public static function badgeClassForStatus(string $status): string
    {
        return match ($status) {
            self::STATUS_PENDING_CONFIRMATION => 'text-bg-info',
            self::STATUS_PENDING_PAYMENT => 'text-bg-warning',
            self::STATUS_DP_PAID, self::STATUS_CONFIRMED => 'text-bg-success',
            self::STATUS_CANCELLATION_REQUESTED => 'text-bg-warning',
            self::STATUS_CANCELLED, self::STATUS_REJECTED => 'text-bg-danger',
            self::STATUS_EXPIRED, self::STATUS_COMPLETED => 'text-bg-secondary',
            default => 'text-bg-secondary',
        };
    }

    public function statusLabel(): string
    {
        return self::labelForStatus((string) $this->status);
    }

    public function statusBadgeClass(): string
    {
        return self::badgeClassForStatus((string) $this->status);
    }
}
