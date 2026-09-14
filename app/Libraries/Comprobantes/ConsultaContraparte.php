<?php

namespace App\Libraries\Comprobantes;

use App\Models\Comprobante;
use App\Models\RucPadron;

/**
 * Autocompletar razón social a partir del identificador (RUC/CI) que se
 * tipea en el formulario de carga — el reemplazo del viejo
 * `ruc/consultar_ruc` de CI3, que pegaba a un padrón que en la base real
 * nunca se terminó de cargar (ver memoria de proyecto). Dos fuentes, en
 * orden (Cristian pidió explícitamente probar primero con lo propio):
 *
 *  1. Los propios comprobantes ya cargados por este estudio (cualquier
 *     empresa del contador activo — Comprobante ya es TenantModel, así
 *     que esto nunca cruza a datos de otro estudio) — es gratis, no pega
 *     a nada externo, y es la razón social que el contador ya usó antes
 *     para ese mismo RUC.
 *  2. El padrón real de RUC (factico_legacy.ruc, `RucPadron`) si no hay
 *     coincidencia propia todavía.
 */
class ConsultaContraparte
{
    /**
     * @return array{razon_social: string, fuente: 'historial'|'padron'}|null
     */
    public function resolver(string $identificador): ?array
    {
        $identificador = trim($identificador);

        if ($identificador === '') {
            return null;
        }

        $propio = model(Comprobante::class)
            ->where('identificador', $identificador)
            ->orderBy('id', 'DESC')
            ->first();

        if ($propio && trim((string) $propio['razon_social']) !== '') {
            return ['razon_social' => $propio['razon_social'], 'fuente' => 'historial'];
        }

        $padron = model(RucPadron::class)->buscarPorRuc($identificador);

        if ($padron) {
            return ['razon_social' => $padron['nombre'], 'fuente' => 'padron'];
        }

        return null;
    }
}
