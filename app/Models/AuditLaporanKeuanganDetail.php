<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AuditLaporanKeuanganDetail extends Model
{
    protected $fillable = [
        'audit_session_id',
        'akun',
        'neraca',
        'laba_rugi',
        'arus_kas',
        'selisih',
        'status',
        'deskripsi',
        'rekomendasi'
    ];

    public function session(): BelongsTo
    {
        return $this->belongsTo(AuditSession::class, 'audit_session_id');
    }
}