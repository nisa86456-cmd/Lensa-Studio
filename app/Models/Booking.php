<?php

namespace App\Models;

use App\Enums\BookingStatus;
use Database\Factories\BookingFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['client_id', 'package_id', 'session_date', 'session_time', 'price', 'status', 'notes'])]
class Booking extends Model
{
    /** @use HasFactory<BookingFactory> */
    use HasFactory;

    /**
     * Muat relasi klien dan paket secara otomatis pada setiap query.
     *
     * @var list<string>
     */
    protected $with = ['client', 'package'];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'session_date' => 'date',
            'session_time' => 'datetime:H:i',
            'price' => 'integer',
            'status' => BookingStatus::class,
        ];
    }

    /**
     * Klien pemilik booking ini.
     */
    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    /**
     * Paket foto yang dipesan pada booking ini.
     */
    public function package(): BelongsTo
    {
        return $this->belongsTo(Package::class);
    }

    /**
     * Riwayat pembayaran untuk booking ini.
     */
    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    /**
     * Scope query ke sesi yang akan datang dan masih aktif menempati jadwal.
     */
    #[Scope]
    protected function upcoming(Builder $query): void
    {
        $query->whereDate('session_date', '>=', now()->toDateString())
            ->whereIn('status', array_column(BookingStatus::active(), 'value'))
            ->orderBy('session_date')
            ->orderBy('session_time');
    }

    /**
     * Scope query ke booking yang telah selesai atau dibatalkan.
     */
    #[Scope]
    protected function history(Builder $query): void
    {
        $query->whereIn('status', [
            BookingStatus::Completed->value,
            BookingStatus::Cancelled->value,
        ]);
    }
}
