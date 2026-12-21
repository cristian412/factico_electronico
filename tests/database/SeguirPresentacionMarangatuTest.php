<?php

namespace Tests\Database;

use App\Commands\SeguirPresentacionMarangatu;
use App\Libraries\Integraciones\MarangatuClient;
use App\Libraries\TenantContext;
use App\Models\Contador;
use App\Models\Empresa;
use App\Models\Plan;
use CodeIgniter\CLI\CLI;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;

/** El servidor espera el resultado de una presentación aunque se cierre la ventana (pedido 2026-12-21). */
final class SeguirPresentacionMarangatuTest extends CIUnitTestCase
{
    use DatabaseTestTrait;

    protected $namespace = 'App';
    protected $refresh   = true;

    private int $consultas = 0;

    protected function tearDown(): void
    {
        $this->setPrivateProperty(CLI::class, 'options', []);
        TenantContext::clear();
        parent::tearDown();
    }

    /** @param list<array> $estados respuestas sucesivas; la última se repite */
    private function seguir(string $tipo, array $estados): int
    {
        $planId     = model(Plan::class)->insert(['slug' => 'test-seguir', 'nombre' => 'Test', 'limite_clientes' => 10], true);
        $contadorId = model(Contador::class)->insert(['razon_social' => 'Estudio', 'email_contacto' => 'seguir@test.local', 'plan_id' => $planId, 'estado' => 'activo'], true);
        TenantContext::set($contadorId);
        $empresaId = model(Empresa::class)->insert(['contador_id' => $contadorId, 'razon_social' => 'Empresa', 'ruc' => '1234567', 'marangatu_pass' => 'x'], true);
        TenantContext::clear();

        $cliente = $this->createStub(MarangatuClient::class);
        $cliente->method($tipo === 'talon' ? 'obtenerEstadoPresentacionTalon' : 'obtenerEstadoPresentacionDjIva')
            ->willReturnCallback(fn (): array => $estados[min($this->consultas++, count($estados) - 1)]);

        $comando = new class (service('logger'), service('commands'), $cliente) extends SeguirPresentacionMarangatu {
            protected int $pausaSegundos = 0;

            public function __construct($logger, $commands, private MarangatuClient $cliente)
            {
                parent::__construct($logger, $commands);
            }

            protected function crearCliente(?int $usuarioId): MarangatuClient
            {
                return $this->cliente;
            }

            // La base de los tests vive en memoria: cerrarla la borra.
            protected function soltarConexionDb(): void
            {
            }
        };

        $this->setPrivateProperty(CLI::class, 'options', ['tipo' => $tipo, 'empresa' => (string) $empresaId, 'periodo' => '2026-11', 'job' => 'job-1']);

        return $comando->run([]);
    }

    public function testEsperaHastaQueTerminaAunqueHayaUnCorteDeRed(): void
    {
        $salida = $this->seguir('dj_iva', [
            ['ok' => true, 'estado' => 'en_progreso'],
            ['ok' => false, 'error' => 'timeout'],
            ['ok' => true, 'estado' => 'completo', 'resultado' => ['documento_id' => 7]],
        ]);

        $this->assertSame(EXIT_SUCCESS, $salida);
        $this->assertSame(3, $this->consultas);
    }

    public function testSigueTambienElTalon(): void
    {
        $this->assertSame(EXIT_SUCCESS, $this->seguir('talon', [['ok' => true, 'estado' => 'completo', 'resultado' => []]]));
    }

    public function testDejaDeSeguirSiElTrabajoSePerdio(): void
    {
        $this->assertSame(EXIT_ERROR, $this->seguir('dj_iva', [['ok' => false, 'error' => 'job_id no encontrado']]));
        $this->assertSame(12, $this->consultas);
        $this->assertLogContains('error', 'job_id no encontrado');
    }
}
