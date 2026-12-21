<?php

namespace Tests\Database;

use App\Libraries\Integraciones\MarangatuClient;
use App\Libraries\TenantContext;
use App\Models\Contador;
use App\Models\Documento;
use App\Models\Empresa;
use App\Models\MarangatuConsulta;
use App\Models\Plan;
use App\Models\TipoDocumento;
use CodeIgniter\HTTP\CURLRequest;
use CodeIgniter\HTTP\Response;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;

/** Talón Form. 241 del registro mensual de comprobantes (RG 90) presentado desde FACTICO (pedido 2026-12-10). */
final class TalonRg90Test extends CIUnitTestCase
{
    use DatabaseTestTrait;

    protected $namespace = 'App';
    protected $refresh   = true;

    private const PDF = "%PDF-1.4\n% talon de prueba\n%%EOF";

    protected function setUp(): void
    {
        parent::setUp();
        TenantContext::clear();
    }

    protected function tearDown(): void
    {
        // Sin esto el refresh de la próxima prueba no puede revertir la
        // migración del catálogo de tipos de documento (FK desde documentos).
        $this->db->table('documentos')->emptyTable();
        parent::tearDown();
    }

    private function empresaDePrueba(string $email): array
    {
        $planId    = model(Plan::class)->insert(['slug' => 'test-' . $email, 'nombre' => 'Test', 'limite_clientes' => 10], true);
        $contadorId = model(Contador::class)->insert([
            'razon_social'   => 'Estudio ' . $email,
            'email_contacto' => $email,
            'plan_id'        => $planId,
            'estado'         => 'activo',
        ], true);
        TenantContext::set($contadorId);

        if (! model(TipoDocumento::class)->where('nombre', 'Constancia Declaración RG 90')->first()) {
            model(TipoDocumento::class)->insert(['nombre' => 'Constancia Declaración RG 90']);
        }

        $empresaId = model(Empresa::class)->insert(['contador_id' => $contadorId, 'razon_social' => 'Empresa de prueba', 'ruc' => '1234567', 'marangatu_pass' => 'x'], true);

        return model(Empresa::class)->find($empresaId);
    }

    private function clienteQueResponde(array $resultado): MarangatuClient
    {
        $respuesta = new Response(config('App'));
        $respuesta->setBody(json_encode(['ok' => true, 'estado' => 'completo', 'resultado' => $resultado]));
        $http = $this->createMock(CURLRequest::class);
        $http->method('request')->willReturn($respuesta);

        return new MarangatuClient($http);
    }

    private function resultadoTalon(array $overrides = []): array
    {
        return array_merge([
            'ok'                     => true,
            'ya_presentado'          => false,
            'periodo'                => 202611,
            'numero_declaracion'     => '24199999999',
            'documento'              => 1699999999,
            'fecha_presentacion'     => '2026-12-10',
            'mensaje'                => 'El Formulario 241- Talón de Presentación ha sido generado satisfactoriamente. ',
            'comprobante_pdf_base64' => base64_encode(self::PDF),
            'comprobante'            => ['bytes' => strlen(self::PDF)],
        ], $overrides);
    }

    public function testGuardaElComprobanteComoConstanciaRg90DelPeriodo(): void
    {
        $empresa = $this->empresaDePrueba('talon-1@test.local');
        $cliente = $this->clienteQueResponde($this->resultadoTalon());

        $estado = $cliente->obtenerEstadoPresentacionTalon($empresa, 'job-talon-1', '2026-11');

        $this->assertTrue($estado['ok'], $estado['error'] ?? '');
        $this->assertArrayNotHasKey('comprobante_pdf_base64', $estado['resultado']);
        $this->assertNotEmpty($estado['resultado']['documento_id']);
        $this->assertFalse($estado['resultado']['constancia_existente']);

        $documento = model(Documento::class)->find($estado['resultado']['documento_id']);
        $tipo      = model(TipoDocumento::class)->where('nombre', 'Constancia Declaración RG 90')->first();
        $this->assertSame((string) $tipo['id'], (string) $documento['tipo_documento_id']);
        $this->assertSame('2026-11', $documento['periodo']);
        $this->assertStringContainsString('N° 24199999999', $documento['observacion']);
        $this->assertStringContainsString('11/2026', $documento['observacion']);
        $this->assertStringContainsString('10/12/2026', $documento['observacion']);

        $ruta = WRITEPATH . 'uploads/documentos/' . $empresa['contador_id'] . '/' . $documento['archivo'];
        $this->assertSame(self::PDF, file_get_contents($ruta));
        unlink($ruta);

        $consulta = model(MarangatuConsulta::class)->where('empresa_id', $empresa['id'])->first();
        $this->assertSame('presentar_talon', $consulta['tipo']);
        $this->assertStringNotContainsString('comprobante_pdf_base64', (string) $consulta['respuesta']);

        // El mismo job polleado otra vez no guarda otro documento.
        $repetido = $cliente->obtenerEstadoPresentacionTalon($empresa, 'job-talon-1', '2026-11');
        // ...pero informa el ya guardado (pudo guardarlo antes el seguimiento del servidor).
        $this->assertSame((int) $documento['id'], $repetido['resultado']['documento_id']);
        $this->assertSame(1, model(Documento::class)->where('empresa_id', $empresa['id'])->countAllResults());
        $this->assertSame(1, model(MarangatuConsulta::class)->where('empresa_id', $empresa['id'])->countAllResults());
    }

    public function testSiYaHayUnaConstanciaRg90EnElPeriodoNoGuardaOtra(): void
    {
        $empresa = $this->empresaDePrueba('talon-2@test.local');
        $tipo    = model(TipoDocumento::class)->where('nombre', 'Constancia Declaración RG 90')->first();
        model(Documento::class)->insert([
            'empresa_id'        => $empresa['id'],
            'tipo_documento_id' => $tipo['id'],
            'periodo'           => '2026-11',
            'archivo'           => 'subido-a-mano.pdf',
        ]);

        $estado = $this->clienteQueResponde($this->resultadoTalon(['ya_presentado' => true, 'mensaje' => null]))
            ->obtenerEstadoPresentacionTalon($empresa, 'job-talon-2', '2026-11');

        $this->assertTrue($estado['ok'], $estado['error'] ?? '');
        $this->assertNull($estado['resultado']['documento_id']);
        $this->assertTrue($estado['resultado']['constancia_existente']);
        $this->assertSame(1, model(Documento::class)->where('empresa_id', $empresa['id'])->countAllResults());
    }
}
