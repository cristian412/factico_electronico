<?php

namespace App\Libraries\Ocr;

/**
 * Puerto de extracción de datos de una factura a partir de una foto.
 * Hoy hay un solo adaptador (OpenAiExtractor, GPT-4o), pero el bot
 * depende de esta interfaz, no de OpenAI directamente — el día que se
 * reemplace por el servicio propio de OCR en el VPS de Cristian, es un
 * adaptador nuevo, no una reescritura del bot.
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
