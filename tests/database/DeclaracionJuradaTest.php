<?php

namespace Tests\Database;

use App\Libraries\Integraciones\MarangatuClient;
use App\Libraries\TenantContext;
use App\Models\Contador;
use App\Models\DeclaracionJurada;
use App\Models\Documento;
use App\Models\Empresa;
use App\Models\Plan;
use App\Models\TipoDocumento;
use CodeIgniter\HTTP\CURLRequest;
use CodeIgniter\HTTP\Response;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;

/** Guardar en FACTICO el resultado de una DJ IVA presentada ante Marangatú (pedido 2026-12-09). */
final class DeclaracionJuradaTest extends CIUnitTestCase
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

    private function resumen(array $overrides = []): array
    {
        return array_merge([
            'ruc'                => '1234567',
            'periodo'            => '202611',
            'impuesto'           => '211',
            'formulario'         => '120 V4',
            'numero_orden'       => '11111111111',
            'control'            => 'abcd1234',
            'fecha_presentacion' => '2026-12-09 17:01:00',
            'presentado_por'     => 'TEST',
            'casillas'           => ['10' => 0, '151' => 0, '35' => 1914039, '32' => 22000, '46' => 18363],
        ], $overrides);
    }

    public function testGuardaLaDeclaracionDeUnaEmpresaExistentePorRuc(): void
    {
        $contador = $this->crearContador('dj@test.local');
        TenantContext::set($contador['id']);

        $empresaId = model(Empresa::class)->insert(['contador_id' => $contador['id'], 'razon_social' => 'Empresa de prueba', 'ruc' => '1234567'], true);

        $resultado = (new MarangatuClient())->guardarDeclaracionPresentada($this->resumen());

        $this->assertTrue($resultado['ok']);

        $fila = model(DeclaracionJurada::class)->find($resultado['id']);
        $this->assertSame($empresaId, $fila['empresa_id']);
        $this->assertSame('2026-11', $fila['periodo']);
        $this->assertSame('211', $fila['impuesto']);
        $this->assertSame('11111111111', $fila['numero_orden']);
        $this->assertSame(['10' => 0, '151' => 0, '35' => 1914039, '32' => 22000, '46' => 18363], $fila['casillas']);
    }

    public function testNoInventaUnaEmpresaSiElRucNoExisteEnFactico(): void
    {
        $contador = $this->crearContador('dj-sinempresa@test.local');
        TenantContext::set($contador['id']);

        $resultado = (new MarangatuClient())->guardarDeclaracionPresentada($this->resumen(['ruc' => '9999999']));

        $this->assertFalse($resultado['ok']);
        $this->assertStringContainsString('9999999', $resultado['error']);
        $this->assertSame(0, model(DeclaracionJurada::class)->countAll());
    }

    public function testVolverAGuardarElMismoPeriodoActualizaEnVezDeDuplicar(): void
    {
        $contador = $this->crearContador('dj-dup@test.local');
        TenantContext::set($contador['id']);

        model(Empresa::class)->insert(['contador_id' => $contador['id'], 'razon_social' => 'Empresa de prueba', 'ruc' => '1234567'], true);

        $primero  = (new MarangatuClient())->guardarDeclaracionPresentada($this->resumen());
        $segundo  = (new MarangatuClient())->guardarDeclaracionPresentada($this->resumen(['numero_orden' => '99999']));

        $this->assertSame($primero['id'], $segundo['id']);
        $this->assertSame(1, model(DeclaracionJurada::class)->countAll());
        $this->assertSame('99999', model(DeclaracionJurada::class)->find($segundo['id'])['numero_orden']);
    }

    public function testAlPresentarGuardaLaDeclaracionNormalizadaEnDocumentos(): void
    {
        $contador = $this->crearContador('dj-pdf@test.local');
        TenantContext::set($contador['id']);

        $empresaId = model(Empresa::class)->insert(['contador_id' => $contador['id'], 'razon_social' => 'Empresa de prueba', 'ruc' => '1234567', 'marangatu_pass' => 'x'], true);
        $empresa   = model(Empresa::class)->find($empresaId);
        if (! model(TipoDocumento::class)->where('nombre', 'Declaración Jurada')->first()) {
            model(TipoDocumento::class)->insert(['nombre' => 'Declaración Jurada']);
        }

        $pdf      = "%PDF-1.4\n% prueba\n%%EOF";
        $respuesta = new Response(config('App'));
        $respuesta->setBody(json_encode([
            'ok'        => true,
            'estado'    => 'completo',
            'resultado' => [
                'ok'                     => true,
                'duplicada'              => false,
                'numero_orden'           => 12099999999,
                'formulario'             => '120',
                'declaracion_pdf_base64' => base64_encode($pdf),
                'respuesta_cruda'        => ['exito' => true],
            ],
        ]));
        $http = $this->createMock(CURLRequest::class);
        $http->method('request')->willReturn($respuesta);

        $estado = (new MarangatuClient($http))->obtenerEstadoPresentacionDjIva($empresa, 'job-pdf-1', '2026-11');

        $this->assertTrue($estado["ok"], $estado["error"] ?? "");
        $this->assertArrayNotHasKey('declaracion_pdf_base64', $estado['resultado']);
        $this->assertArrayNotHasKey('respuesta_cruda', $estado['resultado']);
        $this->assertNotEmpty($estado['resultado']['documento_id']);

        $documento = model(Documento::class)->find($estado['resultado']['documento_id']);
        $this->assertSame('2026-11', $documento['periodo']);
        $this->assertSame($documento['id'] . '.pdf', $documento['archivo']);
        $ruta = WRITEPATH . 'uploads/documentos/' . $contador['id'] . '/' . $documento['archivo'];
        $this->assertSame($pdf, file_get_contents($ruta));
        unlink($ruta);

        // El mismo job polleado otra vez no vuelve a guardar el PDF.
        $repetido = (new MarangatuClient($http))->obtenerEstadoPresentacionDjIva($empresa, 'job-pdf-1', '2026-11');
        $this->assertSame((int) $documento['id'], $repetido['resultado']['documento_id']);
        $this->assertSame(1, model(Documento::class)->where('empresa_id', $empresaId)->countAllResults());
    }
}
