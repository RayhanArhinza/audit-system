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
        Schema::create('audit_lai', function (Blueprint $table) {
            $table->id();
            $table->foreignId('audit_session_id')->constrained('audit_sessions')->onDelete('cascade');
            $table->text('executive_summary');
            $table->json('temuan_utama');
            $table->text('analisis');
            $table->enum('risk_level', ['LOW', 'MEDIUM', 'HIGH'])->default('MEDIUM');
            $table->text('rekomendasi');
            $table->enum('opini_audit', ['WTP', 'WDP', 'Tidak Wajar', 'Disclaimer'])->default('WDP');
            $table->boolean('generated_by_ai')->default(true);
            $table->timestamps();
            
            $table->index('audit_session_id');
            $table->index('risk_level');
            $table->index('opini_audit');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('audit_lai');
    }
};