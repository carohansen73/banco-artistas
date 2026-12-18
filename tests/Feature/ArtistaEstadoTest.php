<?php

namespace Tests\Feature;

use App\Models\Artista;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class ArtistaEstadoTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        Role::findOrCreate('admin');
        $admin = User::factory()->create();
        $admin->assignRole('admin');
        return $admin;
    }

    public function test_solo_son_publicos_aprobados_visibles_y_con_difusion(): void
    {
        $ok = Artista::factory()->create(['estado' => 'aprobado', 'visible' => true, 'acepta_difusion' => true]);
        Artista::factory()->create(['estado' => 'aprobado', 'visible' => true, 'acepta_difusion' => false]);
        Artista::factory()->create(['estado' => 'aprobado', 'visible' => false, 'acepta_difusion' => true]);
        Artista::factory()->create(['estado' => 'pendiente', 'visible' => true, 'acepta_difusion' => true]);

        $this->assertEquals([$ok->id], Artista::publicos()->pluck('id')->all());
    }

    public function test_perfil_publico_se_ve_sin_login(): void
    {
        $a = Artista::factory()->create(['estado' => 'aprobado', 'visible' => true, 'acepta_difusion' => true]);

        $this->assertTrue($a->fresh()->esPublico());
        $this->get(route('artista.show', $a->slug))->assertOk();
    }

    public function test_perfil_no_publico_da_404_a_invitados(): void
    {
        $a = Artista::factory()->create(['estado' => 'aprobado', 'visible' => false, 'acepta_difusion' => true]);

        $this->get(route('artista.show', $a->slug))->assertNotFound();
    }

    public function test_aprobar_deja_visible(): void
    {
        Mail::fake();
        $a = Artista::factory()->create(['estado' => 'pendiente', 'acepta_difusion' => true]);

        $this->actingAs($this->admin())->patch(route('admin.artistas.aprobar', $a))->assertRedirect();

        $a->refresh();
        $this->assertSame('aprobado', $a->estado);
        $this->assertTrue($a->visible);
    }

    public function test_rechazar_exige_motivo(): void
    {
        Mail::fake();
        $a = Artista::factory()->create(['estado' => 'pendiente']);

        $this->actingAs($this->admin())
            ->patch(route('admin.artistas.rechazar', $a), ['motivo_rechazo' => ''])
            ->assertSessionHasErrors('motivo_rechazo');

        $this->actingAs($this->admin())
            ->patch(route('admin.artistas.rechazar', $a), ['motivo_rechazo' => 'Faltan datos'])
            ->assertSessionHasNoErrors();

        $this->assertSame('rechazado', $a->refresh()->estado);
    }
}
