<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AuditLaporanKeuanganSummary extends Model
{
    protected $fillable = [
        'audit_session_id',
        'check_name',
        'nilai',
        'status',
        'deskripsi'
    ];

    public function session(): BelongsTo
    {
        return $this->belongsTo(AuditSession::class, 'audit_session_id');
    }
}