<?php

namespace Tests\Feature;

use App\Models\Artista;
use App\Models\Disciplina;
use App\Models\Localidad;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class LocalidadTest extends TestCase
{
    use RefreshDatabase;

    private function datos(array $extra = []): array
    {
        $disc = Disciplina::factory()->create();
        return array_merge([
            'disciplina_id' => $disc->id,
            'nombre_artistico' => 'Grupo Test',
            'telefono' => '2983123456',
            'descripcion_actividad' => 'Descripción',
            'tiene_formacion' => 0,
            'anio_inicio' => 2020,
            'tiene_documentacion' => 0,
            'acepta_difusion' => 1,
        ], $extra);
    }

    public function test_la_migracion_carga_la_lista_oficial(): void
    {
        $this->assertSame(12, Localidad::count());
        $this->assertNotNull(Localidad::buscarPorTexto('  CLAROMECO '));
        $this->assertSame('San Francisco de Bellocq', Localidad::buscarPorTexto('san francisco de BELLOCQ')->nombre);
        $this->assertNull(Localidad::buscarPorTexto('Bellocq'));
        $this->assertNull(Localidad::buscarPorTexto('Mar del Plata'));
    }

    public function test_formularios_de_crear_y_editar_abren(): void
    {
        $user = User::factory()->create();
        $loc = Localidad::create(['nombre' => 'Quilmes', 'es_local' => false, 'activa' => true]);
        $artista = Artista::factory()->create(['user_id' => $user->id, 'localidad_id' => $loc->id]);

        $this->actingAs($user)->get(route('artista.create'))
            ->assertOk()->assertSee('data-localidad-select', false);
        $this->actingAs($user)->get(route('artista.edit', $artista->slug))
            ->assertOk()->assertSee('Quilmes');

        // los perfiles no se guardan más con el texto de la localidad
        $this->assertFalse(\Illuminate\Support\Facades\Schema::hasColumn('artistas', 'localidad'));
    }

    public function test_alta_con_localidad_de_la_lista(): void
    {
        Mail::fake();
        $user = User::factory()->create();
        $loc = Localidad::where('nombre', 'Claromecó')->first();

        $this->actingAs($user)->post(route('artista.store'), $this->datos(['localidad_id' => $loc->id]))
            ->assertSessionHasNoErrors();

        $a = Artista::where('nombre_artistico', 'Grupo Test')->first();
        $this->assertSame($loc->id, $a->localidad_id);
        $this->assertSame('Claromecó', $a->nombre_localidad);
    }

    public function test_alta_con_otra_localidad_la_agrega_a_la_lista(): void
    {
        Mail::fake();
        $user = User::factory()->create();

        $this->actingAs($user)->post(route('artista.store'), $this->datos(['localidad_id' => 'otra', 'localidad' => 'Mar del Plata']))
            ->assertSessionHasNoErrors();

        $a = Artista::where('nombre_artistico', 'Grupo Test')->first();
        $nueva = Localidad::where('nombre', 'Mar del Plata')->first();
        $this->assertNotNull($nueva);
        $this->assertFalse($nueva->es_local);
        $this->assertSame($nueva->id, $a->localidad_id);
        $this->assertSame('Mar del Plata', $a->nombre_localidad);
    }

    public function test_otra_con_texto_igual_a_uno_de_la_lista_se_vincula(): void
    {
        Mail::fake();
        $user = User::factory()->create();

        $this->actingAs($user)->post(route('artista.store'), $this->datos(['localidad_id' => 'otra', 'localidad' => 'tres arroyos']))
            ->assertSessionHasNoErrors();

        $a = Artista::where('nombre_artistico', 'Grupo Test')->first();
        $this->assertNotNull($a->localidad_id);
        $this->assertSame('Tres Arroyos', $a->nombre_localidad);
    }

    public function test_otra_repetida_no_duplica_la_localidad(): void
    {
        Mail::fake();
        $user = User::factory()->create();

        foreach (['Banda Uno' => 'Mar del Plata', 'Banda Dos' => 'mar del plata'] as $banda => $texto) {
            $this->actingAs($user)->post(route('artista.store'), $this->datos(['nombre_artistico' => $banda, 'localidad_id' => 'otra', 'localidad' => $texto]))
                ->assertSessionHasNoErrors();
        }

        $this->assertSame(1, Localidad::whereRaw('lower(nombre) = ?', ['mar del plata'])->count());
    }

    public function test_otra_invalida_no_crea_localidad(): void
    {
        $user = User::factory()->create();
        $antes = Localidad::count();

        $this->actingAs($user)->post(route('artista.store'), $this->datos(['nombre_artistico' => '', 'localidad_id' => 'otra', 'localidad' => 'Pigüé']))
            ->assertSessionHasErrors('nombre_artistico');

        $this->assertSame($antes, Localidad::count());
    }

    public function test_otra_sin_texto_da_error(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post(route('artista.store'), $this->datos(['localidad_id' => 'otra', 'localidad' => '']))
            ->assertSessionHasErrors('localidad');
    }

    public function test_editar_perfil_con_localidad_de_la_lista(): void
    {
        $user = User::factory()->create();
        $artista = Artista::factory()->create(['user_id' => $user->id]);
        $loc = Localidad::where('nombre', 'Reta')->first();

        $this->actingAs($user)->put(route('artista.update', $artista->slug), [
            'disciplina_id' => $artista->disciplina_id,
            'nombre_artistico' => $artista->nombre_artistico,
            'telefono' => '2983123456',
            'descripcion_actividad' => 'Descripción',
            'tiene_formacion' => 0,
            'anio_inicio' => 2020,
            'tiene_documentacion' => 0,
            'acepta_difusion' => 1,
            'localidad_id' => $loc->id,
        ])->assertSessionHasNoErrors();

        $artista->refresh();
        $this->assertSame($loc->id, $artista->localidad_id);
        $this->assertSame('Reta', $artista->nombre_localidad);
    }
}
