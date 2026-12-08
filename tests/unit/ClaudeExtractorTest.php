<?php

namespace Tests\Unit;

use App\Libraries\Ocr\ClaudeExtractor;
use CodeIgniter\Test\CIUnitTestCase;

/**
 * Mismo criterio que OpenAiExtractorTest: solo las partes puras (armar
 * el prompt, parsear la respuesta) — la llamada real a Claude cuesta
 * dinero por imagen, no se invoca acá.
 */
final class ClaudeExtractorTest extends CIUnitTestCase
{
    public function testElPromptIncluyeLasEmpresasConocidasParaAyudarALaCorreccionDeRuc(): void
    {
        $extractor = new ClaudeExtractor(null, 'clave-de-prueba');

        $prompt = $extractor->armarPrompt([
            'empresas_conocidas' => [
                ['ruc' => '1591666-9', 'razon_social' => 'CRISTIAN RAMON AMARILLA CLOSS'],
            ],
        ]);

        $this->assertStringContainsString('1591666-9', $prompt);
        $this->assertStringContainsString('CRISTIAN RAMON AMARILLA CLOSS', $prompt);
    }

    public function testParseaLaRespuestaDeClaudeAUnArrayDeCampos(): void
    {
        $extractor = new ClaudeExtractor(null, 'clave-de-prueba');

        $respuestaClaude = json_encode([
            'content' => [
                ['type' => 'text', 'text' => json_encode([
                    'identificador'   => '80099999-1',
                    'razon_social'    => 'Ferretería Don Pepe SA',
                    'gravado_10'      => 100000,
                    'condicion_venta' => 'contado',
                ])],
            ],
        ]);

        $datos = $extractor->parsearRespuesta($respuestaClaude);

        $this->assertSame('80099999-1', $datos['identificador']);
        $this->assertSame(100000, $datos['gravado_10']);
    }

    public function testParseaLaRespuestaAunqueHayaUnBloqueDeThinkingAntesDelTexto(): void
    {
        // caso real de producción: con thinking:between_tools, Claude a
        // veces antepone un bloque "thinking" (sin la clave "text") antes
        // del bloque de texto real — asumir que el texto está en content[0]
        // tiraba "respuesta_claude_invalida" aunque el JSON sí estaba.
        $extractor = new ClaudeExtractor(null, 'clave-de-prueba');

        $respuestaClaude = json_encode([
            'content' => [
                ['type' => 'thinking', 'thinking' => '', 'signature' => 'abc123'],
                ['type' => 'text', 'text' => json_encode(['identificador' => '80099999-1'])],
            ],
        ]);

        $datos = $extractor->parsearRespuesta($respuestaClaude);

        $this->assertSame('80099999-1', $datos['identificador']);
    }

    public function testParseaLaRespuestaAunqueClaudeLaEnvuelvaEnUnBloqueDeCodigo(): void
    {
        // a diferencia de OpenAI, acá no hay un response_format que fuerce
        // JSON puro — Claude a veces lo envuelve en ```json ... ``` pese a
        // la instrucción del prompt.
        $extractor = new ClaudeExtractor(null, 'clave-de-prueba');

        $respuestaClaude = json_encode([
            'content' => [
                ['type' => 'text', 'text' => "```json\n" . json_encode(['identificador' => '80099999-1']) . "\n```"],
            ],
        ]);

        $datos = $extractor->parsearRespuesta($respuestaClaude);

        $this->assertSame('80099999-1', $datos['identificador']);
    }

    public function testParseaLaRespuestaAunqueClaudeAnteponeTexto(): void
    {
        // peor caso que el bloque de código: texto explicativo ANTES del
        // JSON, sin ninguna marca que lo delimite — es lo que realmente
        // pasó en producción (7 de 13 páginas fallaron con
        // "respuesta_claude_invalida" antes de este fix).
        $extractor = new ClaudeExtractor(null, 'clave-de-prueba');

        $respuestaClaude = json_encode([
            'content' => [
                ['type' => 'text', 'text' => 'Acá está el JSON extraído de la factura:' . "\n\n" . json_encode(['identificador' => '80099999-1'])],
            ],
        ]);

        $datos = $extractor->parsearRespuesta($respuestaClaude);

        $this->assertSame('80099999-1', $datos['identificador']);
    }

    public function testUnaRespuestaMalFormadaDaError(): void
    {
        $extractor = new ClaudeExtractor(null, 'clave-de-prueba');

        $datos = $extractor->parsearRespuesta('esto no es json');

        $this->assertArrayHasKey('error', $datos);
    }
}
