<?php

namespace App\Models;

use App\Enums\BookingStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use Database\Factories\PaymentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['booking_id', 'amount', 'method', 'status', 'paid_at', 'notes'])]
class Payment extends Model
{
    /** @use HasFactory<PaymentFactory> */
    use HasFactory;

    /**
     * Muat relasi booking secara otomatis pada setiap query.
     *
     * @var list<string>
     */
    protected $with = ['booking'];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'amount' => 'integer',
            'method' => PaymentMethod::class,
            'status' => PaymentStatus::class,
            'paid_at' => 'datetime',
            'notes' => 'encrypted',
        ];
    }

    /**
     * Booking yang dibayar oleh pembayaran ini.
     */
    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    /**
     * Tandai pembayaran terkonfirmasi dan naikkan status booking bila masih menunggu.
     */
    public function markConfirmed(): void
    {
        $this->fill([
            'status' => PaymentStatus::Confirmed,
            'paid_at' => now(),
        ])->save();

        if ($this->booking->status === BookingStatus::Pending) {
            $this->booking->fill(['status' => BookingStatus::Confirmed])->save();
        }
    }

    /**
     * Tolak pembayaran tanpa mengubah status booking.
     */
    public function markRejected(): void
    {
        $this->fill(['status' => PaymentStatus::Rejected])->save();
    }
}
