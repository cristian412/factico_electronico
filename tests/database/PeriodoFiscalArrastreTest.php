<?php

namespace Tests\Database;

use App\Controllers\PeriodoFiscalController;
use App\Libraries\TenantContext;
use App\Models\Comprobante;
use App\Models\Contador;
use App\Models\Empresa;
use App\Models\Plan;
use App\Models\TipoComprobante;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;
use ReflectionClass;

/** Arrastre de saldo a favor del contribuyente de un período al siguiente (pedido 2026-12-09). */
final class PeriodoFiscalArrastreTest extends CIUnitTestCase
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

    /** Invoca el método privado resumenIva() tal cual lo llama index(). */
    private function resumenIva(PeriodoFiscalController $controller, array $aprobados, int $empresaId, string $periodo): array
    {
        $metodo = (new ReflectionClass($controller))->getMethod('resumenIva');
        $metodo->setAccessible(true);

        return $metodo->invoke($controller, $aprobados, $empresaId, $periodo);
    }

    public function testSaldoAFavorDelMesAnteriorSeArrastraYSeResta(): void
    {
        $contador = $this->crearContador('arrastre@test.local');
        TenantContext::set($contador['id']);

        $empresaId = model(Empresa::class)->insert(['contador_id' => $contador['id'], 'razon_social' => 'Empresa arrastre'], true);
        $tipoId    = model(TipoComprobante::class)->insert(['nombre' => 'FACTURA'], true);

        $comprobantes = model(Comprobante::class);

        // Octubre: solo una compra de 110.000 gravados al 10% -> IVA
        // crédito 10.000, sin ventas -> ese período cierra con Gs. 10.000
        // a favor del contribuyente.
        $comprobantes->insert([
            'contador_id'         => $contador['id'],
            'empresa_id'          => $empresaId,
            'tipo_comprobante_id' => $tipoId,
            'tipo_registro'       => 'compras',
            'razon_social'        => 'Proveedor octubre',
            'identificador'       => '80099999-1',
            'fecha_emision'       => '2026-10-15',
            'gravado_10'          => 110000,
            'estado_verificacion' => 'aprobado',
        ]);

        // Noviembre: una venta de 55.000 gravados al 10% -> débito fiscal
        // 5.000, sin compras -> por sí solo este período le debería Gs.
        // 5.000 al Fisco, pero el crédito de octubre (10.000) lo cubre y
        // deja Gs. 5.000 a favor del contribuyente para arrastrar.
        $idNoviembre = $comprobantes->insert([
            'contador_id'         => $contador['id'],
            'empresa_id'          => $empresaId,
            'tipo_comprobante_id' => $tipoId,
            'tipo_registro'       => 'ventas',
            'razon_social'        => 'Cliente noviembre',
            'identificador'       => '80099999-1',
            'fecha_emision'       => '2026-11-15',
            'gravado_10'          => 55000,
            'estado_verificacion' => 'aprobado',
        ], true);

        $aprobadosNoviembre = [$comprobantes->find($idNoviembre)];

        $controller = new PeriodoFiscalController();
        $resumen    = $this->resumenIva($controller, $aprobadosNoviembre, $empresaId, '2026-11');

        $this->assertSame(10000, $resumen['saldo_favor_anterior']);
        $this->assertSame(5000, $resumen['neto_iva_propio']);
        $this->assertSame(-5000, $resumen['neto_iva']);
    }

    public function testSinComprobantesEnElPeriodoAnteriorNoHayArrastre(): void
    {
        $contador = $this->crearContador('sin-arrastre@test.local');
        TenantContext::set($contador['id']);

        $empresaId = model(Empresa::class)->insert(['contador_id' => $contador['id'], 'razon_social' => 'Empresa sin arrastre'], true);
        $tipoId    = model(TipoComprobante::class)->insert(['nombre' => 'FACTURA'], true);

        $comprobantes = model(Comprobante::class);
        $idNoviembre  = $comprobantes->insert([
            'contador_id'         => $contador['id'],
            'empresa_id'          => $empresaId,
            'tipo_comprobante_id' => $tipoId,
            'tipo_registro'       => 'ventas',
            'razon_social'        => 'Cliente noviembre',
            'identificador'       => '80099999-1',
            'fecha_emision'       => '2026-11-15',
            'gravado_10'          => 55000,
            'estado_verificacion' => 'aprobado',
        ], true);

        $aprobadosNoviembre = [$comprobantes->find($idNoviembre)];

        $controller = new PeriodoFiscalController();
        $resumen    = $this->resumenIva($controller, $aprobadosNoviembre, $empresaId, '2026-11');

        $this->assertSame(0, $resumen['saldo_favor_anterior']);
        $this->assertSame(5000, $resumen['neto_iva']);
    }
}
