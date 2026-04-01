<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::table('audit_laporan_keuangan', function (Blueprint $table) {
            $table->string('type')->after('audit_session_id')->nullable();
            $table->index(['audit_session_id', 'type']);
        });
    }

    public function down()
    {
        Schema::table('audit_laporan_keuangan', function (Blueprint $table) {
            $table->dropIndex(['audit_session_id', 'type']);
            $table->dropColumn('type');
        });
    }
};