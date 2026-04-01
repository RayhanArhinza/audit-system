<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('audit_laporan_keuangan_details', function (Blueprint $table) {
            $table->id();
            $table->foreignId('audit_session_id')->constrained()->cascadeOnDelete();

            $table->string('akun');
            $table->decimal('neraca', 15, 2)->default(0);
            $table->decimal('laba_rugi', 15, 2)->default(0);
            $table->decimal('arus_kas', 15, 2)->default(0);
            $table->decimal('selisih', 15, 2)->default(0);

            $table->enum('status', ['valid', 'invalid'])->default('valid');

            $table->text('deskripsi')->nullable();
            $table->text('rekomendasi')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_laporan_keuangan_details');
    }
};
