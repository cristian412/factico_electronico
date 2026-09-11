<?php

namespace Tests\Database;

use App\Libraries\TenantContext;
use App\Models\Cliente;
use App\Models\Contador;
use App\Models\CuentaContable;
use App\Models\Plan;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;

final class CuentaContableModelTest extends CIUnitTestCase
{
    use DatabaseTestTrait;

    protected $namespace = 'App';
    protected $refresh   = true;

    protected function setUp(): void
    {
        parent::setUp();
        TenantContext::clear();
    }

    private function crearContadorYCliente(string $email): array
    {
        $planId     = model(Plan::class)->insert(['slug' => 'test-' . $email, 'nombre' => 'Test', 'limite_clientes' => 10], true);
        $contadores = model(Contador::class);
        $contadorId = $contadores->insert([
            'razon_social'   => 'Estudio ' . $email,
            'email_contacto' => $email,
            'plan_id'        => $planId,
            'estado'         => 'activo',
        ], true);

        TenantContext::set($contadorId);
        $clienteId = model(Cliente::class)->insert(['contador_id' => $contadorId, 'razon_social' => 'Cliente de ' . $email], true);
        TenantContext::clear();

        return ['contador_id' => $contadorId, 'cliente_id' => $clienteId];
    }

    public function testElNivelSeCalculaSoloDelLargoDelCodigo(): void
    {
        $ids = $this->crearContadorYCliente('a@test.local');
        TenantContext::set($ids['contador_id']);

        $cuentas = model(CuentaContable::class);
        $id      = $cuentas->insert(['cliente_id' => $ids['cliente_id'], 'codigo' => '11111', 'nombre' => 'Caja', 'naturaleza' => 'deudora'], true);

        $this->assertSame(5, (int) $cuentas->find($id)['nivel']);
    }

    public function testCargarPlantillaNoDuplicaSiYaHayCuentas(): void
    {
        $ids = $this->crearContadorYCliente('a@test.local');
        TenantContext::set($ids['contador_id']);

        $cuentas   = model(CuentaContable::class);
        $primera   = $cuentas->cargarPlantilla($ids['cliente_id']);
        $segunda   = $cuentas->cargarPlantilla($ids['cliente_id']);

        $this->assertGreaterThan(0, $primera);
        $this->assertSame(0, $segunda);
        $this->assertCount($primera, $cuentas->paraCliente($ids['cliente_id']));
    }

    public function testUnTenantNoVeElPlanDeCuentasDeOtroTenant(): void
    {
        $uno  = $this->crearContadorYCliente('uno@test.local');
        $otro = $this->crearContadorYCliente('otro@test.local');

        TenantContext::set($uno['contador_id']);
        model(CuentaContable::class)->insert(['cliente_id' => $uno['cliente_id'], 'codigo' => '1', 'nombre' => 'ACTIVO', 'naturaleza' => 'deudora']);

        TenantContext::set($otro['contador_id']);
        $cuentas = model(CuentaContable::class);
        $this->assertCount(0, $cuentas->paraCliente($uno['cliente_id']));
        $this->assertCount(0, $cuentas->where('cliente_id', $uno['cliente_id'])->findAll());
    }
}
