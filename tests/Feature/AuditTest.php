<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\User;
use App\Services\AuditService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuditTest extends TestCase
{
    use RefreshDatabase;

    public function test_non_admin_cannot_access_audit_module(): void
    {
        $operator = User::factory()->create(['role' => 'operador']);

        $response = $this->actingAs($operator)->get(route('auditoria.index'));

        $response->assertStatus(403);
    }

    public function test_admin_can_access_audit_module(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        AuditService::log(
            'veiculos',
            'criar',
            1,
            'Veículo de teste cadastrado.',
            null,
            ['placa' => 'ABC1234', 'modelo' => 'Microônibus']
        );

        $response = $this->actingAs($admin)->get(route('auditoria.index'));

        $response->assertStatus(200);
        $response->assertInertia(fn ($page) => $page
            ->component('Auditoria/Index')
            ->has('logs.data', 1)
            ->where('logs.data.0.module', 'veiculos')
            ->where('logs.data.0.action', 'criar')
        );
    }

    public function test_admin_can_export_audit_logs_csv(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        AuditLog::create([
            'user_id' => $admin->id,
            'user_name' => $admin->name,
            'action' => 'atualizar',
            'module' => 'linhas',
            'description' => 'Rota ajustada para turno matutino.',
            'ip_address' => '127.0.0.1',
        ]);

        $response = $this->actingAs($admin)->get(route('auditoria.export-csv'));

        $response->assertStatus(200);
        $this->assertEquals('text/csv; charset=UTF-8', $response->headers->get('content-type'));
    }
}
