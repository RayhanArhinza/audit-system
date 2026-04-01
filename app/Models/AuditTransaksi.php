<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AuditTransaksi extends Model
{
    use HasFactory;

    protected $table = 'audit_transaksi';

    protected $fillable = [
        'audit_session_id',
        'data',
        'status',
    ];

    protected $casts = [
        'data' => 'array',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    /**
     * Relasi ke AuditSession
     */
    public function auditSession(): BelongsTo
    {
        return $this->belongsTo(AuditSession::class);
    }

    /**
     * Scope untuk filter berdasarkan status
     */
    public function scopeByStatus($query, $status)
    {
        return $query->where('status', $status);
    }
}