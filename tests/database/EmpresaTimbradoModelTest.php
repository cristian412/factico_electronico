<?php

namespace Tests\Database;

use App\Libraries\TenantContext;
use App\Models\Empresa;
use App\Models\EmpresaTimbrado;
use App\Models\Contador;
use App\Models\Plan;
use App\Models\TipoComprobante;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;

final class EmpresaTimbradoModelTest extends CIUnitTestCase
{
    use DatabaseTestTrait;

    protected $namespace = 'App';
    protected $refresh   = true;

    protected function setUp(): void
    {
        parent::setUp();
        TenantContext::clear();
    }

    private function crearContadorConEmpresa(string $email): array
    {
        $planId   = model(Plan::class)->insert(['slug' => 'test-' . $email, 'nombre' => 'Test', 'limite_clientes' => 10], true);
        $contador = model(Contador::class)->insert([
            'razon_social' => 'Estudio ' . $email, 'email_contacto' => $email, 'plan_id' => $planId, 'estado' => 'activo',
        ], true);

        TenantContext::set($contador);
        $empresaId = model(Empresa::class)->insert(['contador_id' => $contador, 'razon_social' => 'Empresa de prueba'], true);
        $tipoId    = model(TipoComprobante::class)->insert(['nombre' => 'FACTURA'], true);
        TenantContext::clear();

        return ['contador_id' => $contador, 'empresa_id' => $empresaId, 'tipo_comprobante_id' => $tipoId];
    }

    public function testProximoNumeroArrancaEnNumeroDesdeSiNoSeEspecifica(): void
    {
        $ctx = $this->crearContadorConEmpresa('a@test.local');
        TenantContext::set($ctx['contador_id']);

        $id = model(EmpresaTimbrado::class)->insert([
            'empresa_id' => $ctx['empresa_id'], 'tipo_comprobante_id' => $ctx['tipo_comprobante_id'],
            'timbrado' => '18400001', 'establecimiento' => '001', 'punto_expedicion' => '001',
            'numero_desde' => 100, 'numero_hasta' => 999,
        ], true);

        $fila = model(EmpresaTimbrado::class)->find($id);
        $this->assertSame(100, (int) $fila['proximo_numero']);
    }

    public function testConsumirSiguienteFormateaYAvanzaElCorrelativo(): void
    {
        $ctx = $this->crearContadorConEmpresa('b@test.local');
        TenantContext::set($ctx['contador_id']);

        $timbrados = model(EmpresaTimbrado::class);
        $id        = $timbrados->insert([
            'empresa_id' => $ctx['empresa_id'], 'tipo_comprobante_id' => $ctx['tipo_comprobante_id'],
            'timbrado' => '18400001', 'establecimiento' => '001', 'punto_expedicion' => '002',
            'numero_desde' => 1, 'numero_hasta' => 999999,
        ], true);

        $primero  = $timbrados->consumirSiguiente($id);
        $segundo  = $timbrados->consumirSiguiente($id);

        $this->assertSame('001-002-0000001', $primero);
        $this->assertSame('001-002-0000002', $segundo);
    }

    public function testActivoParaEmpresaIgnoraUnTimbradoAgotado(): void
    {
        $ctx = $this->crearContadorConEmpresa('c@test.local');
        TenantContext::set($ctx['contador_id']);

        $timbrados = model(EmpresaTimbrado::class);
        $timbrados->insert([
            'empresa_id' => $ctx['empresa_id'], 'tipo_comprobante_id' => $ctx['tipo_comprobante_id'],
            'timbrado' => '18400001', 'establecimiento' => '001', 'punto_expedicion' => '001',
            'numero_desde' => 1, 'numero_hasta' => 1, 'proximo_numero' => 2, // ya se usó el único número disponible
        ]);

        $activo = $timbrados->activoParaEmpresa($ctx['empresa_id'], $ctx['tipo_comprobante_id']);
        $this->assertNull($activo);
    }

    public function testActivoParaEmpresaIgnoraUnTimbradoVencido(): void
    {
        $ctx = $this->crearContadorConEmpresa('d@test.local');
        TenantContext::set($ctx['contador_id']);

        $timbrados = model(EmpresaTimbrado::class);
        $timbrados->insert([
            'empresa_id' => $ctx['empresa_id'], 'tipo_comprobante_id' => $ctx['tipo_comprobante_id'],
            'timbrado' => '18400001', 'establecimiento' => '001', 'punto_expedicion' => '001',
            'numero_desde' => 1, 'numero_hasta' => 999, 'fecha_fin_vigencia' => '2020-01-01',
        ]);

        $activo = $timbrados->activoParaEmpresa($ctx['empresa_id'], $ctx['tipo_comprobante_id']);
        $this->assertNull($activo);
    }

    public function testActivoParaEmpresaEncuentraUnoVigenteConNumerosDisponibles(): void
    {
        $ctx = $this->crearContadorConEmpresa('e@test.local');
        TenantContext::set($ctx['contador_id']);

        $timbrados = model(EmpresaTimbrado::class);
        $timbrados->insert([
            'empresa_id' => $ctx['empresa_id'], 'tipo_comprobante_id' => $ctx['tipo_comprobante_id'],
            'timbrado' => '18400001', 'establecimiento' => '001', 'punto_expedicion' => '001',
            'numero_desde' => 1, 'numero_hasta' => 999,
        ]);

        $activo = $timbrados->activoParaEmpresa($ctx['empresa_id'], $ctx['tipo_comprobante_id']);
        $this->assertNotNull($activo);
        $this->assertSame('18400001', $activo['timbrado']);
    }
}
