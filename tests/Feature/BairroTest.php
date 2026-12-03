<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\BairroComunidade;
use App\Models\Linha;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BairroTest extends TestCase
{
    use RefreshDatabase;

    public function test_authenticated_user_can_list_bairros(): void
    {
        $user = User::factory()->create(['role' => 'admin']);
        BairroComunidade::create(['nome' => 'Comunidade Nova Esperança', 'zona' => 'RURAL']);
        BairroComunidade::create(['nome' => 'Bairro Santos Dumont', 'zona' => 'URBANA']);

        $response = $this->actingAs($user)->get(route('bairros.index'));

        $response->assertStatus(200);
        $response->assertInertia(fn ($page) => $page
            ->component('Bairros/Index')
            ->has('bairros.data', 2)
            ->where('stats.total', 2)
            ->where('stats.rurais', 1)
            ->where('stats.urbanos', 1)
        );
    }

    public function test_user_can_create_comunidade_rural(): void
    {
        $user = User::factory()->create(['role' => 'admin']);

        $payload = [
            'nome' => 'Comunidade Rural São Francisco',
            'zona' => 'RURAL',
        ];

        $response = $this->actingAs($user)->post(route('bairros.store'), $payload);

        $response->assertRedirect(route('bairros.index'));
        $this->assertDatabaseHas('bairros_comunidades', [
            'nome' => 'Comunidade Rural São Francisco',
            'zona' => 'RURAL',
        ]);

        $this->assertDatabaseHas('audit_logs', [
            'module' => 'zoneamento',
            'action' => 'criar',
        ]);
    }

    public function test_cannot_create_duplicate_bairro_name(): void
    {
        $user = User::factory()->create(['role' => 'admin']);
        BairroComunidade::create(['nome' => 'Comunidade Riacho', 'zona' => 'RURAL']);

        $response = $this->actingAs($user)->post(route('bairros.store'), [
            'nome' => 'Comunidade Riacho',
            'zona' => 'RURAL',
        ]);

        $response->assertSessionHasErrors('nome');
    }

    public function test_user_can_update_comunidade(): void
    {
        $user = User::factory()->create(['role' => 'admin']);
        $bairro = BairroComunidade::create(['nome' => 'Comunidade Velha', 'zona' => 'RURAL']);

        $response = $this->actingAs($user)->put(route('bairros.update', $bairro->id), [
            'nome' => 'Comunidade Nova Atualizada',
            'zona' => 'RURAL',
        ]);

        $response->assertRedirect(route('bairros.index'));
        $this->assertDatabaseHas('bairros_comunidades', [
            'id' => $bairro->id,
            'nome' => 'Comunidade Nova Atualizada',
        ]);
    }

    public function test_cannot_delete_bairro_linked_to_routes(): void
    {
        $user = User::factory()->create(['role' => 'admin']);
        $bairro = BairroComunidade::create(['nome' => 'Comunidade Vinculada', 'zona' => 'RURAL']);

        $linha = Linha::create([
            'nome' => 'ROTA TESTE VINCULO',
            'tipo_itinerario' => 'RURAL',
            'status' => 'ATIVA',
            'turno' => 'MANHA',
        ]);
        $linha->bairros()->attach($bairro->id, ['turno' => 'MANHA', 'sentido' => 'AMBOS']);

        $response = $this->actingAs($user)->delete(route('bairros.destroy', $bairro->id));

        $response->assertSessionHas('error');
        $this->assertDatabaseHas('bairros_comunidades', ['id' => $bairro->id]);
    }

    public function test_can_delete_unlinked_bairro(): void
    {
        $user = User::factory()->create(['role' => 'admin']);
        $bairro = BairroComunidade::create(['nome' => 'Comunidade Desvinculada', 'zona' => 'RURAL']);

        $response = $this->actingAs($user)->delete(route('bairros.destroy', $bairro->id));

        $response->assertRedirect(route('bairros.index'));
        $this->assertDatabaseMissing('bairros_comunidades', ['id' => $bairro->id]);
    }
}
