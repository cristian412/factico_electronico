<?php

namespace App\Libraries\Ocr;

/**
 * Prompt de extracción de datos de una factura paraguaya — qué campos
 * pedir y con qué reglas no depende del proveedor de IA, así que vive
 * acá en vez de duplicado en cada adaptador (OpenAiExtractor,
 * ClaudeExtractor como fallback — ver ExtractorFacturaConFallback).
 */
final class PromptFactura
{
    /**
     * @param array{empresas_conocidas?: list<array{ruc: string, razon_social: string}>} $contexto
     */
    public static function armar(array $contexto): string
    {
        $instruccionEmpresas = '';

        if (! empty($contexto['empresas_conocidas'])) {
            $lineas = [];
            foreach ($contexto['empresas_conocidas'] as $c) {
                $lineas[] = "- RUC {$c['ruc']} → {$c['razon_social']}";
            }
            $instruccionEmpresas = "\nREGLA ESPECIAL: estas son las empresas conocidas de este estudio. "
                . "Si el RUC/nombre detectado en la imagen se parece mucho a uno de estos, "
                . "corregilo al valor exacto de la lista. No inventes uno que no esté acá si no hay parecido real.\n"
                . implode("\n", $lineas) . "\n";
        }

        $anio = date('Y');

        return <<<PROMPT
            Extraé los siguientes campos de esta factura paraguaya.
            Devolvé SOLO un JSON válido. No expliques nada. Usá null si un dato no existe. No inventes datos.

            Reglas:
            - fecha_emision en formato dd/mm/yyyy (las facturas cargadas son del {$anio} salvo que la imagen diga otra cosa).
            - periodo: derivado de fecha_emision, formato YYYY-MM.
            - timbrado: 8 dígitos.
            - condicion_venta: "contado" o "credito".
            - numero_comprobante: formato completo, ej. 001-001-0001234.
            - medio_generacion: "autoimpresor" si la factura fue impresa digitalmente de punta a punta (tipografía
              uniforme, sin manuscrito); "preimpreso" si es un formulario preimpreso completado a mano o con otra
              impresión distinta (letra manuscrita, tinta o tipografía distinta en partes del documento).
            - identificador: RUC del proveedor CON dígito verificador, formato numero-dv.
            - montos (gravado_10, gravado_5, exento, total): enteros sin puntos ni comas.
            - calidad_lectura: tu propia evaluación de qué tan clara estaba la imagen y cuánto pudiste leer con
              certeza. "alta" si pudiste leer todos los campos con confianza, "media" si hay dudas en algún campo
              secundario, "baja" si la imagen está borrosa, cortada, o no pudiste leer campos clave (identificador,
              fecha_emision, montos) con confianza.
            {$instruccionEmpresas}
            Campos a extraer: identificador, razon_social, fecha_emision, periodo, timbrado, numero_comprobante,
            cliente_ruc, cliente_razon_social, gravado_10, gravado_5, exento, total, condicion_venta, medio_generacion,
            calidad_lectura.
            PROMPT;
    }
}
