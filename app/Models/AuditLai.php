<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AuditLai extends Model
{
    use HasFactory;

    protected $table = 'audit_lai';

    protected $fillable = [
        'audit_session_id',
        'executive_summary',
        'temuan_utama',
        'analisis',
        'risk_level',
        'rekomendasi',
        'opini_audit',
        'generated_by_ai',
    ];

    protected $casts = [
        'temuan_utama' => 'array',
        'generated_by_ai' => 'boolean',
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
     * Scope untuk filter berdasarkan risk level
     */
    public function scopeByRiskLevel($query, $riskLevel)
    {
        return $query->where('risk_level', $riskLevel);
    }

    /**
     * Scope untuk filter berdasarkan opini
     */
    public function scopeByOpini($query, $opini)
    {
        return $query->where('opini_audit', $opini);
    }

    /**
     * Scope untuk LAI yang di-generate AI
     */
    public function scopeGeneratedByAi($query)
    {
        return $query->where('generated_by_ai', true);
    }
}