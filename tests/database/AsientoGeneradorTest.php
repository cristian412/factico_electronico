<?php

namespace Tests\Database;

use App\Libraries\Contabilidad\AsientoGenerador;
use App\Libraries\TenantContext;
use App\Models\AsientoDetalle;
use App\Models\Empresa;
use App\Models\Comprobante;
use App\Models\ConfiguracionContable;
use App\Models\Contador;
use App\Models\CuentaContable;
use App\Models\ImputacionContable;
use App\Models\Plan;
use App\Models\TipoComprobante;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;

final class AsientoGeneradorTest extends CIUnitTestCase
{
    use DatabaseTestTrait;

    protected $namespace = 'App';
    protected $refresh   = true;

    private int $empresaId;
    private int $tipoComprobanteId;
    private int $cuentaGastoId;
    private int $cuentaProveedoresId;
    private int $cuentaCajaId;
    private int $cuentaIvaCredito10Id;
    private int $cuentaClientesId;
    private int $cuentaIvaDebito10Id;
    private int $cuentaVentasId;

    protected function setUp(): void
    {
        parent::setUp();
        TenantContext::clear();

        $planId     = model(Plan::class)->insert(['slug' => 'test', 'nombre' => 'Test', 'limite_clientes' => 10], true);
        $contadorId = model(Contador::class)->insert(['razon_social' => 'Estudio', 'email_contacto' => 'a@test.local', 'plan_id' => $planId, 'estado' => 'activo'], true);
        TenantContext::set($contadorId);

        $this->empresaId           = model(Empresa::class)->insert(['contador_id' => $contadorId, 'razon_social' => 'Empresa'], true);
        $this->tipoComprobanteId   = model(TipoComprobante::class)->insert(['nombre' => 'FACTURA'], true);
        $this->cuentaGastoId       = $this->cuenta('521', 'Gastos de Administración', 'deudora');
        $this->cuentaProveedoresId = $this->cuenta('2111', 'Proveedores', 'acreedora');
        $this->cuentaCajaId        = $this->cuenta('11111', 'Caja', 'deudora');
        $this->cuentaIvaCredito10Id = $this->cuenta('11212', 'IVA Crédito 10%', 'deudora');
        $this->cuentaClientesId     = $this->cuenta('11211', 'Clientes', 'deudora');
        $this->cuentaIvaDebito10Id  = $this->cuenta('2121', 'IVA Débito 10%', 'acreedora');
        $this->cuentaVentasId       = $this->cuenta('411', 'Ventas Gravadas 10%', 'acreedora');
    }

    private function cuenta(string $codigo, string $nombre, string $naturaleza): int
    {
        return model(CuentaContable::class)->insert(['empresa_id' => $this->empresaId, 'codigo' => $codigo, 'nombre' => $nombre, 'naturaleza' => $naturaleza], true);
    }

    private function comprobante(array $overrides = []): array
    {
        $id = model(Comprobante::class)->insert(array_merge([
            'empresa_id'          => $this->empresaId,
            'tipo_comprobante_id' => $this->tipoComprobanteId,
            'tipo_registro'       => 'compras',
            'identificador'       => '80099999-1',
            'razon_social'        => 'Proveedor X',
            'fecha_emision'       => '2026-03-10',
            'condicion_venta'     => 'credito',
            'gravado_10'          => 110000,
            'gravado_5'           => 0,
            'exento'              => 0,
        ], $overrides), true);

        return model(Comprobante::class)->find($id);
    }

    public function testFallaSinConfiguracionContable(): void
    {
        $comprobante = $this->comprobante();
        $resultado   = (new AsientoGenerador())->generarDesdeComprobante($comprobante);

        $this->assertFalse($resultado['ok']);
        $this->assertStringContainsString('proveedores', $resultado['motivo']);
    }

    public function testGeneraUnAsientoBalanceadoParaUnaCompraACredito(): void
    {
        model(ConfiguracionContable::class)->guardarParaEmpresa($this->empresaId, [
            'cuenta_proveedores_id'    => $this->cuentaProveedoresId,
            'cuenta_iva_credito_10_id' => $this->cuentaIvaCredito10Id,
        ]);
        model(ImputacionContable::class)->insert([
            'empresa_id' => $this->empresaId, 'tipo_registro' => 'compras', 'categoria_id' => null, 'cuenta_id' => $this->cuentaGastoId,
        ]);

        // 110.000 con IVA 10% "por dentro": iva = 110000/11 = 10000, neto = 100000
        $comprobante = $this->comprobante(['gravado_10' => 110000]);

        $resultado = (new AsientoGenerador())->generarDesdeComprobante($comprobante);

        $this->assertTrue($resultado['ok'], $resultado['motivo'] ?? '');
        $this->assertNotNull($resultado['asiento_id']);

        $detalles = model(AsientoDetalle::class)->where('asiento_id', $resultado['asiento_id'])->findAll();
        $porCuenta = array_column($detalles, null, 'cuenta_id');

        $this->assertSame(100000, (int) $porCuenta[$this->cuentaGastoId]['debe']);
        $this->assertSame(10000, (int) $porCuenta[$this->cuentaIvaCredito10Id]['debe']);
        $this->assertSame(110000, (int) $porCuenta[$this->cuentaProveedoresId]['haber']);

        $sumaDebe  = array_sum(array_column($detalles, 'debe'));
        $sumaHaber = array_sum(array_column($detalles, 'haber'));
        $this->assertSame($sumaDebe, $sumaHaber);
        $this->assertSame(110000, $sumaDebe);

        // el comprobante queda linkeado al asiento
        $this->assertSame($resultado['asiento_id'], model(Comprobante::class)->find($comprobante['id'])['asiento_id']);
    }

    public function testGeneraUnAsientoParaUnaVentaAlContado(): void
    {
        model(ConfiguracionContable::class)->guardarParaEmpresa($this->empresaId, [
            'cuenta_caja_id'          => $this->cuentaCajaId,
            'cuenta_iva_debito_10_id' => $this->cuentaIvaDebito10Id,
        ]);
        model(ImputacionContable::class)->insert([
            'empresa_id' => $this->empresaId, 'tipo_registro' => 'ventas', 'categoria_id' => null, 'cuenta_id' => $this->cuentaVentasId,
        ]);

        $comprobante = $this->comprobante(['tipo_registro' => 'ventas', 'condicion_venta' => 'contado', 'gravado_10' => 55000]);

        $resultado = (new AsientoGenerador())->generarDesdeComprobante($comprobante);

        $this->assertTrue($resultado['ok'], $resultado['motivo'] ?? '');

        $detalles  = model(AsientoDetalle::class)->where('asiento_id', $resultado['asiento_id'])->findAll();
        $porCuenta = array_column($detalles, null, 'cuenta_id');

        $this->assertSame(55000, (int) $porCuenta[$this->cuentaCajaId]['debe']);
        $this->assertSame(5000, (int) $porCuenta[$this->cuentaIvaDebito10Id]['haber']);
        $this->assertSame(50000, (int) $porCuenta[$this->cuentaVentasId]['haber']);
    }

    public function testFallaSiNoHayImputacionParaLaCategoria(): void
    {
        model(ConfiguracionContable::class)->guardarParaEmpresa($this->empresaId, ['cuenta_proveedores_id' => $this->cuentaProveedoresId]);

        $comprobante = $this->comprobante();
        $resultado   = (new AsientoGenerador())->generarDesdeComprobante($comprobante);

        $this->assertFalse($resultado['ok']);
        $this->assertStringContainsString('imputación', $resultado['motivo']);
    }

    /**
     * "Es una mercadería o un bien de uso" — el pedido explícito de
     * Cristian: poder repartir un mismo comprobante entre dos cuentas
     * distintas (una por balde de monto), sin depender de la categoría.
     */
    public function testUnaCuentaElegidaAManoPorBaldeGeneraLineasSeparadas(): void
    {
        model(ConfiguracionContable::class)->guardarParaEmpresa($this->empresaId, [
            'cuenta_proveedores_id'    => $this->cuentaProveedoresId,
            'cuenta_iva_credito_10_id' => $this->cuentaIvaCredito10Id,
        ]);
        // OJO: sin ninguna ImputacionContable configurada — la elección
        // manual por balde tiene que alcanzar sola, sin categoría.
        $cuentaMercaderia = $this->cuenta('511', 'Costo de Mercaderías', 'deudora');
        $cuentaBienUso    = $this->cuenta('131', 'Bienes de Uso', 'deudora');

        $comprobante = $this->comprobante([
            'gravado_10'       => 110000, // -> neto 100.000 a Mercaderías
            'exento'           => 50000,  // -> a Bienes de Uso
            'cuenta_grav_10_id' => $cuentaMercaderia,
            'cuenta_exenta_id'  => $cuentaBienUso,
        ]);

        $resultado = (new AsientoGenerador())->generarDesdeComprobante($comprobante);

        $this->assertTrue($resultado['ok'], $resultado['motivo'] ?? '');

        $detalles  = model(AsientoDetalle::class)->where('asiento_id', $resultado['asiento_id'])->findAll();
        $porCuenta = array_column($detalles, null, 'cuenta_id');

        $this->assertSame(100000, (int) $porCuenta[$cuentaMercaderia]['debe']);
        $this->assertSame(50000, (int) $porCuenta[$cuentaBienUso]['debe']);
        $this->assertSame(10000, (int) $porCuenta[$this->cuentaIvaCredito10Id]['debe']);
        $this->assertSame(160000, (int) $porCuenta[$this->cuentaProveedoresId]['haber']);

        $sumaDebe  = array_sum(array_column($detalles, 'debe'));
        $sumaHaber = array_sum(array_column($detalles, 'haber'));
        $this->assertSame($sumaDebe, $sumaHaber);
    }

    public function testLosNumerosDeAsientoSonCorrelativosPorEmpresa(): void
    {
        model(ConfiguracionContable::class)->guardarParaEmpresa($this->empresaId, [
            'cuenta_proveedores_id' => $this->cuentaProveedoresId,
            'cuenta_iva_credito_10_id' => $this->cuentaIvaCredito10Id,
        ]);
        model(ImputacionContable::class)->insert([
            'empresa_id' => $this->empresaId, 'tipo_registro' => 'compras', 'categoria_id' => null, 'cuenta_id' => $this->cuentaGastoId,
        ]);

        $generador = new AsientoGenerador();
        $r1 = $generador->generarDesdeComprobante($this->comprobante());
        $r2 = $generador->generarDesdeComprobante($this->comprobante());

        $numero1 = model(\App\Models\Asiento::class)->find($r1['asiento_id'])['numero'];
        $numero2 = model(\App\Models\Asiento::class)->find($r2['asiento_id'])['numero'];

        $this->assertSame(1, (int) $numero1);
        $this->assertSame(2, (int) $numero2);
    }
}
