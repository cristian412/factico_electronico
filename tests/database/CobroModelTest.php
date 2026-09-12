<?php

namespace Tests\Database;

use App\Libraries\TenantContext;
use App\Models\Empresa;
use App\Models\Cobro;
use App\Models\Contador;
use App\Models\Plan;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;

final class CobroModelTest extends CIUnitTestCase
{
    use DatabaseTestTrait;

    protected $namespace = 'App';
    protected $refresh   = true;

    protected function setUp(): void
    {
        parent::setUp();
        TenantContext::clear();
    }

    private function crearContador(string $email): array
    {
        $planId     = model(Plan::class)->insert(['slug' => 'test-' . $email, 'nombre' => 'Test', 'limite_clientes' => 10], true);
        $contadores = model(Contador::class);
        $id         = $contadores->insert([
            'razon_social'   => 'Estudio ' . $email,
            'email_contacto' => $email,
            'plan_id'        => $planId,
            'estado'         => 'activo',
        ], true);

        return $contadores->find($id);
    }

    public function testUnTenantNoVeCobrosDeOtroTenant(): void
    {
        $cobros = model(Cobro::class);

        $uno        = $this->crearContador('uno@test.local');
        $empresaUno = model(Empresa::class)->find(model(Empresa::class)->insert(['contador_id' => $uno['id'], 'razon_social' => 'Empresa de uno'], true));
        $cobros->insert(['contador_id' => $uno['id'], 'empresa_id' => $empresaUno['id'], 'monto' => 100000, 'fecha_pago' => '2026-01-01']);

        $otro        = $this->crearContador('otro@test.local');
        $empresaOtro = model(Empresa::class)->find(model(Empresa::class)->insert(['contador_id' => $otro['id'], 'razon_social' => 'Empresa de otro'], true));
        $cobros->insert(['contador_id' => $otro['id'], 'empresa_id' => $empresaOtro['id'], 'monto' => 200000, 'fecha_pago' => '2026-01-02']);

        TenantContext::set($otro['id']);
        $propios = $cobros->findAll();
        $this->assertCount(1, $propios);
        $this->assertSame(200000, (int) $propios[0]['monto']);
        $this->assertCount(0, $cobros->where('contador_id', $uno['id'])->findAll());
    }
}
