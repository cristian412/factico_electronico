<?php

namespace Tests\Database;

use App\Commands\ProcesarComprobantesVirtualesMarangatu;
use App\Libraries\Integraciones\MarangatuClient;
use App\Libraries\TenantContext;
use App\Models\Contador;
use App\Models\Empresa;
use App\Models\Plan;
use CodeIgniter\CLI\CLI;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;

/**
 * El bot de comprobantes virtuales no vuelve a ingresar a Marangatú después
 * de un login rechazado (2026-12-21: siguió con 4 ingresos con el captcha
 * activo). Nunca toca Marangatú: el cliente es simulado.
 */
final class ProcesarComprobantesVirtualesTest extends CIUnitTestCase
{
    use DatabaseTestTrait;

    private const LOGIN   = 'RuntimeError: No se pudo capturar el token t3 tras el login (sigue en la pantalla de ingreso: ¿clave incorrecta o bloqueada?)';
    private const CAPTCHA = self::LOGIN . ' -- Marangatu dice: Código de Seguridad no es correcto';

    protected $namespace = 'App';
    protected $refresh   = true;

    /** @var list<array> argumentos de cada sesión pedida */
    private array $sesiones = [];

    protected function tearDown(): void
    {
        $this->setPrivateProperty(CLI::class, 'options', []);
        TenantContext::clear();
        parent::tearDown();
    }

    private function dosEmpresas(): void
    {
        $planId     = model(Plan::class)->insert(['slug' => 'test-bot', 'nombre' => 'Test', 'limite_clientes' => 10], true);
        $contadorId = model(Contador::class)->insert([
            'razon_social'   => 'Estudio bot',
            'email_contacto' => 'bot@test.local',
            'plan_id'        => $planId,
            'estado'         => 'activo',
        ], true);
        TenantContext::set($contadorId);

        foreach (['1234567', '7654321'] as $ruc) {
            model(Empresa::class)->insert([
                'contador_id'                     => $contadorId,
                'razon_social'                    => 'Empresa ' . $ruc,
                'ruc'                             => $ruc,
                'marangatu_pass'                  => 'clave-de-prueba',
                'marangatu_imputacion_automatica' => 1,
            ]);
        }
        TenantContext::clear();
    }

    /** Corre el comando con un cliente simulado que siempre responde $respuesta. */
    private function correr(array $respuesta, int $salidaEsperada, int $sesionesEsperadas, array $opciones = []): array
    {
        $this->dosEmpresas();
        $this->sesiones = [];

        $cliente = $this->createStub(MarangatuClient::class);
        $cliente->method('procesarComprobantesVirtuales')->willReturnCallback(function (...$args) use ($respuesta): array {
            $this->sesiones[] = $args;

            return $respuesta;
        });

        $comando = new class (service('logger'), service('commands'), $cliente) extends ProcesarComprobantesVirtualesMarangatu {
            public function __construct($logger, $commands, private MarangatuClient $cliente)
            {
                parent::__construct($logger, $commands);
            }

            protected function crearCliente(): MarangatuClient
            {
                return $this->cliente;
            }
        };

        $this->setPrivateProperty(CLI::class, 'options', ['periodo' => '2026-11', 'sin-aviso' => null] + $opciones);
        $this->assertSame($salidaEsperada, $comando->run([]));
        $this->assertCount($sesionesEsperadas, $this->sesiones);

        return (new \ReflectionProperty(ProcesarComprobantesVirtualesMarangatu::class, 'fallos'))->getValue($comando);
    }

    public function testConCaptchaCortaTodaLaCorrida(): void
    {
        $fallos = $this->correr(['ok' => false, 'error' => self::CAPTCHA], EXIT_ERROR, 1);

        // La segunda empresa no se intenta, pero queda informada.
        $this->assertCount(2, $fallos);
        $this->assertStringContainsString('Código de Seguridad', $fallos[0]['detalle']);
        $this->assertStringContainsString('no se procesó', $fallos[1]['detalle']);
    }

    public function testConLoginRechazadoSigueConLaOtraEmpresaSinReintentar(): void
    {
        $this->assertCount(2, $this->correr(['ok' => false, 'error' => self::LOGIN], EXIT_ERROR, 2));
    }

    public function testUnaSolaSesionPorEmpresa(): void
    {
        $fallos = $this->correr(['ok' => true, 'pasos' => [
            ['operacion' => 'imputar', 'tipo_registro' => 'COMPRAS', 'ok' => true, 'sin_pendientes' => true],
            ['operacion' => 'excel', 'tipo_registro' => 'COMPRAS', 'ok' => true, 'sin_comprobantes' => true],
            ['operacion' => 'imputar', 'tipo_registro' => 'VENTAS', 'ok' => true, 'sin_obligacion_detectada' => true],
            ['operacion' => 'excel', 'tipo_registro' => 'VENTAS', 'ok' => true, 'sin_comprobantes' => true],
        ]], EXIT_SUCCESS, 2);

        $this->assertSame([], $fallos);
        $this->assertTrue($this->sesiones[0][5]);
    }

    public function testUnPasoFallidoNoTapaALosDemas(): void
    {
        $fallos = $this->correr(['ok' => true, 'pasos' => [
            ['operacion' => 'imputar', 'tipo_registro' => 'COMPRAS', 'ok' => false, 'error' => 'TimeoutException'],
            ['operacion' => 'excel', 'tipo_registro' => 'COMPRAS', 'ok' => true, 'sin_comprobantes' => true],
        ]], EXIT_ERROR, 2);

        $this->assertCount(2, $fallos);
        $this->assertSame('COMPRAS: no se pudo imputar — TimeoutException', $fallos[0]['detalle']);
    }

    public function testSinImputarNoPideImputacion(): void
    {
        $this->correr(['ok' => true, 'pasos' => []], EXIT_SUCCESS, 2, ['sin-imputar' => null]);

        $this->assertFalse($this->sesiones[0][5]);
    }

    public function testLasRetencionesSeCarganYUnaFilaIlegibleSeAvisa(): void
    {
        $libro = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $libro->getActiveSheet()->setTitle('Datos')->fromArray([
            ['Tipo', 'Estado', 'Fecha de Anulación', 'Comprobante', 'RUC Informante', 'Informante', 'RUC Informado', 'Fecha Emisión', 'Total Renta', 'Comprobante Venta', 'Timbrado', 'Retenido IVA'],
            ['RETENCION', 'Aceptado', null, '001-001-0000001', '80000001', 'AGENTE SA', '1234567', '13/11/2026', 0, '001-001-0000280', '111', 18059],
            ['RETENCION', 'Aceptado', null, '001-001-0000002', '80000001', 'AGENTE SA', '1234567', '13/11/2026', 0, '001-001-0000281', '111', 'ilegible'],
        ], null, 'A1', true);
        $ruta = tempnam(sys_get_temp_dir(), 'ret') . '.xlsx';
        (new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($libro))->save($ruta);

        // La segunda empresa recibe el mismo archivo, que no es de su RUC: no carga nada.
        $fallos = $this->correr(['ok' => true, 'pasos' => [
            ['operacion' => 'excel', 'tipo_registro' => 'RETENCIONES', 'ok' => true, 'ruta' => $ruta],
        ]], EXIT_ERROR, 2);
        unlink($ruta);

        $this->assertCount(2, $fallos);
        $this->assertStringContainsString('fila 3 sin importar', $fallos[0]['detalle']);
        $this->assertStringContainsString('No se importó nada', $fallos[1]['detalle']);
        $filas = $this->db->table('retenciones_recibidas')->get()->getResultArray();
        $this->assertSame([18059], array_map('intval', array_column($filas, 'iva')));
    }
}
