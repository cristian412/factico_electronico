<?php

namespace Tests\Database;

use App\Controllers\PeriodoFiscalController;
use App\Libraries\Comprobantes\ImportadorRetenciones;
use App\Libraries\TenantContext;
use App\Models\Comprobante;
use App\Models\Contador;
use App\Models\Empresa;
use App\Models\Plan;
use App\Models\RetencionRecibida;
use App\Models\TipoComprobante;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;
use PhpOffice\PhpSpreadsheet\Shared\Date as FechaExcel;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use ReflectionMethod;

/** Retenciones de IVA recibidas: importación del Excel de Marangatú y descuento en la DJ (pedido 2026-12-21). */
final class RetencionesRecibidasTest extends CIUnitTestCase
{
    use DatabaseTestTrait;

    protected $namespace = 'App';
    protected $refresh   = true;

    private const COLUMNAS = ['Tipo', 'Estado', 'Fecha de Anulación', 'Comprobante', 'RUC Informante', 'Informante', 'RUC Informado', 'Fecha Emisión', 'Total Renta', 'Comprobante Venta', 'Timbrado', 'Retenido IVA'];

    private int $empresaId;
    private int $tipoId;
    private array $archivos = [];

    protected function setUp(): void
    {
        parent::setUp();
        TenantContext::clear();

        $planId     = model(Plan::class)->insert(['slug' => 'ret', 'nombre' => 'Test', 'limite_clientes' => 10], true);
        $contadorId = model(Contador::class)->insert(['razon_social' => 'Estudio', 'email_contacto' => 'ret@test.local', 'plan_id' => $planId, 'estado' => 'activo'], true);
        TenantContext::set($contadorId);

        $this->empresaId = (int) model(Empresa::class)->insert(['contador_id' => $contadorId, 'razon_social' => 'Empresa', 'ruc' => '1234567'], true);
        $this->tipoId    = (int) model(TipoComprobante::class)->insert(['nombre' => 'FACTURA'], true);
    }

    protected function tearDown(): void
    {
        array_map('unlink', $this->archivos);
        TenantContext::clear();
        parent::tearDown();
    }

    private function excel(array $filas): string
    {
        $libro = new Spreadsheet();
        $hoja  = $libro->getActiveSheet()->setTitle('Datos');
        $hoja->fromArray(self::COLUMNAS, null, 'A1');
        foreach ($filas as $i => $cambios) {
            $base = ['Tipo' => 'RETENCION', 'Estado' => 'Aceptado', 'Fecha de Anulación' => null, 'Comprobante' => '001-001-000000' . $i, 'RUC Informante' => '80000001-5', 'Informante' => 'AGENTE SA',
                'RUC Informado' => '1234567-8', 'Fecha Emisión' => FechaExcel::PHPToExcel(strtotime('2026-11-13 UTC')), 'Total Renta' => 0, 'Comprobante Venta' => '001-001-0000280', 'Timbrado' => '111', 'Retenido IVA' => 1000];
            $hoja->fromArray(array_values(array_replace($base, $cambios)), null, 'A' . ($i + 2), true);
        }
        $ruta = tempnam(sys_get_temp_dir(), 'ret') . '.xlsx';
        (new Xlsx($libro))->save($ruta);
        $this->archivos[] = $ruta;

        return $ruta;
    }

    private function importar(array $filas, string $periodo = '2026-11'): array
    {
        return (new ImportadorRetenciones())->importar($this->excel($filas), $this->empresaId, $periodo);
    }

    private function comprobante(string $tipo, string $fecha, int $gravado10): void
    {
        model(Comprobante::class)->insert([
            'empresa_id' => $this->empresaId, 'tipo_comprobante_id' => $this->tipoId, 'tipo_registro' => $tipo, 'razon_social' => 'X',
            'identificador' => '80099999-1', 'fecha_emision' => $fecha, 'gravado_10' => $gravado10, 'estado_verificacion' => 'aprobado',
        ]);
    }

    private function resumen(string $periodo): array
    {
        $aprobados = model(Comprobante::class)->where('empresa_id', $this->empresaId)->where('periodo', $periodo)->where('estado_verificacion', 'aprobado')->findAll();

        return (new ReflectionMethod(PeriodoFiscalController::class, 'resumenIva'))->invoke(new PeriodoFiscalController(), $aprobados, $this->empresaId, $periodo);
    }

    public function testImportaYVolverASubirNoDuplica(): void
    {
        $filas = [[], ['Retenido IVA' => 500]];
        $this->assertTrue(ImportadorRetenciones::reconoce($this->excel($filas)));

        $this->assertSame(2, $this->importar($filas)['nuevas']);
        $segunda = $this->importar($filas);

        $this->assertSame([0, 2, []], [$segunda['nuevas'], $segunda['ya_existian'], $segunda['con_error']]);
        $this->assertSame(['cantidad' => 2, 'iva' => 1500], model(RetencionRecibida::class)->totalesDelPeriodo($this->empresaId, '2026-11'));
    }

    public function testUnaAnuladaNoCuentaYSeBorraSiYaEstaba(): void
    {
        $this->importar([[], []]);
        $resumen = $this->importar([[], ['Estado' => 'Anulado']]);

        $this->assertSame(1, $resumen['anuladas']);
        $this->assertSame(1000, model(RetencionRecibida::class)->totalesDelPeriodo($this->empresaId, '2026-11')['iva']);
    }

    public function testOtroPeriodoOMontoIlegibleSeInformaYNoSeImporta(): void
    {
        $resumen = $this->importar([['Fecha Emisión' => '05/10/2026'], ['Retenido IVA' => 'abc'], []]);

        $this->assertSame([2, 3], array_column($resumen['con_error'], 'fila'));
        $this->assertSame(1, $resumen['nuevas']);
    }

    public function testArchivoDeOtroRucNoImportaNada(): void
    {
        try {
            $this->importar([[], ['RUC Informado' => '7654321-0']]);
            $this->fail('Tenía que rechazar el archivo.');
        } catch (\RuntimeException $e) {
            $this->assertStringContainsString('No se importó nada', $e->getMessage());
        }
        $this->assertSame(0, model(RetencionRecibida::class)->countAllResults());
    }

    public function testLaRetencionBajaElIvaAPagar(): void
    {
        $this->comprobante('ventas', '2026-11-10', 110000); // débito 10.000
        $this->importar([['Retenido IVA' => 4000]]);

        $r = $this->resumen('2026-11');
        $this->assertSame([4000, 6000, 0], [$r['retenciones'], $r['neto_iva'], $r['saldo_financiero_siguiente']]);
    }

    public function testElSobranteDeRetencionesPasaALaCasilla51YNoALa46(): void
    {
        $this->comprobante('ventas', '2026-11-10', 11000); // débito 1.000
        $this->importar([['Retenido IVA' => 4000]]);
        $this->assertSame(-3000, $this->resumen('2026-11')['neto_iva']);

        $this->comprobante('ventas', '2026-12-10', 110000); // débito 10.000
        $r = $this->resumen('2026-12');
        $this->assertSame([0, 3000, 7000], [$r['saldo_favor_anterior'], $r['saldo_financiero_anterior'], $r['neto_iva']]);
    }

    public function testSaldoTecnicoYRetencionesNoSeMezclan(): void
    {
        $this->comprobante('compras', '2026-11-10', 22000); // crédito 2.000
        $this->importar([['Retenido IVA' => 4000]]);

        $r = $this->resumen('2026-11');
        $this->assertSame([-6000, 2000, 4000], [$r['neto_iva'], $r['saldo_tecnico_siguiente'], $r['saldo_financiero_siguiente']]);
    }

    public function testUnMesSoloConRetencionesTambienSeArrastra(): void
    {
        $this->importar([['Retenido IVA' => 4000]]);

        $this->assertSame(4000, $this->resumen('2026-12')['saldo_financiero_anterior']);
    }

    public function testLasNotasDeCreditoVanEnSusCasillasSinCambiarElIva(): void
    {
        $nota = (int) model(TipoComprobante::class)->insert(['nombre' => 'NOTA DE CRÉDITO'], true);
        foreach ([['ventas', $this->tipoId, 110000, 0], ['ventas', $nota, 11000, 2100], ['compras', $this->tipoId, 55000, 0], ['compras', $nota, 22000, 4200]] as [$libro, $tipo, $g10, $g5]) {
            model(Comprobante::class)->insert([
                'empresa_id' => $this->empresaId, 'tipo_comprobante_id' => $tipo, 'tipo_registro' => $libro, 'razon_social' => 'X',
                'identificador' => '80099999-1', 'fecha_emision' => '2026-11-10', 'gravado_10' => $g10, 'gravado_5' => $g5, 'estado_verificacion' => 'aprobado',
            ]);
        }

        $resumen  = $this->resumen('2026-11');
        $casillas = (new ReflectionMethod(PeriodoFiscalController::class, 'casillasDj'))->invoke(new PeriodoFiscalController(), $resumen);
        $montos   = array_filter(array_map(static fn ($c) => $c['monto'], $casillas));

        $this->assertSame([10 => 100000, 15 => 10000, 155 => 2000, 35 => 50000, 37 => 20000, 34 => 4000], $montos);
        // débito 11.000 + 100, crédito 7.000 + 200: igual que sin separarlas
        $this->assertSame(3900, $resumen['neto_iva']);
    }
}
