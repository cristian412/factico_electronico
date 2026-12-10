<?php

namespace App\Libraries\Integraciones;

use App\Models\DeclaracionJurada;
use App\Models\Documento;
use App\Models\Empresa;
use App\Models\MarangatuConsulta;
use App\Models\TipoDocumento;
use CodeIgniter\HTTP\CURLRequest;
use Config\Integraciones;
use Throwable;

/**
 * Cliente de la API propia de integración con Marangatú
 * (https://factico.com.py/marangatu/api/... — repo aparte "marangatu":
 * un microservicio Python/Selenium que hace login real con Chrome
 * headless más esta API PHP liviana que lo orquesta y expone por
 * HTTP). Cada llamada — exitosa o no — queda registrada en
 * `marangatu_consultas` (ver esa migración) para auditoría: qué se
 * consultó, cuándo, y la respuesta cruda tal cual la devolvió
 * Marangatú.
 *
 * Deliberadamente NO vuelca el resultado de comprobantes-registrados a
 * `Comprobante` — y esto NO es una limitación temporal por falta de
 * ejemplo: ya se confirmó con un caso real (RUC 1591666, agosto 2026,
 * 12 compras + 3 ventas) que esta API devuelve por fila solo
 * {comprobanteId, fechaEmision, formaPresentacion, identificacionInformado,
 * montoTotal, nombreRazonSocial(Infor), numeroComprobante, periodo, ruc,
 * timbrado, tipoComprobante, tipoRegistro} — le FALTAN columnas que sí
 * trae el .xlsx y que ImportadorMarangatu necesita: Monto Gravado 10%/5%,
 * Monto No Gravado/Exento, CDC (viene null en ventas), Condición de la
 * Operación (contado/crédito), Imputa IVA/IRE/IRP. Sin esos datos no se
 * puede armar un asiento contable correcto — por eso esta consulta sirve
 * solo como conteo/alerta ("hay 12 comprobantes nuevos"), nunca como
 * reemplazo de "Importar Marangatú". Si en algún momento Marangatú suma
 * esas columnas a este endpoint, recién ahí tendría sentido alimentar
 * ImportadorMarangatu desde acá en vez de solo loguear.
 */
class MarangatuClient
{
    private CURLRequest $http;
    private string $baseUrl;
    private string $internalKey;

    public function __construct(?CURLRequest $http = null)
    {
        $this->http = $http ?? service('curlrequest');

        $config            = config(Integraciones::class);
        $this->baseUrl     = rtrim($config->marangatuApiUrl, '/');
        $this->internalKey = $config->marangatuInternalKey;
    }

    /** @return array{ok: bool, resultado?: mixed, error?: string} */
    public function consultarCuentaCorriente(array $empresa): array
    {
        return $this->llamar($empresa, 'cuenta_corriente', '/cuenta-corriente.php', []);
    }

    /**
     * Timbrados ACTIVOS de la empresa, con 'dias_para_vencer' ya calculado
     * — el campo RUC de esa pantalla en Marangatú es readonly (solo el RUC
     * propio, no terceros), así que esto siempre trae los timbrados de
     * $empresa['ruc']. Ver ActualizarTimbradosMarangatu, que la llama por
     * cron y cachea el resultado en `timbrados_marangatu` para que el
     * dashboard no tenga que disparar un login real en cada carga.
     *
     * @return array{ok: bool, resultado?: array{timbrados: array, cantidad_total: int}, error?: string}
     */
    public function consultarTimbrados(array $empresa): array
    {
        return $this->llamar($empresa, 'timbrados', '/timbrados.php', []);
    }

    /**
     * @param string $tipoRegistro VENTAS|COMPRAS|INGRESOS|EGRESOS
     * @param string $fechaDesde   DD/MM/YYYY
     * @param string $fechaHasta   DD/MM/YYYY (maximo 1 mes de diferencia con fechaDesde — lo valida Marangatu)
     *
     * @return array{ok: bool, resultado?: mixed, error?: string}
     */
    public function consultarComprobantesRegistrados(
        array $empresa,
        string $tipoRegistro,
        string $fechaDesde,
        string $fechaHasta
    ): array {
        return $this->llamar($empresa, 'comprobantes_registrados', '/comprobantes-registrados.php', [
            'tipo_registro' => $tipoRegistro,
            'fecha_desde'   => $fechaDesde,
            'fecha_hasta'   => $fechaHasta,
        ]);
    }

    /**
     * "Consultas > Consultar Cuenta Corriente", variante legacy "Estado de
     * Cuenta": deuda desglosada (tributo/interes/mora/multa) y DDJJ sin
     * presentar — más rico que consultarCuentaCorriente() (esa sola da
     * totales de débito/crédito por impuesto).
     *
     * @return array{ok: bool, resultado?: array{secciones: array, link_imprimir_pdf: ?string}, error?: string}
     */
    public function consultarEstadoCuenta(array $empresa): array
    {
        return $this->llamar($empresa, 'estado_cuenta', '/estado-cuenta.php', []);
    }

    /**
     * Arranca la consulta integral ("CONSULTAR MARANGATU": datos básicos,
     * declaraciones, cuenta corriente, timbrados 5 años, certificado de
     * cumplimiento) en el microservicio y devuelve de inmediato un job_id
     * para hacer polling con obtenerEstadoConsultaTodo(). Una sola llamada
     * síncrona de +60s se corta en el proxy de Render, por eso el diseño es
     * arrancar + consultar estado por separado (igual que allá).
     *
     * @return array{ok: bool, job_id?: string, pasos_totales?: int, error?: string}
     */
    public function iniciarConsultaTodo(array $empresa): array
    {
        if (empty($empresa['marangatu_pass'])) {
            return ['ok' => false, 'error' => 'Esta empresa no tiene configurada la clave de Marangatú (Editar empresa → Portales fiscales).'];
        }

        try {
            $response = $this->http->request('POST', $this->baseUrl . '/consulta-completa.php', [
                'headers' => [
                    'Content-Type'   => 'application/json',
                    'X-Internal-Key' => $this->internalKey,
                ],
                'json'    => [
                    'usuario' => $empresa['ruc'],
                    'clave'   => $empresa['marangatu_pass'],
                ],
                'timeout' => 90,
            ]);

            $decodificado = json_decode((string) $response->getBody(), true);
            if (is_array($decodificado) && ! empty($decodificado['ok'])) {
                return ['ok' => true, 'job_id' => $decodificado['job_id'], 'pasos_totales' => $decodificado['pasos_totales']];
            }

            return ['ok' => false, 'error' => is_array($decodificado) ? ($decodificado['error'] ?? 'Respuesta inesperada de la API') : 'Respuesta no-JSON de la API'];
        } catch (Throwable $e) {
            log_message('error', 'MarangatuClient::iniciarConsultaTodo: ' . $e->getMessage());

            return ['ok' => false, 'error' => $e->getMessage()];
        }
    }

    /**
     * Progreso/resultado de un job iniciado con iniciarConsultaTodo(). La
     * primera vez que ve el job en estado 'completo' o 'error' lo deja
     * registrado en `marangatu_consultas` (histórico de peticiones) — las
     * llamadas de polling intermedias ('en_progreso') no generan fila, para
     * no llenar el histórico con decenas de filas por una sola consulta.
     *
     * @return array{ok: bool, estado?: string, paso_actual?: string, pasos_completados?: int, pasos_totales?: int, resultado?: array, error?: string}
     */
    public function obtenerEstadoConsultaTodo(array $empresa, string $jobId): array
    {
        try {
            $response = $this->http->request('POST', $this->baseUrl . '/consulta-completa-estado.php', [
                'headers' => [
                    'Content-Type'   => 'application/json',
                    'X-Internal-Key' => $this->internalKey,
                ],
                'json'    => [
                    'usuario' => $empresa['ruc'],
                    'clave'   => $empresa['marangatu_pass'],
                    'job_id'  => $jobId,
                ],
                'timeout' => 20,
            ]);

            $decodificado = json_decode((string) $response->getBody(), true);
            if (! is_array($decodificado) || empty($decodificado['ok'])) {
                return ['ok' => false, 'error' => is_array($decodificado) ? ($decodificado['error'] ?? 'Respuesta inesperada de la API') : 'Respuesta no-JSON de la API'];
            }

            if (in_array($decodificado['estado'] ?? null, ['completo', 'error'], true)) {
                $this->registrarConsultaTodoUnaVez($empresa, $jobId, $decodificado);
            }

            unset($decodificado['ok']);

            return ['ok' => true] + $decodificado;
        } catch (Throwable $e) {
            log_message('error', 'MarangatuClient::obtenerEstadoConsultaTodo: ' . $e->getMessage());

            return ['ok' => false, 'error' => $e->getMessage()];
        }
    }

    /**
     * Descarga el Excel real "Detalle de Comprobantes Registrados" (Gravado
     * 10%/5%, Exento, CDC, Condición, Imputa IVA/IRE/IRP incluidos — las
     * columnas que comprobantesRegistrados() NO trae, ver docblock de esta
     * clase) y lo guarda en writable/, listo para
     * ImportadorMarangatu::importar(). Usada por
     * ProcesarComprobantesVirtualesMarangatu en vez del flujo manual
     * "descargar de Marangatú → subir a Importar Marangatú".
     *
     * @return array{ok: bool, ruta?: string, error?: string}
     */
    public function descargarExcelComprobantesRegistrados(
        array $empresa,
        string $tipoRegistro,
        string $fechaDesde,
        string $fechaHasta
    ): array {
        if (empty($empresa['marangatu_pass'])) {
            return ['ok' => false, 'error' => 'Esta empresa no tiene configurada la clave de Marangatú (Editar empresa → Portales fiscales).'];
        }

        $inicio    = microtime(true);
        $exitoso   = false;
        $error     = null;
        $ruta      = null;

        try {
            $decodificado = $this->ejecutarTrabajoComprobantes($empresa, [
                'operacion'     => 'excel',
                'tipo_registro' => $tipoRegistro,
                'fecha_desde'   => $fechaDesde,
                'fecha_hasta'   => $fechaHasta,
            ], 300);

            if (! empty($decodificado['ok']) && ! empty($decodificado['sin_comprobantes'])) {
                // Período sin comprobantes en Marangatú: no hay Excel que bajar.
                $exitoso = true;
            } elseif (is_array($decodificado) && ! empty($decodificado['ok']) && ! empty($decodificado['contenido_base64'])) {
                $carpeta = WRITEPATH . 'uploads/marangatu_excel/' . $empresa['contador_id'];
                if (! is_dir($carpeta)) {
                    mkdir($carpeta, 0755, true);
                }

                $nombreOriginal = basename((string) ($decodificado['nombre_archivo'] ?? 'comprobantes.xlsx'));
                $ruta           = $carpeta . '/' . $empresa['id'] . '_' . $tipoRegistro . '_' . date('YmdHis') . '_' . $nombreOriginal;

                file_put_contents($ruta, base64_decode((string) $decodificado['contenido_base64']));
                $exitoso = true;
            } else {
                $error = $decodificado['error'] ?? 'Respuesta inesperada de la API';
            }
        } catch (Throwable $e) {
            $error = $e->getMessage();
            log_message('error', 'MarangatuClient::descargarExcelComprobantesRegistrados: ' . $e->getMessage());
        }

        $duracionMs = (int) round((microtime(true) - $inicio) * 1000);
        $this->asegurarConexionDb();

        model(MarangatuConsulta::class)->insert([
            'empresa_id'  => (int) $empresa['id'],
            'tipo'        => 'excel_comprobantes_registrados',
            'parametros'  => json_encode(['tipo_registro' => $tipoRegistro, 'fecha_desde' => $fechaDesde, 'fecha_hasta' => $fechaHasta], JSON_UNESCAPED_UNICODE),
            'exitoso'     => $exitoso ? 1 : 0,
            'respuesta'   => $exitoso ? ($ruta ?? 'sin comprobantes en el período') : $error,
            'duracion_ms' => $duracionMs,
        ]);

        return $exitoso ? ['ok' => true, 'ruta' => $ruta, 'sin_comprobantes' => $ruta === null] : ['ok' => false, 'error' => $error ?? 'Error desconocido'];
    }

    /**
     * Imputa (modo "Imputar todo") los comprobantes virtuales/electrónicos
     * de Compras o Ventas de un período hacia una o más obligaciones (IVA
     * GENERAL / IRP-RSP / IRE / No Imputar) — a diferencia del resto de
     * esta clase, ESCRIBE de verdad ante el SET (no es una consulta).
     * Validado en vivo de punta a punta contra tres cuentas reales
     * distintas, incluyendo un caso con dos obligaciones activas a la vez.
     *
     * $obligacion es OPCIONAL: si se omite (null), el microservicio detecta
     * solas TODAS las obligaciones activas leyendo "Mi Perfil > Obligaciones"
     * del propio RUC antes de imputar (IVA GENERAL/IRP-RSP/IRE son
     * checkboxes independientes en Marangatú, no una elección única — ver
     * _detectar_obligaciones_activas en el microservicio) — no hace falta
     * configurar a mano qué obligación corresponde a cada empresa. Pasarla
     * explícita sigue funcionando como override manual (fuerza una sola).
     *
     * @return array{ok: bool, sin_pendientes?: bool, sin_obligacion_detectada?: bool, obligaciones_usadas?: list<string>, cantidad_comprobantes?: int, monto_total?: int, mensaje?: string, error?: string}
     */
    public function imputarComprobantes(array $empresa, string $tipoRegistro, int $anio, int $mes, ?string $obligacion = null): array
    {
        if (empty($empresa['marangatu_pass'])) {
            return ['ok' => false, 'error' => 'Esta empresa no tiene configurada la clave de Marangatú (Editar empresa → Portales fiscales).'];
        }

        $inicio    = microtime(true);
        $exitoso   = false;
        $resultado = null;
        $error     = null;

        try {
            $decodificado = $this->ejecutarTrabajoComprobantes($empresa, [
                'operacion'     => 'imputar',
                'tipo_registro' => $tipoRegistro,
                'anio'          => $anio,
                'mes'           => $mes,
                'obligacion'    => $obligacion,
            ], 900);

            if (is_array($decodificado) && ! empty($decodificado['ok'])) {
                $exitoso   = true;
                $resultado = $decodificado;
            } else {
                $error = $decodificado['error'] ?? 'Respuesta inesperada de la API';
            }
        } catch (Throwable $e) {
            $error = $e->getMessage();
            log_message('error', 'MarangatuClient::imputarComprobantes: ' . $e->getMessage());
        }

        $duracionMs = (int) round((microtime(true) - $inicio) * 1000);
        $this->asegurarConexionDb();

        model(MarangatuConsulta::class)->insert([
            'empresa_id'  => (int) $empresa['id'],
            'tipo'        => 'imputacion_' . strtolower($tipoRegistro),
            'parametros'  => json_encode(['anio' => $anio, 'mes' => $mes, 'obligacion' => $obligacion], JSON_UNESCAPED_UNICODE),
            'exitoso'     => $exitoso ? 1 : 0,
            'respuesta'   => json_encode($exitoso ? $resultado : $error, JSON_UNESCAPED_UNICODE),
            'duracion_ms' => $duracionMs,
        ]);

        return $exitoso ? $resultado : ['ok' => false, 'error' => $error ?? 'Error desconocido'];
    }

    /**
     * Arranca "Presentar Declaración" (IVA General, formulario 120) en el
     * microservicio y devuelve de inmediato un job_id -- el frontend hace
     * polling con obtenerEstadoPresentacionDjIva() para ver el progreso
     * real (mismo diseño que iniciarConsultaTodo()).
     *
     * A DIFERENCIA de iniciarConsultaTodo() (una consulta), esto PRESENTA
     * una declaración real ante el SET -- ver el docblock de
     * presentar_declaracion_iva() en el microservicio: el paso final
     * (click en "Presentar Declaración" y su diálogo de confirmación) no
     * se probó de punta a punta todavía, para no presentar una DJ de
     * prueba real.
     *
     * $casillas: ['10' => 0, '151' => 0, '35' => 1914039, '32' => 22000, '46' => 18363, ...]
     *
     * @return array{ok: bool, job_id?: string, pasos_totales?: int, error?: string}
     */
    public function iniciarPresentacionDjIva(array $empresa, int $anio, int $mes, array $casillas): array
    {
        if (empty($empresa['marangatu_pass'])) {
            return ['ok' => false, 'error' => 'Esta empresa no tiene configurada la clave de Marangatú (Editar empresa → Portales fiscales).'];
        }

        try {
            $response = $this->http->request('POST', $this->baseUrl . '/presentar-dj-iva.php', [
                'headers' => [
                    'Content-Type'   => 'application/json',
                    'X-Internal-Key' => $this->internalKey,
                ],
                'json'    => [
                    'usuario'  => $empresa['ruc'],
                    'clave'    => $empresa['marangatu_pass'],
                    'anio'     => $anio,
                    'mes'      => $mes,
                    'casillas' => $casillas,
                ],
                'timeout' => 90,
            ]);

            $decodificado = json_decode((string) $response->getBody(), true);
            if (is_array($decodificado) && ! empty($decodificado['ok'])) {
                return ['ok' => true, 'job_id' => $decodificado['job_id'], 'pasos_totales' => $decodificado['pasos_totales']];
            }

            return ['ok' => false, 'error' => is_array($decodificado) ? ($decodificado['error'] ?? 'Respuesta inesperada de la API') : 'Respuesta no-JSON de la API'];
        } catch (Throwable $e) {
            log_message('error', 'MarangatuClient::iniciarPresentacionDjIva: ' . $e->getMessage());

            return ['ok' => false, 'error' => $e->getMessage()];
        }
    }

    /**
     * Progreso/resultado de un job iniciado con iniciarPresentacionDjIva().
     * La primera vez que ve el job en estado 'completo' (sin duplicada) lo
     * guarda en `declaraciones_juradas` vía guardarDeclaracionPresentada(),
     * y lo deja registrado en `marangatu_consultas` para auditoría (mismo
     * patrón que obtenerEstadoConsultaTodo()).
     *
     * @return array{ok: bool, estado?: string, paso_actual?: string, pasos_completados?: int, pasos_totales?: int, resultado?: array, error?: string}
     */
    public function obtenerEstadoPresentacionDjIva(array $empresa, string $jobId, string $periodo): array
    {
        try {
            $response = $this->http->request('POST', $this->baseUrl . '/presentar-dj-iva-estado.php', [
                'headers' => [
                    'Content-Type'   => 'application/json',
                    'X-Internal-Key' => $this->internalKey,
                ],
                'json'    => [
                    'usuario' => $empresa['ruc'],
                    'clave'   => $empresa['marangatu_pass'],
                    'job_id'  => $jobId,
                ],
                'timeout' => 20,
            ]);

            $decodificado = json_decode((string) $response->getBody(), true);
            if (! is_array($decodificado) || empty($decodificado['ok'])) {
                return ['ok' => false, 'error' => is_array($decodificado) ? ($decodificado['error'] ?? 'Respuesta inesperada de la API') : 'Respuesta no-JSON de la API'];
            }

            if (in_array($decodificado['estado'] ?? null, ['completo', 'error'], true)) {
                $documentoId = $this->registrarPresentacionDjUnaVez($empresa, $jobId, $periodo, $decodificado);
                if ($documentoId) {
                    $decodificado['resultado']['documento_id'] = $documentoId;
                }
            }

            // El PDF de la declaración normalizada (~1 MB en base64) no se
            // le manda al navegador: ya quedó guardado en Documentos.
            if (isset($decodificado['resultado']) && is_array($decodificado['resultado'])) {
                unset($decodificado['resultado']['declaracion_pdf_base64'], $decodificado['resultado']['respuesta_cruda']);
            }

            unset($decodificado['ok']);

            return ['ok' => true] + $decodificado;
        } catch (Throwable $e) {
            log_message('error', 'MarangatuClient::obtenerEstadoPresentacionDjIva: ' . $e->getMessage());

            return ['ok' => false, 'error' => $e->getMessage()];
        }
    }

    /** @return int|null id del Documento con la declaración normalizada, si se guardó uno */
    private function registrarPresentacionDjUnaVez(array $empresa, string $jobId, string $periodo, array $estado): ?int
    {
        $modelo = model(MarangatuConsulta::class);

        $yaRegistrado = $modelo
            ->where('empresa_id', (int) $empresa['id'])
            ->where('tipo', 'presentar_dj_iva')
            ->like('parametros', $jobId)
            ->first();

        if ($yaRegistrado) {
            return null;
        }

        $exitoso   = ($estado['estado'] ?? null) === 'completo';
        $resultado = $exitoso ? ($estado['resultado'] ?? null) : null;
        $pdfBase64 = is_array($resultado) ? ($resultado['declaracion_pdf_base64'] ?? null) : null;
        if (is_array($resultado)) {
            unset($resultado['declaracion_pdf_base64']);
        }
        $documentoId = null;

        if ($exitoso && $resultado && empty($resultado['duplicada'])) {
            $this->guardarDeclaracionPresentada([
                'ruc'                => $empresa['ruc'],
                'periodo'            => str_replace('-', '', $periodo),
                'impuesto'           => '211',
                'formulario'         => $resultado['formulario'] ?? '120',
                'numero_orden'       => $resultado['numero_orden'] ?? '',
                'control'            => $resultado['control'] ?? null,
                'fecha_presentacion' => $resultado['fecha_presentacion'] ?? date('Y-m-d H:i:s'),
                'presentado_por'     => $resultado['presentado_por'] ?? null,
                'casillas'           => $resultado['casillas'] ?? [],
            ]);

            if ($pdfBase64) {
                $documentoId = $this->guardarDeclaracionNormalizada($empresa, $periodo, $pdfBase64, $resultado['numero_orden'] ?? null);
            }
        }

        $modelo->insert([
            'empresa_id'  => (int) $empresa['id'],
            'tipo'        => 'presentar_dj_iva',
            'parametros'  => json_encode(['job_id' => $jobId, 'periodo' => $periodo], JSON_UNESCAPED_UNICODE),
            'exitoso'     => $exitoso ? 1 : 0,
            'respuesta'   => json_encode($exitoso ? $resultado : ($estado['error'] ?? null), JSON_UNESCAPED_UNICODE),
            'duracion_ms' => null,
        ]);

        return $documentoId;
    }

    /**
     * Guarda el PDF de la "Declaración Jurada Normalizada" (lo que muestra
     * "Ver documento" en Marangatú justo después de presentar) como un
     * Documento de tipo "Declaración Jurada" del período, igual que si se
     * hubiera subido a mano con "Subir documento".
     */
    private function guardarDeclaracionNormalizada(array $empresa, string $periodo, string $pdfBase64, $numeroOrden): ?int
    {
        return $this->guardarPdfComoDocumento(
            $empresa,
            $periodo,
            $pdfBase64,
            'Declaración Jurada',
            'Declaración normalizada descargada de Marangatú al presentar' . ($numeroOrden ? " (N° de orden {$numeroOrden})" : '') . '.',
        );
    }

    /**
     * Guarda un PDF bajado de Marangatú como Documento del período (mismo
     * resultado que "Subir documento"). Nunca lanza: devuelve null si algo
     * falla, porque lo presentado en Marangatú ya quedó presentado.
     */
    private function guardarPdfComoDocumento(array $empresa, string $periodo, string $pdfBase64, string $tipoNombre, string $observacion): ?int
    {
        try {
            $pdf = base64_decode($pdfBase64, true);
            if ($pdf === false || strncmp($pdf, '%PDF', 4) !== 0) {
                log_message('error', 'MarangatuClient::guardarPdfComoDocumento: el PDF recibido no es válido.');

                return null;
            }

            $tipo = model(TipoDocumento::class)->where('nombre', $tipoNombre)->first();
            if (! $tipo) {
                log_message('error', 'MarangatuClient::guardarPdfComoDocumento: no existe el tipo de documento "' . $tipoNombre . '".');

                return null;
            }

            $modelo = model(Documento::class);
            $id     = $modelo->insert([
                'empresa_id'        => (int) $empresa['id'],
                'tipo_documento_id' => (int) $tipo['id'],
                'periodo'           => $periodo,
                'observacion'       => $observacion,
                'usuario_id'        => session()->get('usuario_id'),
            ], true);
            if (! $id) {
                return null;
            }

            $contadorId = $empresa['contador_id'] ?? session()->get('contador_id');
            $carpeta    = WRITEPATH . 'uploads/documentos/' . $contadorId;
            if (! is_dir($carpeta)) {
                mkdir($carpeta, 0755, true);
            }
            file_put_contents($carpeta . '/' . $id . '.pdf', $pdf);
            $modelo->skipValidation(true)->update($id, ['archivo' => $id . '.pdf']);

            return (int) $id;
        } catch (Throwable $e) {
            log_message('error', 'MarangatuClient::guardarPdfComoDocumento: ' . $e->getMessage());

            return null;
        }
    }

    /**
     * Arranca el talón Form. 241 del registro mensual de comprobantes
     * (RG 90) en el microservicio. Si en Marangatú está pendiente, lo
     * PRESENTA de verdad; si ya estaba presentado, solo baja el comprobante.
     * El microservicio se niega a presentar un período que no terminó.
     *
     * @return array{ok: bool, job_id?: string, pasos_totales?: int, error?: string}
     */
    public function iniciarPresentacionTalon(array $empresa, int $anio, int $mes): array
    {
        if (empty($empresa['marangatu_pass'])) {
            return ['ok' => false, 'error' => 'Esta empresa no tiene configurada la clave de Marangatú (Editar empresa → Portales fiscales).'];
        }

        try {
            $response = $this->http->request('POST', $this->baseUrl . '/presentar-talon.php', [
                'headers' => [
                    'Content-Type'   => 'application/json',
                    'X-Internal-Key' => $this->internalKey,
                ],
                'json'    => [
                    'usuario' => $empresa['ruc'],
                    'clave'   => $empresa['marangatu_pass'],
                    'anio'    => $anio,
                    'mes'     => $mes,
                ],
                'timeout' => 90,
            ]);

            $decodificado = json_decode((string) $response->getBody(), true);
            if (is_array($decodificado) && ! empty($decodificado['ok'])) {
                return ['ok' => true, 'job_id' => $decodificado['job_id'], 'pasos_totales' => $decodificado['pasos_totales']];
            }

            return ['ok' => false, 'error' => is_array($decodificado) ? ($decodificado['error'] ?? 'Respuesta inesperada de la API') : 'Respuesta no-JSON de la API'];
        } catch (Throwable $e) {
            log_message('error', 'MarangatuClient::iniciarPresentacionTalon: ' . $e->getMessage());

            return ['ok' => false, 'error' => $e->getMessage()];
        }
    }

    /**
     * Progreso/resultado de un job iniciado con iniciarPresentacionTalon().
     * La primera vez que lo ve terminado guarda el comprobante FORM.241-1
     * como Documento "Constancia Declaración RG 90" del período (si todavía
     * no hay una constancia cargada para ese período) y lo deja registrado
     * en `marangatu_consultas`.
     *
     * @return array{ok: bool, estado?: string, paso_actual?: string, pasos_completados?: int, pasos_totales?: int, resultado?: array, error?: string}
     */
    public function obtenerEstadoPresentacionTalon(array $empresa, string $jobId, string $periodo): array
    {
        try {
            $response = $this->http->request('POST', $this->baseUrl . '/presentar-talon-estado.php', [
                'headers' => [
                    'Content-Type'   => 'application/json',
                    'X-Internal-Key' => $this->internalKey,
                ],
                'json'    => [
                    'usuario' => $empresa['ruc'],
                    'clave'   => $empresa['marangatu_pass'],
                    'job_id'  => $jobId,
                ],
                'timeout' => 20,
            ]);

            $decodificado = json_decode((string) $response->getBody(), true);
            if (! is_array($decodificado) || empty($decodificado['ok'])) {
                return ['ok' => false, 'error' => is_array($decodificado) ? ($decodificado['error'] ?? 'Respuesta inesperada de la API') : 'Respuesta no-JSON de la API'];
            }

            if (in_array($decodificado['estado'] ?? null, ['completo', 'error'], true)) {
                $guardado = $this->registrarPresentacionTalonUnaVez($empresa, $jobId, $periodo, $decodificado);
                if ($guardado !== null) {
                    $decodificado['resultado'] += $guardado;
                }
            }

            if (isset($decodificado['resultado']) && is_array($decodificado['resultado'])) {
                unset($decodificado['resultado']['comprobante_pdf_base64']);
            }

            unset($decodificado['ok']);

            return ['ok' => true] + $decodificado;
        } catch (Throwable $e) {
            log_message('error', 'MarangatuClient::obtenerEstadoPresentacionTalon: ' . $e->getMessage());

            return ['ok' => false, 'error' => $e->getMessage()];
        }
    }

    /**
     * @return array{documento_id: ?int, constancia_existente: bool}|null null si el job ya estaba registrado o no terminó bien
     */
    private function registrarPresentacionTalonUnaVez(array $empresa, string $jobId, string $periodo, array $estado): ?array
    {
        $modelo = model(MarangatuConsulta::class);

        $yaRegistrado = $modelo
            ->where('empresa_id', (int) $empresa['id'])
            ->where('tipo', 'presentar_talon')
            ->like('parametros', $jobId)
            ->first();

        if ($yaRegistrado) {
            return null;
        }

        $exitoso   = ($estado['estado'] ?? null) === 'completo';
        $resultado = $exitoso ? ($estado['resultado'] ?? null) : null;
        $pdfBase64 = is_array($resultado) ? ($resultado['comprobante_pdf_base64'] ?? null) : null;
        if (is_array($resultado)) {
            unset($resultado['comprobante_pdf_base64']);
        }

        $guardado = null;
        if ($exitoso && is_array($resultado)) {
            $guardado = ['documento_id' => null, 'constancia_existente' => false];

            $tipo        = model(TipoDocumento::class)->where('nombre', 'Constancia Declaración RG 90')->first();
            $existente   = $tipo ? model(Documento::class)
                ->where('empresa_id', (int) $empresa['id'])
                ->where('periodo', $periodo)
                ->where('tipo_documento_id', (int) $tipo['id'])
                ->first() : null;

            if ($existente) {
                $guardado['constancia_existente'] = true;
            } elseif ($pdfBase64) {
                $numero = $resultado['numero_declaracion'] ?? null;
                $fecha  = ! empty($resultado['fecha_presentacion']) ? date('d/m/Y', strtotime($resultado['fecha_presentacion'])) : null;
                [$anio, $mes] = explode('-', $periodo);

                $guardado['documento_id'] = $this->guardarPdfComoDocumento(
                    $empresa,
                    $periodo,
                    $pdfBase64,
                    'Constancia Declaración RG 90',
                    'Talón Form. 241' . ($numero ? " N° {$numero}" : '') . " del registro de comprobantes {$mes}/{$anio}"
                        . ($fecha ? ", presentado en Marangatú el {$fecha}" : '') . '.',
                );
            }
        }

        $modelo->insert([
            'empresa_id'  => (int) $empresa['id'],
            'tipo'        => 'presentar_talon',
            'parametros'  => json_encode(['job_id' => $jobId, 'periodo' => $periodo], JSON_UNESCAPED_UNICODE),
            'exitoso'     => $exitoso ? 1 : 0,
            'respuesta'   => json_encode($exitoso ? $resultado : ($estado['error'] ?? null), JSON_UNESCAPED_UNICODE),
            'duracion_ms' => null,
        ]);

        return $guardado;
    }

    /**
     * Guarda en `declaraciones_juradas` el resultado de una DJ ya
     * presentada ante Marangatú (a mano hoy; a futuro, desde el botón
     * automático). Busca la empresa dueña por RUC dentro del contador
     * (tenant) activo -- si no existe como empresa en FACTICO, no inserta
     * nada y lo informa, en vez de adivinar o crear una empresa nueva.
     *
     * $resumen: {ruc, periodo (AAAAMM), impuesto, formulario, numero_orden,
     * control, fecha_presentacion (Y-m-d H:i:s), presentado_por, casillas}
     *
     * @return array{ok: bool, id?: int, error?: string}
     */
    public function guardarDeclaracionPresentada(array $resumen): array
    {
        $empresa = model(Empresa::class)->where('ruc', $resumen['ruc'])->first();
        if (! $empresa) {
            return ['ok' => false, 'error' => "No existe una empresa con RUC {$resumen['ruc']} en FACTICO."];
        }

        $periodo = substr((string) $resumen['periodo'], 0, 4) . '-' . substr((string) $resumen['periodo'], 4, 2);

        $modelo    = model(DeclaracionJurada::class);
        $existente = $modelo
            ->where('empresa_id', $empresa['id'])
            ->where('periodo', $periodo)
            ->where('impuesto', $resumen['impuesto'])
            ->first();

        $datos = [
            'empresa_id'         => $empresa['id'],
            'periodo'            => $periodo,
            'impuesto'           => $resumen['impuesto'],
            'formulario'         => $resumen['formulario'],
            'numero_orden'       => $resumen['numero_orden'],
            'control'            => $resumen['control'] ?? null,
            'fecha_presentacion' => $resumen['fecha_presentacion'],
            'presentado_por'     => $resumen['presentado_por'] ?? null,
            'casillas'           => $resumen['casillas'] ?? [],
        ];

        if ($existente) {
            $modelo->update($existente['id'], $datos);

            return ['ok' => true, 'id' => $existente['id']];
        }

        $id = $modelo->insert($datos);

        return $id ? ['ok' => true, 'id' => $id] : ['ok' => false, 'error' => 'No se pudo guardar la declaración.'];
    }

    private function registrarConsultaTodoUnaVez(array $empresa, string $jobId, array $estado): void
    {
        $modelo = model(MarangatuConsulta::class);

        $yaRegistrado = $modelo
            ->where('empresa_id', (int) $empresa['id'])
            ->where('tipo', 'consulta_completa')
            ->like('parametros', $jobId)
            ->first();

        if ($yaRegistrado) {
            return;
        }

        $exitoso    = ($estado['estado'] ?? null) === 'completo';
        $duracionMs = isset($estado['creado_en'])
            ? (int) round((microtime(true) - (float) $estado['creado_en']) * 1000)
            : null;

        $modelo->insert([
            'empresa_id'  => (int) $empresa['id'],
            'tipo'        => 'consulta_completa',
            'parametros'  => json_encode(['job_id' => $jobId], JSON_UNESCAPED_UNICODE),
            'exitoso'     => $exitoso ? 1 : 0,
            'respuesta'   => json_encode($exitoso ? ($estado['resultado'] ?? null) : ($estado['error'] ?? null), JSON_UNESCAPED_UNICODE),
            'duracion_ms' => $duracionMs,
        ]);
    }

    private function llamar(array $empresa, string $tipo, string $endpoint, array $parametrosExtra): array
    {
        if (empty($empresa['marangatu_pass'])) {
            return ['ok' => false, 'error' => 'Esta empresa no tiene configurada la clave de Marangatú (Editar empresa → Portales fiscales).'];
        }

        $body = array_merge([
            'usuario' => $empresa['ruc'],
            'clave'   => $empresa['marangatu_pass'],
        ], $parametrosExtra);

        $inicio         = microtime(true);
        $exitoso        = false;
        $respuestaCruda = null;
        $resultado      = null;
        $error          = null;

        try {
            // Login real + navegación con Chrome headless del lado del
            // microservicio: puede tardar bastante, sobre todo si Render
            // (plan free) estaba "dormido".
            $response = $this->http->request('POST', $this->baseUrl . $endpoint, [
                'headers' => [
                    'Content-Type'   => 'application/json',
                    'X-Internal-Key' => $this->internalKey,
                ],
                'json'    => $body,
                'timeout' => 100,
            ]);

            $respuestaCruda = (string) $response->getBody();
            $decodificado   = json_decode($respuestaCruda, true);

            if (is_array($decodificado) && ! empty($decodificado['ok'])) {
                $exitoso   = true;
                $resultado = $decodificado['resultado'] ?? null;
            } else {
                $error = is_array($decodificado) ? ($decodificado['error'] ?? 'Respuesta inesperada de la API') : 'Respuesta no-JSON de la API';
            }
        } catch (Throwable $e) {
            $error = $e->getMessage();
            log_message('error', 'MarangatuClient::llamar(' . $tipo . '): ' . $e->getMessage());
        }

        $duracionMs = (int) round((microtime(true) - $inicio) * 1000);
        $this->asegurarConexionDb();

        model(MarangatuConsulta::class)->insert([
            'empresa_id'  => (int) $empresa['id'],
            'tipo'        => $tipo,
            'parametros'  => $parametrosExtra ? json_encode($parametrosExtra, JSON_UNESCAPED_UNICODE) : null,
            'exitoso'     => $exitoso ? 1 : 0,
            'respuesta'   => $respuestaCruda ?? $error,
            'duracion_ms' => $duracionMs,
        ]);

        return $exitoso
            ? ['ok' => true, 'resultado' => $resultado]
            : ['ok' => false, 'error' => $error ?? 'Error desconocido'];
    }

    /**
     * Excel e imputación del bot de comprobantes virtuales: tardan de uno a
     * varios minutos y el hosting corta las requests web al proxy a los
     * ~40 s (2026-12-10: Cloudflare devolvía 502), así que se arranca un
     * trabajo en el login-service y se consulta su estado cada 5 s.
     *
     * @return array el resultado del login-service (con 'ok'), o
     *               ['ok' => false, 'error' => ...]
     */
    private function ejecutarTrabajoComprobantes(array $empresa, array $parametros, int $limiteSegundos): array
    {
        $credenciales = ['usuario' => $empresa['ruc'], 'clave' => $empresa['marangatu_pass']];
        $inicio       = $this->postProxy('/comprobantes-virtuales-iniciar.php', $credenciales + $parametros);

        if (empty($inicio['ok']) || empty($inicio['job_id'])) {
            return ['ok' => false, 'error' => $inicio['error'] ?? 'No se pudo iniciar el trabajo en el microservicio'];
        }

        $limite         = time() + $limiteSegundos;
        $fallosSeguidos = 0;

        while (time() < $limite) {
            sleep(5);
            $estado = $this->postProxy('/comprobantes-virtuales-estado.php', $credenciales + ['job_id' => $inicio['job_id']]);

            if (empty($estado['ok'])) {
                // Un corte de red aislado no debe tirar todo el trabajo.
                if (++$fallosSeguidos >= 5) {
                    return ['ok' => false, 'error' => 'No se pudo consultar el estado del trabajo: ' . ($estado['error'] ?? 'error desconocido')];
                }

                continue;
            }
            $fallosSeguidos = 0;

            if (($estado['estado'] ?? '') === 'completo') {
                $resultado = $estado['resultado'] ?? null;

                return is_array($resultado) ? $resultado : ['ok' => false, 'error' => 'El microservicio terminó sin resultado'];
            }
            if (($estado['estado'] ?? '') === 'error') {
                return ['ok' => false, 'error' => $estado['error'] ?? 'El microservicio terminó con error'];
            }
        }

        return ['ok' => false, 'error' => "El trabajo no terminó en {$limiteSegundos} s"];
    }

    /** POST JSON al proxy; nunca tira excepción y siempre devuelve un array con 'ok'. */
    private function postProxy(string $ruta, array $body): array
    {
        try {
            $response = $this->http->request('POST', $this->baseUrl . $ruta, [
                'headers'     => [
                    'Content-Type'   => 'application/json',
                    'X-Internal-Key' => $this->internalKey,
                ],
                'json'        => $body,
                'timeout'     => 30,
                'http_errors' => false,
            ]);
        } catch (Throwable $e) {
            return ['ok' => false, 'error' => $e->getMessage()];
        }

        $datos = json_decode((string) $response->getBody(), true);

        return is_array($datos) ? $datos : ['ok' => false, 'error' => 'Respuesta no-JSON del proxy (HTTP ' . $response->getStatusCode() . ')'];
    }

    /**
     * Las llamadas a Marangatú tardan minutos y el MySQL de producción corta
     * las conexiones ociosas a los 60 s (wait_timeout): sin reconectar, el
     * insert de auditoría que sigue falla con "MySQL server has gone away"
     * (visto 2026-12-10).
     */
    private function asegurarConexionDb(): void
    {
        // close() + initialize() en vez de ping/reconnect(): esos ejecutan
        // una query sobre la conexión muerta y ensucian el log con
        // "MySQL server has gone away" aunque después reconecten bien.
        $db = \Config\Database::connect();
        $db->close();
        $db->initialize();
    }
}
