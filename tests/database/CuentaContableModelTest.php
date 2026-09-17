<?php

namespace Tests\Database;

use App\Libraries\TenantContext;
use App\Models\Empresa;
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

    private function crearContadorYEmpresa(string $email): array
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
        $empresaId = model(Empresa::class)->insert(['contador_id' => $contadorId, 'razon_social' => 'Empresa de ' . $email], true);
        TenantContext::clear();

        return ['contador_id' => $contadorId, 'empresa_id' => $empresaId];
    }

    public function testUnCodigoSinPuntosEsSiempreNivelUno(): void
    {
        $ids = $this->crearContadorYEmpresa('a@test.local');
        TenantContext::set($ids['contador_id']);

        $cuentas = model(CuentaContable::class);
        $id      = $cuentas->insert(['empresa_id' => $ids['empresa_id'], 'codigo' => '01', 'nombre' => 'Activo', 'naturaleza' => 'deudora'], true);

        $this->assertSame(1, (int) $cuentas->find($id)['nivel']);
    }

    public function testElNivelSeCuentaPorSegmentosCuandoElCodigoTienePuntos(): void
    {
        $ids = $this->crearContadorYEmpresa('b@test.local');
        TenantContext::set($ids['contador_id']);

        $cuentas = model(CuentaContable::class);
        $id      = $cuentas->insert(['empresa_id' => $ids['empresa_id'], 'codigo' => '01.01.03.05.01', 'nombre' => 'IVA - Crédito Fiscal', 'naturaleza' => 'deudora'], true);

        $this->assertSame(5, (int) $cuentas->find($id)['nivel']);
    }

    public function testCargarPlantillaNoDuplicaSiYaHayCuentas(): void
    {
        $ids = $this->crearContadorYEmpresa('a@test.local');
        TenantContext::set($ids['contador_id']);

        $cuentas   = model(CuentaContable::class);
        $primera   = $cuentas->cargarPlantilla($ids['empresa_id']);
        $segunda   = $cuentas->cargarPlantilla($ids['empresa_id']);

        $this->assertGreaterThan(0, $primera);
        $this->assertSame(0, $segunda);
        $this->assertCount($primera, $cuentas->paraEmpresa($ids['empresa_id']));
    }

    public function testUnTenantNoVeElPlanDeCuentasDeOtroTenant(): void
    {
        $uno  = $this->crearContadorYEmpresa('uno@test.local');
        $otro = $this->crearContadorYEmpresa('otro@test.local');

        TenantContext::set($uno['contador_id']);
        model(CuentaContable::class)->insert(['empresa_id' => $uno['empresa_id'], 'codigo' => '1', 'nombre' => 'ACTIVO', 'naturaleza' => 'deudora']);

        TenantContext::set($otro['contador_id']);
        $cuentas = model(CuentaContable::class);
        $this->assertCount(0, $cuentas->paraEmpresa($uno['empresa_id']));
        $this->assertCount(0, $cuentas->where('empresa_id', $uno['empresa_id'])->findAll());
    }
}
