<?php

namespace Tests\Unit;

use App\Libraries\Ocr\ExtractorFacturaConFallback;
use App\Libraries\Ocr\ExtractorFacturaInterface;
use CodeIgniter\Test\CIUnitTestCase;

final class ExtractorFacturaConFallbackTest extends CIUnitTestCase
{
    public function testUsaElResultadoDelPrimarioSiNoHuboError(): void
    {
        $primario   = $this->extractorQueDevuelve(['identificador' => '80099999-1']);
        $secundario = $this->extractorQueNuncaDeberiaLlamarse();

        $datos = (new ExtractorFacturaConFallback($primario, $secundario))->extraer('foto.jpg');

        $this->assertSame('80099999-1', $datos['identificador']);
    }

    public function testReintentaConElSecundarioSiElPrimarioFalla(): void
    {
        $primario   = $this->extractorQueDevuelve(['error' => 'insufficient_quota']);
        $secundario = $this->extractorQueDevuelve(['identificador' => '80099999-1']);

        $datos = (new ExtractorFacturaConFallback($primario, $secundario))->extraer('foto.jpg');

        $this->assertSame('80099999-1', $datos['identificador']);
    }

    public function testDevuelveElErrorDelSecundarioSiAmbosFallan(): void
    {
        $primario   = $this->extractorQueDevuelve(['error' => 'insufficient_quota']);
        $secundario = $this->extractorQueDevuelve(['error' => 'openai_no_disponible']);

        $datos = (new ExtractorFacturaConFallback($primario, $secundario))->extraer('foto.jpg');

        $this->assertSame('openai_no_disponible', $datos['error']);
    }

    private function extractorQueDevuelve(array $resultado): ExtractorFacturaInterface
    {
        return new class ($resultado) implements ExtractorFacturaInterface {
            public function __construct(private array $resultado)
            {
            }

            public function extraer(string $rutaImagenLocal, array $contexto = []): array
            {
                return $this->resultado;
            }
        };
    }

    private function extractorQueNuncaDeberiaLlamarse(): ExtractorFacturaInterface
    {
        return new class implements ExtractorFacturaInterface {
            public function extraer(string $rutaImagenLocal, array $contexto = []): array
            {
                throw new \RuntimeException('No debería llamarse al secundario si el primario no falló.');
            }
        };
    }
}
