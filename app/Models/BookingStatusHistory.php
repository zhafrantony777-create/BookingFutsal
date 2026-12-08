<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'booking_id',
    'old_status',
    'new_status',
    'changed_by',
    'reason',
    'notes',
])]
class BookingStatusHistory extends Model
{
    use HasFactory;

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    public function changedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'changed_by');
    }

    public function oldStatusLabel(): string
    {
        if ($this->old_status === null) {
            return 'Baru Dibuat';
        }

        return Booking::labelForStatus($this->old_status);
    }

    public function newStatusLabel(): string
    {
        return Booking::labelForStatus((string) $this->new_status);
    }

    public function oldStatusBadgeClass(): string
    {
        if ($this->old_status === null) {
            return 'text-bg-light border';
        }

        return Booking::badgeClassForStatus($this->old_status);
    }

    public function newStatusBadgeClass(): string
    {
        return Booking::badgeClassForStatus((string) $this->new_status);
    }
}
