<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Separa "aprobación" (estado) de "visibilidad pública" (visible).
     */
    public function up(): void
    {
        Schema::table('artistas', function (Blueprint $table) {
            $table->string('estado', 20)->default('pendiente')->after('visible');
            $table->text('motivo_rechazo')->nullable()->after('estado');
            $table->index('estado');
        });

        // Datos existentes: los que ya eran visibles pasan a aprobados.
        DB::table('artistas')->where('visible', true)->update(['estado' => 'aprobado']);
    }

    public function down(): void
    {
        Schema::table('artistas', function (Blueprint $table) {
            $table->dropIndex(['estado']);
            $table->dropColumn(['estado', 'motivo_rechazo']);
        });
    }
};
