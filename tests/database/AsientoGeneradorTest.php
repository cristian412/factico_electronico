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
            'empresa_id' => $this->empresaId, 'tipo_registro' => 'compras', 'cuenta_id' => $this->cuentaGastoId,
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
            'empresa_id' => $this->empresaId, 'tipo_registro' => 'ventas', 'cuenta_id' => $this->cuentaVentasId,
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

    public function testFallaSiNoHayCuentaPorDefectoConfiguradaParaElLibro(): void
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
     * distintas (una por balde de monto), sin depender de la cuenta por
     * defecto del libro.
     */
    public function testUnaCuentaElegidaAManoPorBaldeGeneraLineasSeparadas(): void
    {
        model(ConfiguracionContable::class)->guardarParaEmpresa($this->empresaId, [
            'cuenta_proveedores_id'    => $this->cuentaProveedoresId,
            'cuenta_iva_credito_10_id' => $this->cuentaIvaCredito10Id,
        ]);
        // OJO: sin ninguna ImputacionContable configurada — la elección
        // manual por balde tiene que alcanzar sola, sin la cuenta por
        // defecto del libro.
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

    /**
     * Retención en una compra: la empresa es quien retiene, así que lo
     * retenido queda a PAGAR (pasivo) — el proveedor cobra menos, la
     * empresa le debe esa plata a la SET.
     */
    public function testCompraConRetencionRestaDelNetoAProveedoresYVaAPasivo(): void
    {
        $cuentaRetIva   = $this->cuenta('2123', 'Retenciones IVA a Pagar', 'acreedora');
        $cuentaRetRenta = $this->cuenta('2124', 'Retenciones Renta a Pagar', 'acreedora');

        model(ConfiguracionContable::class)->guardarParaEmpresa($this->empresaId, [
            'cuenta_proveedores_id'              => $this->cuentaProveedoresId,
            'cuenta_iva_credito_10_id'           => $this->cuentaIvaCredito10Id,
            'cuenta_retencion_iva_compras_id'    => $cuentaRetIva,
            'cuenta_retencion_renta_compras_id'  => $cuentaRetRenta,
        ]);
        model(ImputacionContable::class)->insert([
            'empresa_id' => $this->empresaId, 'tipo_registro' => 'compras', 'cuenta_id' => $this->cuentaGastoId,
        ]);

        // total 110.000 (neto 100.000 + IVA 10.000), retienen 3.000 de IVA y 2.000 de Renta
        $comprobante = $this->comprobante(['gravado_10' => 110000, 'retencion_iva' => 3000, 'retencion_renta' => 2000]);

        $resultado = (new AsientoGenerador())->generarDesdeComprobante($comprobante);

        $this->assertTrue($resultado['ok'], $resultado['motivo'] ?? '');

        $detalles  = model(AsientoDetalle::class)->where('asiento_id', $resultado['asiento_id'])->findAll();
        $porCuenta = array_column($detalles, null, 'cuenta_id');

        $this->assertSame(100000, (int) $porCuenta[$this->cuentaGastoId]['debe']);
        $this->assertSame(10000, (int) $porCuenta[$this->cuentaIvaCredito10Id]['debe']);
        $this->assertSame(105000, (int) $porCuenta[$this->cuentaProveedoresId]['haber']); // 110.000 - 5.000 retenido
        $this->assertSame(3000, (int) $porCuenta[$cuentaRetIva]['haber']);
        $this->assertSame(2000, (int) $porCuenta[$cuentaRetRenta]['haber']);

        $sumaDebe  = array_sum(array_column($detalles, 'debe'));
        $sumaHaber = array_sum(array_column($detalles, 'haber'));
        $this->assertSame($sumaDebe, $sumaHaber);
        $this->assertSame(110000, $sumaDebe);
    }

    /**
     * Retención en una venta: un agente de retención le retiene a la
     * empresa, así que lo retenido queda A FAVOR (activo) — la empresa
     * cobra menos, pero tiene un crédito contra la SET por esa plata.
     */
    public function testVentaConRetencionRestaDelNetoCobradoYVaAActivo(): void
    {
        $cuentaRetIva = $this->cuenta('11311', 'Retenciones IVA a Favor', 'deudora');

        model(ConfiguracionContable::class)->guardarParaEmpresa($this->empresaId, [
            'cuenta_clientes_id'               => $this->cuentaClientesId,
            'cuenta_iva_debito_10_id'          => $this->cuentaIvaDebito10Id,
            'cuenta_retencion_iva_ventas_id'   => $cuentaRetIva,
        ]);
        model(ImputacionContable::class)->insert([
            'empresa_id' => $this->empresaId, 'tipo_registro' => 'ventas', 'cuenta_id' => $this->cuentaVentasId,
        ]);

        $comprobante = $this->comprobante(['tipo_registro' => 'ventas', 'condicion_venta' => 'credito', 'gravado_10' => 110000, 'retencion_iva' => 3000]);

        $resultado = (new AsientoGenerador())->generarDesdeComprobante($comprobante);

        $this->assertTrue($resultado['ok'], $resultado['motivo'] ?? '');

        $detalles  = model(AsientoDetalle::class)->where('asiento_id', $resultado['asiento_id'])->findAll();
        $porCuenta = array_column($detalles, null, 'cuenta_id');

        $this->assertSame(107000, (int) $porCuenta[$this->cuentaClientesId]['debe']); // 110.000 - 3.000 retenido
        $this->assertSame(3000, (int) $porCuenta[$cuentaRetIva]['debe']);
        $this->assertSame(10000, (int) $porCuenta[$this->cuentaIvaDebito10Id]['haber']);
        $this->assertSame(100000, (int) $porCuenta[$this->cuentaVentasId]['haber']);

        $sumaDebe  = array_sum(array_column($detalles, 'debe'));
        $sumaHaber = array_sum(array_column($detalles, 'haber'));
        $this->assertSame($sumaDebe, $sumaHaber);
    }

    public function testFallaSiLaRetencionSuperaElTotal(): void
    {
        model(ConfiguracionContable::class)->guardarParaEmpresa($this->empresaId, [
            'cuenta_proveedores_id'    => $this->cuentaProveedoresId,
            'cuenta_iva_credito_10_id' => $this->cuentaIvaCredito10Id,
        ]);
        model(ImputacionContable::class)->insert([
            'empresa_id' => $this->empresaId, 'tipo_registro' => 'compras', 'cuenta_id' => $this->cuentaGastoId,
        ]);

        $comprobante = $this->comprobante(['gravado_10' => 110000, 'retencion_iva' => 999999]);
        $resultado   = (new AsientoGenerador())->generarDesdeComprobante($comprobante);

        $this->assertFalse($resultado['ok']);
        $this->assertStringContainsString('retenciones', $resultado['motivo']);
    }

    public function testFallaSiHayRetencionSinCuentaConfigurada(): void
    {
        model(ConfiguracionContable::class)->guardarParaEmpresa($this->empresaId, [
            'cuenta_proveedores_id'    => $this->cuentaProveedoresId,
            'cuenta_iva_credito_10_id' => $this->cuentaIvaCredito10Id,
        ]);
        model(ImputacionContable::class)->insert([
            'empresa_id' => $this->empresaId, 'tipo_registro' => 'compras', 'cuenta_id' => $this->cuentaGastoId,
        ]);

        $comprobante = $this->comprobante(['gravado_10' => 110000, 'retencion_iva' => 3000]);
        $resultado   = (new AsientoGenerador())->generarDesdeComprobante($comprobante);

        $this->assertFalse($resultado['ok']);
        $this->assertStringContainsString('retención', $resultado['motivo']);
    }

    /**
     * "[F8] Gast/Inv" de Starsoft: partir una misma compra entre gasto e
     * inversión (bien de uso). Se descuenta del balde de gravado_10 y se
     * suma como una línea aparte a la cuenta de activo elegida, sin
     * tocar el resto del asiento.
     */
    public function testMontoDeInversionSeDescuentaDelBaldeYVaAUnaCuentaAparte(): void
    {
        model(ConfiguracionContable::class)->guardarParaEmpresa($this->empresaId, [
            'cuenta_proveedores_id'    => $this->cuentaProveedoresId,
            'cuenta_iva_credito_10_id' => $this->cuentaIvaCredito10Id,
        ]);
        model(ImputacionContable::class)->insert([
            'empresa_id' => $this->empresaId, 'tipo_registro' => 'compras', 'cuenta_id' => $this->cuentaGastoId,
        ]);
        $cuentaActivoFijo = $this->cuenta('1212', 'Rodados', 'deudora');

        // 110.000 con IVA 10% -> neto 100.000; de eso, 30.000 es inversión (activo fijo)
        $comprobante = $this->comprobante(['gravado_10' => 110000, 'monto_inversion' => 30000, 'cuenta_inversion_id' => $cuentaActivoFijo]);

        $resultado = (new AsientoGenerador())->generarDesdeComprobante($comprobante);

        $this->assertTrue($resultado['ok'], $resultado['motivo'] ?? '');

        $detalles  = model(AsientoDetalle::class)->where('asiento_id', $resultado['asiento_id'])->findAll();
        $porCuenta = array_column($detalles, null, 'cuenta_id');

        $this->assertSame(70000, (int) $porCuenta[$this->cuentaGastoId]['debe']); // 100.000 - 30.000
        $this->assertSame(30000, (int) $porCuenta[$cuentaActivoFijo]['debe']);
        $this->assertSame(10000, (int) $porCuenta[$this->cuentaIvaCredito10Id]['debe']);
        $this->assertSame(110000, (int) $porCuenta[$this->cuentaProveedoresId]['haber']);

        $sumaDebe  = array_sum(array_column($detalles, 'debe'));
        $sumaHaber = array_sum(array_column($detalles, 'haber'));
        $this->assertSame($sumaDebe, $sumaHaber);
    }

    public function testFallaSiElMontoDeInversionNoTieneCuentaElegida(): void
    {
        model(ConfiguracionContable::class)->guardarParaEmpresa($this->empresaId, [
            'cuenta_proveedores_id'    => $this->cuentaProveedoresId,
            'cuenta_iva_credito_10_id' => $this->cuentaIvaCredito10Id,
        ]);
        model(ImputacionContable::class)->insert([
            'empresa_id' => $this->empresaId, 'tipo_registro' => 'compras', 'cuenta_id' => $this->cuentaGastoId,
        ]);

        $comprobante = $this->comprobante(['gravado_10' => 110000, 'monto_inversion' => 30000]);
        $resultado   = (new AsientoGenerador())->generarDesdeComprobante($comprobante);

        $this->assertFalse($resultado['ok']);
        $this->assertStringContainsString('inversión', $resultado['motivo']);
    }

    public function testFallaSiElMontoDeInversionSuperaElNetoImputable(): void
    {
        model(ConfiguracionContable::class)->guardarParaEmpresa($this->empresaId, [
            'cuenta_proveedores_id'    => $this->cuentaProveedoresId,
            'cuenta_iva_credito_10_id' => $this->cuentaIvaCredito10Id,
        ]);
        model(ImputacionContable::class)->insert([
            'empresa_id' => $this->empresaId, 'tipo_registro' => 'compras', 'cuenta_id' => $this->cuentaGastoId,
        ]);
        $cuentaActivoFijo = $this->cuenta('1212', 'Rodados', 'deudora');

        // neto imputable es 100.000 (110.000 con IVA 10% adentro) — pedir 200.000 de inversión no puede
        $comprobante = $this->comprobante(['gravado_10' => 110000, 'monto_inversion' => 200000, 'cuenta_inversion_id' => $cuentaActivoFijo]);
        $resultado   = (new AsientoGenerador())->generarDesdeComprobante($comprobante);

        $this->assertFalse($resultado['ok']);
        $this->assertStringContainsString('neto imputable', $resultado['motivo']);
    }

    public function testFallaSiHayMontoDeInversionEnUnaVenta(): void
    {
        model(ConfiguracionContable::class)->guardarParaEmpresa($this->empresaId, [
            'cuenta_caja_id'          => $this->cuentaCajaId,
            'cuenta_iva_debito_10_id' => $this->cuentaIvaDebito10Id,
        ]);
        model(ImputacionContable::class)->insert([
            'empresa_id' => $this->empresaId, 'tipo_registro' => 'ventas', 'cuenta_id' => $this->cuentaVentasId,
        ]);
        $cuentaActivoFijo = $this->cuenta('1212', 'Rodados', 'deudora');

        $comprobante = $this->comprobante(['tipo_registro' => 'ventas', 'condicion_venta' => 'contado', 'gravado_10' => 55000, 'monto_inversion' => 10000, 'cuenta_inversion_id' => $cuentaActivoFijo]);
        $resultado   = (new AsientoGenerador())->generarDesdeComprobante($comprobante);

        $this->assertFalse($resultado['ok']);
        $this->assertStringContainsString('no aplica', $resultado['motivo']);
    }

    public function testLosNumerosDeAsientoSonCorrelativosPorEmpresa(): void
    {
        model(ConfiguracionContable::class)->guardarParaEmpresa($this->empresaId, [
            'cuenta_proveedores_id' => $this->cuentaProveedoresId,
            'cuenta_iva_credito_10_id' => $this->cuentaIvaCredito10Id,
        ]);
        model(ImputacionContable::class)->insert([
            'empresa_id' => $this->empresaId, 'tipo_registro' => 'compras', 'cuenta_id' => $this->cuentaGastoId,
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
