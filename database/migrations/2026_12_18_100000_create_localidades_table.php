<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    /** Localidades del partido de Tres Arroyos. */
    private array $localidades = [
        'Tres Arroyos',
        'Claromecó',
        'Orense',
        'Copetonas',
        'Reta',
        'San Mayol',
        'De la Garma',
        'Micaela Cascallares',
        'Barrow',
        'Lin Calel',
        'San Francisco de Bellocq',
        'Juan E. Barra',
    ];

    public function up(): void
    {
        Schema::create('localidades', function (Blueprint $table) {
            $table->id();
            $table->string('nombre')->unique();
            $table->boolean('es_local')->default(true); // pertenece al partido
            $table->boolean('activa')->default(true);
            $table->timestamps();
        });

        Schema::table('artistas', function (Blueprint $table) {
            $table->foreignId('localidad_id')->nullable()->after('localidad')
                ->constrained('localidades')->nullOnDelete();
        });

        $ahora = now();
        foreach ($this->localidades as $nombre) {
            DB::table('localidades')->insert([
                'nombre' => $nombre, 'es_local' => true,
                'activa' => true, 'created_at' => $ahora, 'updated_at' => $ahora,
            ]);
        }

        // Vincula perfiles existentes SOLO por coincidencia exacta (sin tildes ni
        // mayúsculas, ignorando ", Buenos Aires"). No modifica el texto de
        // `localidad`; los casos ambiguos quedan sin vincular para revisión.
        $mapa = [];
        foreach (DB::table('localidades')->get() as $l) {
            $mapa[$this->normalizar($l->nombre)] = $l->id;
        }

        foreach (DB::table('artistas')->select('id', 'localidad')->get() as $a) {
            $clave = $this->normalizar($a->localidad);
            $clave = preg_replace('/,\s*buenos aires$/', '', $clave);
            if (isset($mapa[$clave])) {
                DB::table('artistas')->where('id', $a->id)->update(['localidad_id' => $mapa[$clave]]);
            }
        }
    }

    public function down(): void
    {
        Schema::table('artistas', function (Blueprint $table) {
            $table->dropConstrainedForeignId('localidad_id');
        });
        Schema::dropIfExists('localidades');
    }

    private function normalizar(?string $texto): string
    {
        return preg_replace('/\s+/', ' ', trim(Str::lower(Str::ascii((string) $texto))));
    }
};
