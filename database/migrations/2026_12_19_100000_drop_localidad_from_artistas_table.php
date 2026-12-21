<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Elimina el texto `localidad`: la localidad pasa a vivir solo en
     * `localidad_id` (tabla localidades). Se niega a correr si queda algún
     * perfil sin localidad_id, para no perder información.
     */
    public function up(): void
    {
        $sinLocalidad = DB::table('artistas')->whereNull('localidad_id')->count();

        if ($sinLocalidad > 0) {
            throw new RuntimeException(
                "Hay {$sinLocalidad} perfil(es) sin localidad_id. Asignales una localidad antes de eliminar la columna."
            );
        }

        Schema::table('artistas', function (Blueprint $table) {
            $table->dropColumn('localidad');
        });
    }

    public function down(): void
    {
        Schema::table('artistas', function (Blueprint $table) {
            $table->string('localidad')->nullable()->after('nombre_artistico');
        });

        DB::table('artistas')->update([
            'localidad' => DB::raw('(select nombre from localidades where localidades.id = artistas.localidad_id)'),
        ]);
    }
};
