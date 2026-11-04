<?php

namespace App\Libraries\Comprobantes;

use App\Libraries\Set\ConsultaRuc;
use App\Models\Comprobante;
use App\Models\RucConocido;
use App\Models\RucPadron;

/**
 * Autocompletar razón social a partir del identificador (RUC/CI) que se
 * tipea en el formulario de carga — el reemplazo del viejo
 * `ruc/consultar_ruc` de CI3, que pegaba a un padrón que en la base real
 * nunca se terminó de cargar (ver memoria de proyecto). Cuatro fuentes,
 * en orden (Cristian pidió explícitamente probar primero con lo propio):
 *
 *  1. Los propios comprobantes ya cargados por este estudio (cualquier
 *     empresa del contador activo — Comprobante ya es TenantModel, así
 *     que esto nunca cruza a datos de otro estudio) — es gratis, no pega
 *     a nada externo, y es la razón social que el contador ya usó antes
 *     para ese mismo RUC.
 *  2. El caché propio (`ruc_conocidos`, global) — RUC que YA se
 *     confirmaron contra la SET antes (de cualquier estudio, es dato
 *     público objetivo) y quedaron guardados acá, sin pegarle de nuevo
 *     al servicio externo.
 *  3. El servicio real de la SET (consultaRuc, EsetApiWS/ApiWS — hermano
 *     de validezDocumentoTimbrado, misma apiKey) — en vivo. Si encuentra
 *     algo que no estaba en el caché, lo guarda ahí de una (pedido
 *     explícito: "que cargue a nuestra tabla de proveedores") para la
 *     próxima consulta de ese mismo RUC. Confirmado funcionando 2026-09-21.
 *  4. El padrón local (factico_legacy.ruc, `RucPadron`) como último
 *     respaldo si el servicio de la SET no responde.
 */
class ConsultaContraparte
{
    /**
     * @return array{razon_social: string, fuente: 'historial'|'local'|'set'|'padron'}|null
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

        $rucConocidoModel = model(RucConocido::class);
        $conocido         = $rucConocidoModel->buscarPorIdentificador($identificador);

        if ($conocido) {
            return ['razon_social' => $conocido['razon_social'], 'fuente' => 'local'];
        }

        $razonSocialSet = (new ConsultaRuc())->razonSocial($identificador);

        if ($razonSocialSet !== null) {
            $rucConocidoModel->guardar($identificador, $razonSocialSet);

            return ['razon_social' => $razonSocialSet, 'fuente' => 'set'];
        }

        // El padrón (factico_legacy.ruc) es opcional: en producción todavía
        // no se importó (dump de ~150MB, ver README) y la conexión
        // `database.legacy` ni siquiera está configurada ahí. Sin este
        // try/catch, cualquier búsqueda que no encontrara nada en el
        // historial propio tiraba abajo TODO el autocompletado con un
        // DatabaseException — hay que poder seguir usando "historial
        // propio" mientras tanto.
        try {
            $padron = model(RucPadron::class)->buscarPorRuc($identificador);
        } catch (\Throwable $e) {
            log_message('warning', 'ConsultaContraparte: padrón de RUC no disponible ({error}) — se sigue solo con historial propio.', ['error' => $e->getMessage()]);

            return null;
        }

        if ($padron) {
            return ['razon_social' => $padron['nombre'], 'fuente' => 'padron'];
        }

        return null;
    }
}
