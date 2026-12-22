<?php

namespace Tests\Database;

use App\Libraries\Integraciones\EstadoImportacionMarangatu;
use App\Libraries\TenantContext;
use App\Models\Contador;
use App\Models\Empresa;
use App\Models\MarangatuConsulta;
use App\Models\Plan;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;

/** Aviso del período fiscal con el resultado de la última importación automática (pedido 2026-12-10). */
final class EstadoImportacionMarangatuTest extends CIUnitTestCase
{
    use DatabaseTestTrait;

    protected $namespace = 'App';
    protected $refresh   = true;

    protected function setUp(): void
    {
        parent::setUp();
        TenantContext::clear();
    }

    protected function tearDown(): void
    {
        // Sin esto el refresh de la próxima prueba no puede revertir las
        // migraciones que tocan `empresas` (FK desde marangatu_consultas).
        $this->db->table('marangatu_consultas')->emptyTable();
        parent::tearDown();
    }

    private function empresa(): int
    {
        $planId     = model(Plan::class)->insert(['slug' => 'test-estado', 'nombre' => 'Test', 'limite_clientes' => 10], true);
        $contadorId = model(Contador::class)->insert([
            'razon_social'   => 'Estudio estado',
            'email_contacto' => 'estado@test.local',
            'plan_id'        => $planId,
            'estado'         => 'activo',
        ], true);
        TenantContext::set($contadorId);

        return model(Empresa::class)->insert(['contador_id' => $contadorId, 'razon_social' => 'Empresa de prueba', 'ruc' => '1234567'], true);
    }

    private function consulta(int $empresaId, string $tipo, array $parametros, bool $exitoso, string $respuesta, string $creado = '2026-12-05 12:00:00'): void
    {
        $id = model(MarangatuConsulta::class)->insert([
            'empresa_id'  => $empresaId,
            'tipo'        => $tipo,
            'parametros'  => json_encode($parametros),
            'exitoso'     => $exitoso ? 1 : 0,
            'respuesta'   => $respuesta,
            'duracion_ms' => 1000,
        ], true);
        $this->db->table('marangatu_consultas')->where('id', $id)->update(['created_at' => $creado]);
    }

    private function excel(string $tipoRegistro, string $mes = '11'): array
    {
        return ['tipo_registro' => $tipoRegistro, 'fecha_desde' => "01/{$mes}/2026", 'fecha_hasta' => "30/{$mes}/2026"];
    }

    public function testSinIntentosDevuelveNull(): void
    {
        $this->assertNull((new EstadoImportacionMarangatu())->delPeriodo($this->empresa(), '2026-11'));
    }

    public function testUsaElUltimoIntentoDeCadaPasoYSoloDelPeriodo(): void
    {
        $empresaId = $this->empresa();

        // 5/12: todo falló (el cron roto).
        $this->consulta($empresaId, 'excel_comprobantes_registrados', $this->excel('COMPRAS'), false, '22 : The requested URL returned error: 404');
        $this->consulta($empresaId, 'imputacion_compras', ['anio' => 2026, 'mes' => 11], false, json_encode('error 404'));
        // 10/12: reintento bien.
        $this->consulta($empresaId, 'excel_comprobantes_registrados', $this->excel('COMPRAS'), true, '/ruta/excel.xlsx', '2026-12-10 15:00:00');
        $this->consulta($empresaId, 'imputacion_compras', ['anio' => 2026, 'mes' => 11], true, json_encode(['ok' => true, 'sin_pendientes' => true]), '2026-12-10 15:01:00');
        $this->consulta($empresaId, 'excel_comprobantes_registrados', $this->excel('VENTAS'), true, 'sin comprobantes en el período', '2026-12-10 15:02:00');
        // Otro período: no cuenta.
        $this->consulta($empresaId, 'imputacion_ventas', ['anio' => 2026, 'mes' => 10], false, json_encode('falló octubre'), '2026-12-10 15:03:00');

        $estado = (new EstadoImportacionMarangatu())->delPeriodo($empresaId, '2026-11');

        $this->assertTrue($estado['ok']);
        $this->assertSame('10/12/2026 12:02', $estado['fecha']); // UTC → hora de Paraguay
        $this->assertCount(3, $estado['pasos']);
        $this->assertSame('Nada pendiente de imputar.', $estado['pasos'][0]['detalle']);
        $this->assertStringContainsString('no tiene comprobantes', $estado['pasos'][2]['detalle']);
    }

    public function testUnPasoFallidoMarcaElPeriodoConErrorYMuestraElMensaje(): void
    {
        $empresaId = $this->empresa();

        $this->consulta($empresaId, 'excel_comprobantes_registrados', $this->excel('COMPRAS'), true, '/ruta/excel.xlsx');
        $this->consulta($empresaId, 'imputacion_ventas', ['anio' => 2026, 'mes' => 11], false, json_encode('RuntimeError: No se pudo capturar el token t3 tras el login'));

        $estado = (new EstadoImportacionMarangatu())->delPeriodo($empresaId, '2026-11');

        $this->assertFalse($estado['ok']);
        $this->assertFalse($estado['pasos'][1]['ok']);
        $this->assertSame('RuntimeError: No se pudo capturar el token t3 tras el login', $estado['pasos'][1]['detalle']);
    }

    public function testLasRetencionesSonUnPasoMas(): void
    {
        $empresaId = $this->empresa();
        $this->consulta($empresaId, 'excel_comprobantes_registrados', $this->excel('VENTAS'), true, 'sin comprobantes en el período');
        $this->consulta($empresaId, 'excel_comprobantes_registrados', $this->excel('RETENCIONES'), true, 'sin comprobantes en el período');

        $pasos = (new EstadoImportacionMarangatu())->delPeriodo($empresaId, '2026-11')['pasos'];

        $this->assertCount(2, $pasos);
        $this->assertSame('No hay retenciones recibidas en el período.', $pasos[1]['detalle']);
    }
}
