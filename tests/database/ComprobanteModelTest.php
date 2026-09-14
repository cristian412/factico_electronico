<?php

namespace Tests\Database;

use App\Libraries\TenantContext;
use App\Models\Empresa;
use App\Models\Comprobante;
use App\Models\Contador;
use App\Models\Plan;
use App\Models\TipoComprobante;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;

final class ComprobanteModelTest extends CIUnitTestCase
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

    public function testElTotalSeCalculaSoloYElPeriodoSeDerivaDeLaFecha(): void
    {
        $contador = $this->crearContador('a@test.local');
        $empresa  = model(Empresa::class)->find(model(Empresa::class)->insert(['contador_id' => $contador['id'], 'razon_social' => 'Empresa uno'], true));
        $tipoId   = model(TipoComprobante::class)->insert(['nombre' => 'FACTURA'], true);

        $comprobantes = model(Comprobante::class);
        $id           = $comprobantes->insert([
            'contador_id'         => $contador['id'],
            'empresa_id'          => $empresa['id'],
            'tipo_comprobante_id' => $tipoId,
            'tipo_registro'       => 'compras',
            'razon_social'        => 'Proveedor X',
            'identificador'       => '80099999-1',
            'fecha_emision'       => '2026-03-15',
            'gravado_10'          => 70000,
            'gravado_5'           => 20000,
            'exento'              => 10000,
        ], true);

        $fila = $comprobantes->find($id);
        $this->assertSame(100000, (int) $fila['total']);
        $this->assertSame('2026-03', $fila['periodo']);
    }

    /**
     * Bug real: gravado_10/gravado_5/exento son NOT NULL DEFAULT 0 en
     * la base, pero ManejaCamposTrait manda null para un campo opcional
     * vacío (fix para selects de FK nullable, ver su docblock) — sin
     * normalizar acá, un formulario con "gravado_5"/"exento" en blanco
     * reventaba el insert entero ("Column 'gravado_5' cannot be null").
     */
    public function testGravadosEnNullSeGuardanComoCeroNoComoNull(): void
    {
        $contador = $this->crearContador('null-gravados@test.local');
        $empresa  = model(Empresa::class)->find(model(Empresa::class)->insert(['contador_id' => $contador['id'], 'razon_social' => 'Empresa uno'], true));
        $tipoId   = model(TipoComprobante::class)->insert(['nombre' => 'FACTURA'], true);

        $comprobantes = model(Comprobante::class);
        $id           = $comprobantes->insert([
            'contador_id'         => $contador['id'],
            'empresa_id'          => $empresa['id'],
            'tipo_comprobante_id' => $tipoId,
            'tipo_registro'       => 'compras',
            'razon_social'        => 'Proveedor X',
            'identificador'       => '80099999-1',
            'fecha_emision'       => '2026-03-15',
            'gravado_10'          => 150000,
            'gravado_5'           => null, // lo que manda ManejaCamposTrait cuando el campo queda vacío
            'exento'              => null,
        ], true);

        $fila = $comprobantes->find($id);
        $this->assertSame(0, (int) $fila['gravado_5']);
        $this->assertSame(0, (int) $fila['exento']);
        $this->assertSame(150000, (int) $fila['total']);
    }

    public function testUnTenantNoVeComprobantesDeOtroTenant(): void
    {
        $comprobantes = model(Comprobante::class);
        $tipoId       = model(TipoComprobante::class)->insert(['nombre' => 'FACTURA'], true);

        $uno         = $this->crearContador('uno@test.local');
        $empresaUno  = model(Empresa::class)->find(model(Empresa::class)->insert(['contador_id' => $uno['id'], 'razon_social' => 'Empresa de uno'], true));
        $comprobantes->insert([
            'contador_id' => $uno['id'], 'empresa_id' => $empresaUno['id'], 'tipo_comprobante_id' => $tipoId,
            'tipo_registro' => 'ventas', 'razon_social' => 'X', 'identificador' => '1', 'fecha_emision' => '2026-01-01',
        ]);

        $otro         = $this->crearContador('otro@test.local');
        $empresaOtro  = model(Empresa::class)->find(model(Empresa::class)->insert(['contador_id' => $otro['id'], 'razon_social' => 'Empresa de otro'], true));
        $comprobantes->insert([
            'contador_id' => $otro['id'], 'empresa_id' => $empresaOtro['id'], 'tipo_comprobante_id' => $tipoId,
            'tipo_registro' => 'ventas', 'razon_social' => 'Y', 'identificador' => '2', 'fecha_emision' => '2026-01-01',
        ]);

        TenantContext::set($otro['id']);
        $this->assertCount(1, $comprobantes->findAll());
        $this->assertCount(0, $comprobantes->where('contador_id', $uno['id'])->findAll());
    }
}
