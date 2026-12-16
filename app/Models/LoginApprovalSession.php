<?php

namespace App\Models;

use App\Enums\LoginApprovalStatus;
use Database\Factories\LoginApprovalSessionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'user_id',
    'token_hash',
    'status',
    'ip_address',
    'user_agent',
    'remember',
    'expires_at',
    'approved_at',
])]
class LoginApprovalSession extends Model
{
    /** @use HasFactory<LoginApprovalSessionFactory> */
    use HasFactory;

    /**
     * Pengguna yang memiliki sesi persetujuan login ini.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Apakah persetujuan login masih menunggu tindakan pengguna.
     */
    public function isPending(): bool
    {
        return $this->status === LoginApprovalStatus::Pending;
    }

    /**
     * Apakah persetujuan login sudah diterima.
     */
    public function isApproved(): bool
    {
        return $this->status === LoginApprovalStatus::Approved;
    }

    /**
     * Apakah tautan persetujuan sudah melewati masa berlaku.
     */
    public function isExpired(): bool
    {
        return $this->status === LoginApprovalStatus::Expired || $this->expires_at->isPast();
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => LoginApprovalStatus::class,
            'remember' => 'boolean',
            'expires_at' => 'datetime',
            'approved_at' => 'datetime',
        ];
    }
}
