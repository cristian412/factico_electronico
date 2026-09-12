<?php

namespace App\Libraries\Bot;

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
}
