<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'payment_code',
    'booking_id',
    'user_id',
    'bank_account_id',
    'payment_type',
    'payment_method',
    'amount',
    'bank_name',
    'account_holder',
    'account_number',
    'proof_path',
    'proof_hash',
    'status',
    'rejection_reason',
    'paid_at',
    'verified_by',
    'verified_at',
    'rejected_at',
    'notes',
])]
class Payment extends Model
{
    use HasFactory;

    public const TYPE_DP = 'dp';
    public const TYPE_FULL = 'full';
    public const TYPE_REMAINING = 'remaining';

    public const METHOD_BANK_TRANSFER = 'bank_transfer';
    public const METHOD_CASH = 'cash';

    public const STATUS_AWAITING_CASH = 'awaiting_cash';
    public const STATUS_PENDING_VERIFICATION = 'pending_verification';
    public const STATUS_VERIFIED = 'verified';
    public const STATUS_REJECTED = 'rejected';
    public const STATUS_CANCELLED = 'cancelled';

    /**
     * @var list<string>
     */
    public const ACTIVE_STATUSES = [
        self::STATUS_AWAITING_CASH,
        self::STATUS_PENDING_VERIFICATION,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'amount' => 'integer',
            'paid_at' => 'datetime',
            'verified_at' => 'datetime',
            'rejected_at' => 'datetime',
        ];
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function verifiedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function bankAccount(): BelongsTo
    {
        return $this->belongsTo(BankAccount::class, 'bank_account_id');
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            self::STATUS_AWAITING_CASH => 'Menunggu Bayar di Tempat',
            self::STATUS_PENDING_VERIFICATION => 'Menunggu Verifikasi',
            self::STATUS_VERIFIED => 'Terverifikasi',
            self::STATUS_REJECTED => 'Ditolak',
            self::STATUS_CANCELLED => 'Dibatalkan',
            default => ucwords(str_replace('_', ' ', (string) $this->status)),
        };
    }

    public function statusBadgeClass(): string
    {
        return match ($this->status) {
            self::STATUS_AWAITING_CASH => 'text-bg-warning',
            self::STATUS_PENDING_VERIFICATION => 'text-bg-info',
            self::STATUS_VERIFIED => 'text-bg-success',
            self::STATUS_REJECTED => 'text-bg-danger',
            self::STATUS_CANCELLED => 'text-bg-secondary',
            default => 'text-bg-secondary',
        };
    }

    public function typeLabel(): string
    {
        return match ($this->payment_type) {
            self::TYPE_DP => 'DP',
            self::TYPE_FULL => 'Pembayaran Penuh',
            self::TYPE_REMAINING => 'Pelunasan Sisa DP',
            default => ucwords(str_replace('_', ' ', (string) $this->payment_type)),
        };
    }

    public function methodLabel(): string
    {
        return match ($this->payment_method) {
            self::METHOD_BANK_TRANSFER => 'Transfer Bank',
            self::METHOD_CASH => 'Bayar di Tempat (Kasir)',
            default => ucwords(str_replace('_', ' ', (string) $this->payment_method)),
        };
    }
}
