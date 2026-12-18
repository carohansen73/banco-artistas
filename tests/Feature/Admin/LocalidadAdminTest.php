<?php

namespace Tests\Feature\Admin;

use App\Models\Artista;
use App\Models\Localidad;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class LocalidadAdminTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        Role::findOrCreate('admin');
        $admin = User::factory()->create();
        $admin->assignRole('admin');
        return $admin;
    }

    public function test_listado_y_edicion_abren(): void
    {
        Artista::factory()->create(['localidad' => 'Pigue', 'localidad_id' => null]);
        $loc = Localidad::first();

        $this->actingAs($this->admin())->get(route('admin.localidades.index'))
            ->assertOk()->assertSee('Perfiles sin localidad asignada')->assertSee('Pigue');
        $this->actingAs($this->admin())->get(route('admin.localidades.edit', $loc))->assertOk();
        $this->actingAs($this->admin())->get(route('admin.localidades.index', ['tipo' => 'otras', 'search' => 'x']))->assertOk();
    }

    public function test_limpiar_filtros_aparece_solo_con_filtro_activo(): void
    {
        $this->actingAs($this->admin())->get(route('admin.localidades.index'))->assertDontSee('Limpiar');
        $this->actingAs($this->admin())->get(route('admin.localidades.index', ['tipo' => 'locales']))->assertSee('Limpiar');
    }

    public function test_un_artista_comun_no_entra(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('admin.localidades.index'))->assertRedirect('/');
    }

    public function test_renombrar_actualiza_el_texto_de_los_perfiles(): void
    {
        $loc = Localidad::create(['nombre' => 'Pigue', 'es_local' => false, 'activa' => true]);
        $a = Artista::factory()->create(['localidad' => 'Pigue', 'localidad_id' => $loc->id]);

        $this->actingAs($this->admin())->put(route('admin.localidades.update', $loc), [
            'nombre' => 'Pigüé', 'activa' => 1,
        ])->assertSessionHasNoErrors();

        $loc->refresh();
        $this->assertSame('Pigüé', $loc->nombre);
        $this->assertFalse($loc->es_local);
        $this->assertSame('Pigüé', $a->fresh()->localidad);
    }

    public function test_nombre_repetido_da_error(): void
    {
        $loc = Localidad::create(['nombre' => 'Pigue', 'es_local' => false, 'activa' => true]);

        $this->actingAs($this->admin())->put(route('admin.localidades.update', $loc), ['nombre' => 'Reta'])
            ->assertSessionHasErrors('nombre');
    }

    public function test_unir_mueve_los_perfiles_y_elimina_la_localidad(): void
    {
        $mal = Localidad::create(['nombre' => 'Claromeco', 'es_local' => false, 'activa' => true]);
        $bien = Localidad::where('nombre', 'Claromecó')->first();
        $a = Artista::factory()->create(['localidad' => 'Claromeco', 'localidad_id' => $mal->id]);

        $this->actingAs($this->admin())->post(route('admin.localidades.merge', $mal), ['destino_id' => $bien->id])
            ->assertSessionHasNoErrors();

        $this->assertNull(Localidad::find($mal->id));
        $this->assertSame($bien->id, $a->fresh()->localidad_id);
        $this->assertSame('Claromecó', $a->fresh()->localidad);
    }

    public function test_no_se_une_consigo_misma(): void
    {
        $loc = Localidad::first();

        $this->actingAs($this->admin())->post(route('admin.localidades.merge', $loc), ['destino_id' => $loc->id])
            ->assertSessionHasErrors('destino_id');
        $this->assertNotNull(Localidad::find($loc->id));
    }

    public function test_eliminar_solo_si_no_tiene_perfiles(): void
    {
        $vacia = Localidad::create(['nombre' => 'Vacia', 'es_local' => false, 'activa' => true]);
        $usada = Localidad::create(['nombre' => 'Usada', 'es_local' => false, 'activa' => true]);
        Artista::factory()->create(['localidad' => 'Usada', 'localidad_id' => $usada->id]);

        $this->actingAs($this->admin())->delete(route('admin.localidades.destroy', $usada))
            ->assertSessionHas('error');
        $this->assertNotNull(Localidad::find($usada->id));

        $this->actingAs($this->admin())->delete(route('admin.localidades.destroy', $vacia));
        $this->assertNull(Localidad::find($vacia->id));
    }

    public function test_asignar_localidad_a_un_perfil_sin_localidad(): void
    {
        $a = Artista::factory()->create(['localidad' => 'TRES ARROYOS-TRES ARROYOS', 'localidad_id' => null]);
        $loc = Localidad::where('nombre', 'Tres Arroyos')->first();

        $this->actingAs($this->admin())->patch(route('admin.localidades.asignar', $a), ['localidad_id' => $loc->id])
            ->assertSessionHasNoErrors();

        $a->refresh();
        $this->assertSame($loc->id, $a->localidad_id);
        $this->assertSame('Tres Arroyos', $a->localidad);
    }
}
