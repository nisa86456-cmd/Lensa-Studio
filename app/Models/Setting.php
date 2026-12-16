<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\WithoutTimestamps;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['key', 'value'])]
#[WithoutTimestamps]
class Setting extends Model
{
    /**
     * Primary key berupa string sehingga tidak auto-increment.
     */
    public $incrementing = false;

    /**
     * Nama kolom primary key.
     *
     * @var string
     */
    protected $primaryKey = 'key';

    /**
     * Tipe data primary key.
     *
     * @var string
     */
    protected $keyType = 'string';

    /**
     * Ambil nilai pengaturan berdasarkan kuncinya.
     */
    public static function get(string $key, ?string $default = null): ?string
    {
        return static::query()->find($key)?->value ?? $default;
    }

    /**
     * Simpan atau perbarui nilai pengaturan berdasarkan kuncinya.
     */
    public static function put(string $key, ?string $value): void
    {
        static::query()->updateOrCreate(['key' => $key], ['value' => $value]);
    }
}
