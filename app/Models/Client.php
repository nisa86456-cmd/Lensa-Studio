<?php

namespace App\Models;

use Database\Factories\ClientFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['name', 'phone', 'email', 'address', 'notes'])]
#[Hidden(['phone_index'])]
class Client extends Model
{
    /** @use HasFactory<ClientFactory> */
    use HasFactory;

    /**
     * Jaga sidik jari telepon tetap selaras dengan nilai terenkripsi.
     */
    protected static function booted(): void
    {
        static::saving(function (Client $client): void {
            $client->phone_index = self::phoneFingerprint($client->phone);
        });
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'name' => 'encrypted',
            'phone' => 'encrypted',
            'email' => 'encrypted',
            'address' => 'encrypted',
            'notes' => 'encrypted',
        ];
    }

    /**
     * Sidik jari telepon untuk pencocokan tanpa membaca data terenkripsi.
     */
    public static function phoneFingerprint(string $phone): string
    {
        return hash_hmac('sha256', $phone, app('encrypter')->getKey());
    }

    /**
     * Batasi query ke klien dengan nomor telepon tertentu.
     */
    #[Scope]
    protected function withPhone(Builder $query, string $phone): void
    {
        $query->where('phone_index', self::phoneFingerprint($phone));
    }

    /**
     * Klien diurutkan berdasarkan nama setelah dekripsi dan difilter kata kunci.
     *
     * @return Collection<int, Client>
     */
    public static function sortedByName(?string $search = null): Collection
    {
        $keyword = $search === null ? '' : mb_strtolower(trim($search));

        return static::query()->get()
            ->when($keyword !== '', fn (Collection $clients) => $clients->filter(
                fn (Client $client): bool => str_contains(mb_strtolower($client->name), $keyword),
            ))
            ->sortBy(fn (Client $client): string => mb_strtolower($client->name))
            ->values();
    }

    /**
     * Booking yang pernah dibuat klien ini.
     */
    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }
}
