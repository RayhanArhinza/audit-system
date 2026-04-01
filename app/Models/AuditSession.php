<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class AuditSession extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'nama_audit',
        'status',
    ];

    protected $casts = [
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    /**
     * Relasi ke User
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Relasi ke Audit Laporan Keuangan
     */
    public function auditLaporanKeuangan(): HasMany
    {
        return $this->hasMany(AuditLaporanKeuangan::class);
    }

    /**
     * Relasi ke Audit Kas Bank
     */
    public function auditKasBank(): HasMany
    {
        return $this->hasMany(AuditKasBank::class);
    }

    /**
     * Relasi ke Audit Transaksi
     */
    public function auditTransaksi(): HasMany
    {
        return $this->hasMany(AuditTransaksi::class);
    }

    /**
     * Relasi ke Audit Inventory
     */
    public function auditInventory(): HasMany
    {
        return $this->hasMany(AuditInventory::class);
    }

    /**
     * Relasi ke Audit Aset
     */
    public function auditAset(): HasMany
    {
        return $this->hasMany(AuditAset::class);
    }

    /**
     * Relasi ke Audit Pajak
     */
    public function auditPajak(): HasMany
    {
        return $this->hasMany(AuditPajak::class);
    }

    /**
     * Relasi ke Audit Fraud
     */
    public function auditFraud(): HasMany
    {
        return $this->hasMany(AuditFraud::class);
    }

    /**
     * Relasi ke Audit Internal Control
     */
    public function auditInternalControl(): HasMany
    {
        return $this->hasMany(AuditInternalControl::class);
    }

    /**
     * Relasi ke LAI
     */
    public function lai(): HasOne
    {
        return $this->hasOne(AuditLai::class);
    }

    /**
     * Scope untuk filter berdasarkan status
     */
    public function scopeByStatus($query, $status)
    {
        return $query->where('status', $status);
    }

    /**
     * Scope untuk audit yang sedang berjalan
     */
    public function scopeInProgress($query)
    {
        return $query->whereIn('status', ['draft', 'in_progress', 'review']);
    }

    /**
     * Scope untuk audit yang sudah selesai
     */
    public function scopeCompleted($query)
    {
        return $query->where('status', 'completed');
    }
    public function laporanKeuanganDetails()
{
    return $this->hasMany(AuditLaporanKeuanganDetail::class);
}

public function laporanKeuanganSummary()
{
    return $this->hasMany(AuditLaporanKeuanganSummary::class);
}
}