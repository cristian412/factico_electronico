<?php

namespace Tests\Database;

use App\Libraries\TenantContext;
use App\Models\Cliente;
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
        $cliente  = model(Cliente::class)->find(model(Cliente::class)->insert(['contador_id' => $contador['id'], 'razon_social' => 'Cliente uno'], true));
        $tipoId   = model(TipoComprobante::class)->insert(['nombre' => 'FACTURA'], true);

        $comprobantes = model(Comprobante::class);
        $id           = $comprobantes->insert([
            'contador_id'         => $contador['id'],
            'cliente_id'          => $cliente['id'],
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

    public function testUnTenantNoVeComprobantesDeOtroTenant(): void
    {
        $comprobantes = model(Comprobante::class);
        $tipoId       = model(TipoComprobante::class)->insert(['nombre' => 'FACTURA'], true);

        $uno         = $this->crearContador('uno@test.local');
        $clienteUno  = model(Cliente::class)->find(model(Cliente::class)->insert(['contador_id' => $uno['id'], 'razon_social' => 'Cliente de uno'], true));
        $comprobantes->insert([
            'contador_id' => $uno['id'], 'cliente_id' => $clienteUno['id'], 'tipo_comprobante_id' => $tipoId,
            'tipo_registro' => 'ventas', 'razon_social' => 'X', 'identificador' => '1', 'fecha_emision' => '2026-01-01',
        ]);

        $otro         = $this->crearContador('otro@test.local');
        $clienteOtro  = model(Cliente::class)->find(model(Cliente::class)->insert(['contador_id' => $otro['id'], 'razon_social' => 'Cliente de otro'], true));
        $comprobantes->insert([
            'contador_id' => $otro['id'], 'cliente_id' => $clienteOtro['id'], 'tipo_comprobante_id' => $tipoId,
            'tipo_registro' => 'ventas', 'razon_social' => 'Y', 'identificador' => '2', 'fecha_emision' => '2026-01-01',
        ]);

        TenantContext::set($otro['id']);
        $this->assertCount(1, $comprobantes->findAll());
        $this->assertCount(0, $comprobantes->where('contador_id', $uno['id'])->findAll());
    }
}
