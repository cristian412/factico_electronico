<?php

namespace App\Libraries\Bot;

use App\Models\Empresa;

/**
 * Lo que el webhook (confirmar/editar en el mismo request) y el
 * worker de la cola (después de procesar una foto) necesitan armar
 * de forma idéntica: el mensaje-resumen, el teclado, y el mapeo al
 * código SET de medio_generacion. Puros helpers estáticos, sin red.
 */
class ResumenComprobante
{
    /** Campos del borrador editables por texto libre en el chat. */
    public const CAMPOS_EDITABLES = [
        'identificador', 'razon_social', 'fecha_emision', 'timbrado',
        'numero_comprobante', 'gravado_10', 'gravado_5', 'exento',
        'condicion_venta', 'medio_generacion',
    ];

    /** Código SET de medio_generacion (distinto del ENUM de nuestro Comprobante). */
    private const MEDIO_GENERACION_SET = [
        'autoimpresor' => 1,
        'preimpreso'   => 3,
        'virtual'      => 6,
        'electronico'  => 7,
    ];

    public static function paraSet(array $borrador): array
    {
        return $borrador + ['medio_generacion_codigo' => self::MEDIO_GENERACION_SET[$borrador['medio_generacion']] ?? ''];
    }

    public static function mensajeResultadoSet(array $resultado): string
    {
        $estado  = $resultado['estado'] ?? 'ERROR';
        $mensaje = $resultado['mensaje'] ?? 'Sin mensaje';
        $icono   = $estado === 'VALIDO' ? '🟢' : ($estado === 'INVALIDO' ? '🔴' : '🟡');

        return "{$icono} Resultado SET: {$estado} — {$mensaje}";
    }

    public static function mensajeResumen(array $borrador): string
    {
        $texto = "🧾 *Factura detectada*\n\n";

        foreach ($borrador as $campo => $valor) {
            if ($campo === 'empresa_id' || $campo === 'tipo_comprobante_id') {
                continue;
            }
            $texto .= "*{$campo}:* " . ($valor !== '' && $valor !== null ? $valor : 'null') . "\n";
        }

        return $texto;
    }

    public static function tecladoResumen(): array
    {
        return ['inline_keyboard' => [
            [['text' => '✏️ Editar', 'callback_data' => 'editar']],
            [['text' => '✅ Confirmar', 'callback_data' => 'confirmar'], ['text' => '❌ Cancelar', 'callback_data' => 'cancelar']],
        ]];
    }

    public static function plantillaEdicion(array $borrador): string
    {
        $plantilla = '';

        foreach (self::CAMPOS_EDITABLES as $campo) {
            $plantilla .= "{$campo}: " . ($borrador[$campo] ?? '') . "\n";
        }

        return trim($plantilla);
    }

    /**
     * dd/mm/yyyy (formato que pide el prompt de OpenAiExtractor) -> Y-m-d
     * (formato que espera Comprobante/el <input type=date> del form web).
     * Compartido entre el worker del bot (ProcesadorFoto) y el endpoint
     * de OCR de la pantalla web (CargaComprobantesController) para no
     * tener dos parsers de fecha que puedan divergir.
     */
    public static function aFechaMysql(string $ddmmyyyy): string
    {
        $partes = explode('/', $ddmmyyyy);

        if (count($partes) !== 3) {
            return date('Y-m-d');
        }

        return sprintf('%04d-%02d-%02d', (int) $partes[2], (int) $partes[1], (int) $partes[0]);
    }

    /**
     * Las empresas del contador activo, en el formato que espera el
     * `$contexto['empresas_conocidas']` de ExtractorFacturaInterface
     * (ayuda a la IA a corregir un RUC mal leído). Usado tanto por el
     * bot como por el botón "Aplicar OCR" de la pantalla web.
     *
     * @return list<array{ruc: string, razon_social: string}>
     */
    public static function empresasConocidas(): array
    {
        return array_map(
            static fn (array $c) => ['ruc' => $c['ruc'] . '-' . $c['dv'], 'razon_social' => $c['razon_social']],
            model(Empresa::class)->findAll()
        );
    }
}
