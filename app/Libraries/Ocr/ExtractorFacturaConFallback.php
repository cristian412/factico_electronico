<?php

namespace App\Libraries\Ocr;

/**
 * Decorator: intenta leer la factura con el extractor primario y, si
 * falla (rate limit, sin crédito, caído, respuesta inválida — cualquier
 * cosa que vuelva con 'error'), reintenta una sola vez con el
 * secundario antes de rendirse. Pedido explícito de Cristian a raíz de
 * que OpenAI se quedó sin crédito y tiró abajo toda una carga de
 * comprobantes (ver conversación del 2026-12-07) — con esto, que un solo
 * proveedor de IA esté caído ya no bloquea la lectura.
 */
class ExtractorFacturaConFallback implements ExtractorFacturaInterface
{
    private ExtractorFacturaInterface $primario;
    private ExtractorFacturaInterface $secundario;

    public function __construct(ExtractorFacturaInterface $primario, ExtractorFacturaInterface $secundario)
    {
        $this->primario   = $primario;
        $this->secundario = $secundario;
    }

    public function extraer(string $rutaImagenLocal, array $contexto = []): array
    {
        $datos = $this->primario->extraer($rutaImagenLocal, $contexto);

        if (! isset($datos['error'])) {
            return $datos;
        }

        log_message(
            'warning',
            sprintf(
                'ExtractorFacturaConFallback: %s falló (%s), reintentando con %s',
                get_class($this->primario),
                $datos['error'],
                get_class($this->secundario)
            )
        );

        return $this->secundario->extraer($rutaImagenLocal, $contexto);
    }
}
