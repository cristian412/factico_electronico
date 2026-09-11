<?php

namespace Tests\Unit;

use App\Libraries\Ocr\OpenAiExtractor;
use CodeIgniter\Test\CIUnitTestCase;

/**
 * Solo las partes puras (armar el prompt, parsear la respuesta) —
 * la llamada real a OpenAI cuesta dinero por imagen, no se invoca acá.
 */
final class OpenAiExtractorTest extends CIUnitTestCase
{
    public function testElPromptIncluyeLosClientesConocidosParaAyudarALaCorreccionDeRuc(): void
    {
        $extractor = new OpenAiExtractor(null, 'clave-de-prueba');

        $prompt = $extractor->armarPrompt([
            'clientes_conocidos' => [
                ['ruc' => '1591666-9', 'razon_social' => 'CRISTIAN RAMON AMARILLA CLOSS'],
            ],
        ]);

        $this->assertStringContainsString('1591666-9', $prompt);
        $this->assertStringContainsString('CRISTIAN RAMON AMARILLA CLOSS', $prompt);
    }

    public function testElPromptSinClientesConocidosNoRompe(): void
    {
        $extractor = new OpenAiExtractor(null, 'clave-de-prueba');

        $prompt = $extractor->armarPrompt([]);

        $this->assertStringContainsString('Extraé los siguientes campos', $prompt);
    }

    public function testParseaLaRespuestaDeOpenaiAUnArrayDeCampos(): void
    {
        $extractor = new OpenAiExtractor(null, 'clave-de-prueba');

        $respuestaOpenAi = json_encode([
            'choices' => [
                ['message' => ['content' => json_encode([
                    'identificador'  => '80099999-1',
                    'razon_social'   => 'Ferretería Don Pepe SA',
                    'gravado_10'     => 100000,
                    'condicion_venta' => 'contado',
                ])]],
            ],
        ]);

        $datos = $extractor->parsearRespuesta($respuestaOpenAi);

        $this->assertSame('80099999-1', $datos['identificador']);
        $this->assertSame(100000, $datos['gravado_10']);
    }

    public function testUnaRespuestaMalFormadaDaError(): void
    {
        $extractor = new OpenAiExtractor(null, 'clave-de-prueba');

        $datos = $extractor->parsearRespuesta('esto no es json');

        $this->assertArrayHasKey('error', $datos);
    }
}
