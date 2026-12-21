<?php

namespace Tests\Feature;

use App\Models\Artista;
use App\Models\Localidad;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/** Todas las pantallas que muestran la localidad la leen desde localidad_id. */
class LocalidadVistasTest extends TestCase
{
    use RefreshDatabase;

    private function artistaPublico(): Artista
    {
        $loc = Localidad::where('nombre', 'Claromecó')->first();

        return Artista::factory()->create([
            'estado' => 'aprobado', 'visible' => true, 'acepta_difusion' => true,
            'localidad_id' => $loc->id,
        ]);
    }

    public function test_home_listado_buscador_y_perfil_publico_muestran_la_localidad(): void
    {
        $a = $this->artistaPublico();

        $this->get('/')->assertOk()->assertSee('Claromecó');
        $this->get(route('artistas'))->assertOk()->assertSee('Claromecó');
        $this->getJson(route('artistas.buscar'))->assertOk()->assertJsonFragment(['localidad' => 'Claromecó']);
        $this->get(route('artista.show', $a->slug))->assertOk()->assertSee('Claromecó');
    }

    public function test_mis_perfiles_y_detalle_admin_muestran_la_localidad(): void
    {
        $a = $this->artistaPublico();

        $this->actingAs($a->user)->get(route('artista.mis-perfiles'))->assertOk()->assertSee('Claromecó');

        Role::findOrCreate('admin');
        $admin = User::factory()->create();
        $admin->assignRole('admin');
        $this->actingAs($admin)->get(route('admin.artistas.show', $a))->assertOk()->assertSee('Claromecó');
    }

    public function test_perfil_sin_localidad_no_rompe_las_pantallas(): void
    {
        $a = Artista::factory()->create([
            'estado' => 'aprobado', 'visible' => true, 'acepta_difusion' => true, 'localidad_id' => null,
        ]);

        $this->get('/')->assertOk();
        $this->get(route('artistas'))->assertOk();
        $this->getJson(route('artistas.buscar'))->assertOk();
        $this->get(route('artista.show', $a->slug))->assertOk();
    }

    public function test_la_migracion_no_corre_si_hay_perfiles_sin_localidad(): void
    {
        // El esquema de test ya tiene la columna eliminada; se simula un estado previo
        \Illuminate\Support\Facades\Schema::table('artistas', fn ($t) => $t->string('localidad')->nullable());
        Artista::factory()->create(['localidad_id' => null]);

        $migracion = require database_path('migrations/2026_12_19_100000_drop_localidad_from_artistas_table.php');

        $this->expectException(\RuntimeException::class);
        $migracion->up();
    }
}
