<?php

namespace App\Http\Controllers;

use App\Models\AuditSession;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Services\AuditExcelService;
use Maatwebsite\Excel\Facades\Excel;
use App\Exports\AuditExport;

class AuditController extends Controller
{
    /**
     * =========================
     * AUTHORIZATION
     * =========================
     */
    private function authorizeSession($session)
    {
        if ($session->user_id !== Auth::id()) abort(403);
    }

    /**
     * =========================
     * GET MODEL BY TYPE
     * =========================
     */
    private function getModelByType($type)
    {
        return match ($type) {
            'laporan-keuangan' => \App\Models\AuditLaporanKeuangan::class,
            'kas-bank' => \App\Models\AuditKasBank::class,
            'transaksi' => \App\Models\AuditTransaksi::class,
            'persediaan' => \App\Models\AuditInventory::class,
            'aset' => \App\Models\AuditAset::class,
            'pajak' => \App\Models\AuditPajak::class,
            'fraud' => \App\Models\AuditFraud::class,
            'internal-control' => \App\Models\AuditInternalControl::class,
            default => abort(404, 'Type tidak valid'),
        };
    }

    /**
     * =========================
     * UPLOAD PAGE
     * =========================
     */
    public function upload(AuditSession $session, $type)
    {
        $this->authorizeSession($session);

        $auditTypes = $this->getAuditTypes();
        if (!isset($auditTypes[$type])) abort(404);

        $model = $this->getModelByType($type);

$data = $model::where('audit_session_id', $session->id)->get();

return view('audit.upload', compact('session', 'type', 'auditTypes', 'data'));
    }

    /**
     * =========================
     * PROCESS
     * =========================
     */
    public function process(Request $request, AuditSession $session, $type)
    {
        $this->authorizeSession($session);

        $auditTypes = $this->getAuditTypes();
        if (!isset($auditTypes[$type])) abort(404);

        // VALIDASI FILE
        $rules = [];
        foreach ($auditTypes[$type]['files'] as $file) {
            $rules[$file] = 'required|file|mimes:xlsx,xls';
        }

        $request->validate($rules);

        // SIMPAN FILE
        $paths = [];
        foreach ($auditTypes[$type]['files'] as $file) {
            $paths[$file] = $request->file($file)->store('audits');
        }

        $service = new AuditExcelService();

        // PROCESS & AUDIT
        $parsed = $service->processByType($type, $paths);
        $results = $service->auditByType($type, $parsed);

        // 🔥 AMBIL MODEL SESUAI TYPE
        $model = $this->getModelByType($type);

        // HAPUS DATA LAMA
        $model::where('audit_session_id', $session->id)->delete();

        // SIMPAN DATA BARU
        foreach ($results as $row) {
            $model::create([
                'audit_session_id' => $session->id,
                'data' => json_encode(array_merge([
                    'check' => $row['check'],
                    'description' => $row['description']
                ], $row['data'])),
                'status' => $row['status']
            ]);
        }

        return redirect()->route('audit.result', [$session, $type]);
    }

    /**
     * =========================
     * RESULT
     * =========================
     */
    public function result(AuditSession $session, $type)
    {
        $this->authorizeSession($session);

        $model = $this->getModelByType($type);

        $data = $model::where('audit_session_id', $session->id)->get();

        $hasError = $data->where('status', 'ERROR')->count() > 0;

        $kesimpulan = $hasError
            ? 'Ditemukan anomali, perlu investigasi lebih lanjut'
            : 'Laporan valid dan konsisten';

        return view('audit.result', [
            'session' => $session,
            'type' => $type,
            'results' => [
                'details' => $data,
                'kesimpulan' => $kesimpulan
            ],
            'details' => $data
        ]);
    }

    /**
     * =========================
     * DOWNLOAD
     * =========================
     */
    public function download(AuditSession $session, $type)
    {
        $this->authorizeSession($session);

        $model = $this->getModelByType($type);

        $data = $model::where('audit_session_id', $session->id)->get();

        if ($data->isEmpty()) {
            return back()->with('error', 'Belum ada data audit');
        }

        return Excel::download(new AuditExport($data), 'audit_'.$type.'.xlsx');
    }

    /**
     * =========================
     * AUDIT TYPES
     * =========================
     */
    private function getAuditTypes()
    {
        return [
            'laporan-keuangan' => [
                'name' => 'Audit Laporan Keuangan',
                'files' => ['neraca', 'laba_rugi', 'arus_kas', 'perubahan_ekuitas', 'calk'],
            ],
            'kas-bank' => [
                'name' => 'Audit Kas & Bank',
                'files' => [
                    'rekening_koran',      // 1. Bank Statements
                    'buku_besar_kas_bank', // 2. Buku Besar Kas & Bank
                    'rekonsiliasi_bank',   // 3. Rekonsiliasi Bank
                    'bukti_kas',           // 4. Bukti Kas Masuk/Keluar (voucher, cek, giro)
                    'daftar_deposito'      // 5. Daftar Deposito
                ],
            ],
            'transaksi' => [
                'name' => 'Audit Transaksi',
                'files' => ['transaksi'],
            ],
            'persediaan' => [
                'name' => 'Audit Persediaan',
                'files' => ['persediaan', 'mutasi_barang'],
            ],
            'aset' => [
                'name' => 'Audit Aset',
                'files' => ['aset_tetap', 'penyusutan'],
            ],
            'pajak' => [
                'name' => 'Audit Pajak',
                'files' => ['pph', 'ppn'],
            ],
            'fraud' => [
                'name' => 'Audit Fraud Detection',
                'files' => ['transaksi', 'jurnal'],
            ],
            'internal-control' => [
                'name' => 'Audit Internal Control',
                'files' => ['sop', 'approval_matrix'],
            ],
        ];
    }
}