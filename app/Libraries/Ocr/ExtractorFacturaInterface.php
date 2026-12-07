<?php

namespace App\Libraries\Ocr;

/**
 * Puerto de extracción de datos de una factura a partir de una foto.
 * Adaptadores: OpenAiExtractor (GPT-4o, el primario) y ClaudeExtractor
 * (fallback si el primario falla, ver ExtractorFacturaConFallback) —
 * el bot y el resto del sistema dependen de esta interfaz, no de un
 * proveedor puntual, así que el día que se sume el servicio propio de
 * OCR en el VPS de Cristian es un adaptador nuevo, no una reescritura.
 */
interface ExtractorFacturaInterface
{
    /**
     * @param string $rutaImagenLocal ruta a una imagen ya descargada en disco
     * @param array{empresas_conocidas?: list<array{ruc: string, razon_social: string}>} $contexto
     *
     * @return array{
     *   identificador?: ?string, razon_social?: ?string, fecha_emision?: ?string,
     *   periodo?: ?string, timbrado?: ?string, numero_comprobante?: ?string,
     *   cliente_ruc?: ?string, cliente_razon_social?: ?string,
     *   gravado_10?: ?int, gravado_5?: ?int, exento?: ?int, total?: ?int,
     *   condicion_venta?: ?string, medio_generacion?: ?string,
     *   calidad_lectura?: ?string, error?: string
     * } calidad_lectura es la auto-evaluación del modelo: "alta"|"media"|"baja"
     */
    public function extraer(string $rutaImagenLocal, array $contexto = []): array;
}
