<?php

namespace App\Controllers;

use App\Libraries\Comprobantes\ExportadorRegistroSet;
use App\Libraries\Comprobantes\ImportadorMarangatu;
use App\Libraries\Comprobantes\ImportadorRetenciones;
use App\Libraries\Comprobantes\LoteImportador;
use App\Models\Comprobante;
use App\Models\Documento;
use App\Models\Empresa;
use App\Models\MarangatuConsulta;
use App\Models\RetencionRecibida;
use App\Models\TipoComprobante;
use App\Models\TipoDocumento;
use App\Models\Usuario;
use CodeIgniter\Exceptions\PageNotFoundException;

/**
 * Hub "Empresa → Período Fiscal" (pedido de Cristian, 2026-09-16):
 * carga masiva de comprobantes por PDF, importación de Marangatú, las
 * 3 listas de verificación (pendientes/aprobados/rechazados) y los
 * resúmenes del período. El período fiscal en sí no es una entidad
 * nueva — es el mismo `comprobantes.periodo` (AAAA-MM) que ya existía,
 * acá solo se filtra por él.
 */
class PeriodoFiscalController extends BaseController
{
    private ?int $idNotaCredito = null;

    public function index($empresaId, $periodo)
    {
        $empresa = $this->empresaOFalla($empresaId);

        $comprobantes = model(Comprobante::class)
            ->where('empresa_id', $empresaId)
            ->where('periodo', $periodo)
            ->orderBy('id', 'DESC')
            ->findAll();

        // mismo mapeo que cargar.php (ahí tipo_registro queda fijo en la
        // cabecera del formulario) — acá hace falta como columna porque
        // esta lista mezcla los 4 libros de un mismo período en una sola
        // tabla (pedido explícito: "a qué libro se imputaron").
        $libroLabels = ['ventas' => 'Ventas', 'compras' => 'Compras', 'ingresos' => 'Ingresos', 'egresos' => 'Egresos'];

        $pendientes = $aprobados = $rechazados = [];
        foreach ($comprobantes as $fila) {
            $fila['total_fmt']      = number_format((float) $fila['total'], 0, ',', '.') . ' Gs.';
            $fila['gravado_10_fmt'] = number_format((float) $fila['gravado_10'], 0, ',', '.');
            $fila['gravado_5_fmt']  = number_format((float) $fila['gravado_5'], 0, ',', '.');
            $fila['libro']          = $libroLabels[$fila['tipo_registro']] ?? $fila['tipo_registro'];
            match ($fila['estado_verificacion']) {
                'pendiente' => $pendientes[] = $fila,
                'aprobado'  => $aprobados[]  = $fila,
                'rechazado' => $rechazados[] = $fila,
                default     => null,
            };
        }

        $documentosPeriodo = $this->documentosDelPeriodo((int) $empresaId, $periodo);
        $resumenIva        = $this->resumenIva($aprobados, (int) $empresaId, $periodo);

        return view('periodo_fiscal/index', [
            'titulo'        => 'Período fiscal ' . $periodo,
            'activeNav'     => 'periodo-fiscal',
            'empresaActiva' => $empresa,
            'periodo'       => $periodo,
            'pendientes'    => $pendientes,
            'aprobados'     => $aprobados,
            'rechazados'    => $rechazados,
            'resumen'       => $this->resumenGeneral($comprobantes, $pendientes, $aprobados, $rechazados),
            'resumenIva'    => $resumenIva,
            'casillasDj'    => $this->casillasDj($resumenIva),
            'verificado'    => (bool) $this->request->getGet('verificado'),
            'documentosPeriodo' => $documentosPeriodo,
            'tiposDocumento'    => model(TipoDocumento::class)->where('nombre !=', 'Sin definir')->orderBy('nombre')->findAll(),
            'textoWhatsapp'     => $this->textoWhatsapp($empresa, $periodo, $documentosPeriodo, $resumenIva),
            'consultasMarangatu' => model(MarangatuConsulta::class)
                ->where('empresa_id', $empresaId)
                ->orderBy('id', 'DESC')
                ->findAll(10),
            // el botón de descarga del Registro SET se habilita recién
            // cuando no queda nada pendiente de verificar en el período
            // (pedido explícito, 2026-09-18) — ExportadorRegistroSet
            // vuelve a chequear esto mismo del lado del servidor antes
            // de generar el archivo, esto acá es solo para mostrar/
            // deshabilitar el botón.
            'registroSetHabilitado' => empty($pendientes),
            'periodoTerminado'      => $this->periodoTerminado($periodo),
            'estadoImportacion'     => (new \App\Libraries\Integraciones\EstadoImportacionMarangatu())->delPeriodo((int) $empresaId, $periodo),
            'jobComprobantesEnCurso' => $this->jobComprobantesEnCurso((int) $empresaId),
        ]);
    }

    /**
     * AJAX: solo la parte rápida (guardar el PDF + partirlo en
     * imágenes con `pdftoppm`, sin llamadas a IA todavía) — devuelve
     * la lista de páginas para que el navegador las vaya procesando
     * una por una (ver procesarPagina() y el JS de periodo_fiscal/
     * index.php) y pueda mostrar una barra de progreso real en vez de
     * dejar al usuario esperando una sola request larga sin
     * información (pedido explícito de Cristian — un PDF de muchas
     * páginas son muchas llamadas reales a GPT-4o en serie).
     */
    public function subirPdf($empresaId, $periodo)
    {
        $empresa      = $this->empresaOFalla($empresaId);
        $archivo      = $this->request->getFile('pdf');
        $tipoRegistro = (string) $this->request->getPost('tipo_registro');

        if (! $archivo || ! $archivo->isValid() || $archivo->getClientExtension() !== 'pdf') {
            return $this->response->setStatusCode(422)->setJSON(['ok' => false, 'error' => 'Subí un archivo PDF válido.']);
        }

        if (! in_array($tipoRegistro, ['ventas', 'compras', 'ingresos', 'egresos'], true)) {
            return $this->response->setStatusCode(422)->setJSON(['ok' => false, 'error' => 'Elegí a qué libro corresponde el PDF.']);
        }

        try {
            $lote = (new LoteImportador())->crearLote($archivo, (int) $empresa['id'], $tipoRegistro, $periodo);
        } catch (\Throwable $e) {
            log_message('error', 'PeriodoFiscalController::subirPdf() ' . $e->getMessage());

            return $this->response->setStatusCode(500)->setJSON(['ok' => false, 'error' => 'No se pudo procesar el PDF: ' . $e->getMessage()]);
        }

        if ($lote['total_paginas'] === 0) {
            return $this->response->setStatusCode(422)->setJSON(['ok' => false, 'error' => 'El PDF no tiene páginas legibles.']);
        }

        // el filtro CSRF ya regeneró el token para esta request — el JS
        // necesita el nuevo valor para las siguientes llamadas a
        // procesarPagina(), si no la 2ª request del lote (o la primera,
        // si csrf_field() del form ya quedó desactualizado) revienta con
        // "The action you requested is not allowed".
        return $this->response->setJSON(['ok' => true, 'csrf_token' => csrf_hash()] + $lote);
    }

    /**
     * AJAX: procesa UNA página del lote (la parte lenta — una llamada
     * real a GPT-4o). El navegador llama esto una vez por página, en
     * orden, después de subirPdf() — ver el JS de periodo_fiscal/index.php.
     */
    public function procesarPagina($empresaId, $periodo, $loteId, $paginaId)
    {
        $this->empresaOFalla($empresaId);

        try {
            $resultado = (new LoteImportador())->procesarPagina((int) $loteId, (int) $paginaId);
        } catch (\Throwable $e) {
            log_message('error', 'PeriodoFiscalController::procesarPagina() ' . $e->getMessage());

            // Mismo motivo que en la respuesta OK: el token ya se
            // regeneró para esta request aunque haya fallado — sin esto,
            // la página que falla corta el token y TODAS las páginas
            // siguientes del lote revientan en cascada con "acción no
            // permitida", aunque cada una individualmente fuera válida.
            return $this->response->setStatusCode(500)->setJSON(['ok' => false, 'error' => $e->getMessage(), 'csrf_token' => csrf_hash()]);
        }

        // mismo motivo que en subirPdf(): el token se regeneró en esta
        // request, la SIGUIENTE página necesita el valor nuevo.
        return $this->response->setJSON(['ok' => true, 'csrf_token' => csrf_hash()] + $resultado);
    }

    /**
     * AJAX: igual que subirPdf() pero a partir de varias fotos sueltas en
     * vez de un PDF (pedido explícito de Cristian — subir varias imágenes
     * a la vez sin tener que convertirlas todas a un PDF a mano antes).
     * Mismo flujo de ahí en adelante: devuelve la lista de páginas y el
     * navegador las procesa una por una con procesarPagina(), igual que
     * con un lote armado desde PDF.
     */
    public function subirImagenes($empresaId, $periodo)
    {
        $empresa      = $this->empresaOFalla($empresaId);
        $archivos     = $this->request->getFileMultiple('imagenes') ?? [];
        $tipoRegistro = (string) $this->request->getPost('tipo_registro');

        $archivos = array_values(array_filter($archivos, static fn ($a) => $a && $a->isValid()));

        if (! $archivos) {
            return $this->response->setStatusCode(422)->setJSON(['ok' => false, 'error' => 'Subí al menos una imagen válida.']);
        }

        foreach ($archivos as $archivo) {
            if (! in_array(strtolower($archivo->getClientExtension()), ['jpg', 'jpeg', 'png', 'webp'], true)) {
                return $this->response->setStatusCode(422)->setJSON(['ok' => false, 'error' => 'Solo se aceptan imágenes JPG, PNG o WEBP (' . $archivo->getClientName() . ').']);
            }
        }

        if (! in_array($tipoRegistro, ['ventas', 'compras', 'ingresos', 'egresos'], true)) {
            return $this->response->setStatusCode(422)->setJSON(['ok' => false, 'error' => 'Elegí a qué libro corresponden las imágenes.']);
        }

        try {
            $lote = (new LoteImportador())->crearLoteDeImagenes($archivos, (int) $empresa['id'], $tipoRegistro, $periodo);
        } catch (\Throwable $e) {
            log_message('error', 'PeriodoFiscalController::subirImagenes() ' . $e->getMessage());

            return $this->response->setStatusCode(500)->setJSON(['ok' => false, 'error' => 'No se pudieron procesar las imágenes: ' . $e->getMessage()]);
        }

        // mismo motivo que en subirPdf(): el filtro CSRF ya regeneró el
        // token para esta request, el JS necesita el nuevo valor para las
        // siguientes llamadas a procesarPagina().
        return $this->response->setJSON(['ok' => true, 'csrf_token' => csrf_hash()] + $lote);
    }

    private function respuestaRetenciones(array $resumen, int $empresaId, string $periodo)
    {
        $mensaje = sprintf(
            '%d retención(es) nueva(s), %d ya estaban cargadas. IVA retenido en este archivo: Gs. %s.',
            $resumen['nuevas'],
            $resumen['ya_existian'],
            number_format($resumen['iva'], 0, ',', '.')
        );
        if ($resumen['anuladas']) {
            $mensaje .= " {$resumen['anuladas']} no aceptada(s) o anulada(s), no se cuentan.";
        }
        if ($resumen['con_error']) {
            $mensaje .= ' ' . count($resumen['con_error']) . ' fila(s) con error: '
                . implode(' — ', array_map(static fn ($e) => "fila {$e['fila']}: {$e['motivo']}", array_slice($resumen['con_error'], 0, 5)));
        }

        return redirect()->to(site_url("empresas/{$empresaId}/periodo/{$periodo}"))->with($resumen['con_error'] ? 'error' : 'success', $mensaje);
    }

    public function importarMarangatu($empresaId, $periodo)
    {
        $empresa = $this->empresaOFalla($empresaId);
        $archivo = $this->request->getFile('planilla');

        if (! $archivo || ! $archivo->isValid()) {
            return redirect()->back()->with('error', 'Subí la planilla de Marangatú (.xlsx).');
        }

        $carpetaTmp = WRITEPATH . 'uploads/marangatu/tmp';
        if (! is_dir($carpetaTmp)) {
            mkdir($carpetaTmp, 0755, true);
        }
        $nombreTmp = bin2hex(random_bytes(8)) . '.xlsx';
        $archivo->move($carpetaTmp, $nombreTmp);
        $rutaTmp = $carpetaTmp . '/' . $nombreTmp;

        // el mismo botón acepta el listado de retenciones recibidas: se
        // reconoce por sus columnas, no hay que elegir nada.
        try {
            if (ImportadorRetenciones::reconoce($rutaTmp)) {
                $retenciones = (new ImportadorRetenciones())->importar($rutaTmp, (int) $empresa['id'], $periodo);
                @unlink($rutaTmp);

                return $this->respuestaRetenciones($retenciones, (int) $empresa['id'], $periodo);
            }

            $resumen = (new ImportadorMarangatu())->importar($rutaTmp, (int) $empresa['id'], $periodo);
        } catch (\Throwable $e) {
            @unlink($rutaTmp);
            log_message('error', 'PeriodoFiscalController::importarMarangatu() ' . $e->getMessage());

            return redirect()->back()->with('error', 'No se pudo importar la planilla: ' . $e->getMessage());
        }

        @unlink($rutaTmp);

        $mensaje = sprintf(
            '%d factura(s) nueva(s) importada(s) de Marangatú, %d ya estaban cargadas.',
            $resumen['nuevos'],
            $resumen['ya_existian']
        );

        if ($resumen['con_error']) {
            $mensaje .= ' ' . count($resumen['con_error']) . ' fila(s) con error: '
                . implode(' — ', array_map(static fn ($e) => "fila {$e['fila']}: {$e['motivo']}", array_slice($resumen['con_error'], 0, 5)));
        }

        // las filas de Marangatú entran directo como "aprobado" (ver
        // docblock de ImportadorMarangatu), no pasan por "pendientes" —
        // sin este ancla, el usuario se queda mirando el cartel de éxito
        // y la sección de arriba (Pendientes) y nunca ve dónde cayeron
        // las facturas que acaba de importar.
        $ancla = $resumen['nuevos'] > 0 ? '#tabla-aprobados' : '';

        return redirect()->to(site_url('empresas/' . $empresaId . '/periodo/' . $periodo) . $ancla)->with('success', $mensaje);
    }

    /**
     * Sube un PDF al listado de Documentos de este período — no lo genera
     * el sistema, es prueba de lo que el contribuyente efectivamente
     * presentó/recibió (declaración jurada, rectificativa, CCT,
     * constancias, recibos de pago, etc. — ver tipos_documento). Se
     * guarda como un Documento más, reusando el mismo almacenamiento que
     * DocumentosController — así el período fiscal es un atajo para
     * cargarlo sin salir del hub, pero sigue apareciendo en el listado
     * general de Documentos. A diferencia de la versión anterior (un
     * solo "slot" para la DDJJ que se sobreescribía al "Reemplazar"),
     * cada subida crea un registro nuevo: puede haber varios documentos
     * del mismo tipo en un período (p. ej. una declaración jurada y, más
     * tarde, su rectificativa).
     */
    public function subirDocumento($empresaId, $periodo)
    {
        $this->empresaOFalla($empresaId);
        $archivo = $this->request->getFile('documento');
        $tipoId  = (int) $this->request->getPost('tipo_documento_id');

        if (! $archivo || ! $archivo->isValid() || $archivo->getClientExtension() !== 'pdf') {
            return redirect()->to(site_url('empresas/' . $empresaId . '/periodo/' . $periodo))
                ->with('error', 'Subí el documento en PDF.');
        }

        if (! $tipoId || ! model(TipoDocumento::class)->find($tipoId)) {
            return redirect()->to(site_url('empresas/' . $empresaId . '/periodo/' . $periodo))
                ->with('error', 'Elegí el tipo de documento.');
        }

        $modelo = model(Documento::class);
        $id     = $modelo->insert([
            'empresa_id'        => (int) $empresaId,
            'tipo_documento_id' => $tipoId,
            'periodo'           => $periodo,
            'observacion'       => $this->request->getPost('observacion') ?: null,
            'usuario_id'        => session()->get('usuario_id'),
        ], true);

        $contadorId = session()->get('contador_id');
        $carpeta    = WRITEPATH . 'uploads/documentos/' . $contadorId;
        if (! is_dir($carpeta)) {
            mkdir($carpeta, 0755, true);
        }
        $archivo->move($carpeta, $id . '.pdf', true);
        $modelo->skipValidation(true)->update($id, ['archivo' => $id . '.pdf']);

        return redirect()->to(site_url('empresas/' . $empresaId . '/periodo/' . $periodo))
            ->with('success', 'Documento guardado.');
    }

    /** Todos los Documentos de esta empresa+período, de cualquier tipo, más recientes primero. */
    private function documentosDelPeriodo(int $empresaId, string $periodo): array
    {
        $tipos    = model(TipoDocumento::class)->paraSelect();
        $usuarios = array_column(model(Usuario::class)->findAll(), 'nombre', 'id');

        $documentos = model(Documento::class)
            ->where('empresa_id', $empresaId)
            ->where('periodo', $periodo)
            ->orderBy('created_at', 'DESC')
            ->findAll();

        foreach ($documentos as &$doc) {
            $doc['tipo']    = $tipos[$doc['tipo_documento_id']] ?? '?';
            $doc['usuario'] = $usuarios[$doc['usuario_id']] ?? null;
        }

        return $documentos;
    }

    /**
     * El texto que arma el botón "Copiar todo para WhatsApp" (pedido de
     * Cristian) — detalle del período presentado (totales de Ventas y
     * Compras, a quién le queda a favor el IVA) + el link público
     * (compartido/{hash}, sin login) de cada documento cargado, para
     * mandarle todo junto al contribuyente en un solo mensaje. Los
     * emojis son un pedido explícito ("íconos unicode divertidos").
     */
    private function textoWhatsapp(array $empresa, string $periodo, array $documentos, array $resumenIva): string
    {
        $ruc = $empresa['ruc'] ? $empresa['ruc'] . ($empresa['dv'] ? '-' . $empresa['dv'] : '') : null;

        $totalVentas  = $resumenIva['ventas']['gravado_10'] + $resumenIva['ventas']['gravado_5'] + $resumenIva['ventas']['exento'];
        $totalCompras = $resumenIva['compras']['gravado_10'] + $resumenIva['compras']['gravado_5'] + $resumenIva['compras']['exento'];
        $netoIva      = (int) $resumenIva['neto_iva'];

        $lineas = [
            '🏢 *' . $empresa['razon_social'] . '*' . ($ruc ? ' - RUC ' . $ruc : ''),
            '🗓️ Período: ' . periodo_legible($periodo),
            '',
            '💰 Total Ventas: Gs. ' . number_format($totalVentas, 0, ',', '.'),
            '🛒 Total Compras: Gs. ' . number_format($totalCompras, 0, ',', '.'),
        ];

        if ($netoIva > 0) {
            $lineas[] = '🏛️ IVA a favor del Fisco: Gs. ' . number_format($netoIva, 0, ',', '.');
        } elseif ($netoIva < 0) {
            $lineas[] = '🎉 IVA a favor del Contribuyente: Gs. ' . number_format(abs($netoIva), 0, ',', '.');
        } else {
            $lineas[] = '⚖️ IVA del período: Gs. 0';
        }

        if ($documentos) {
            $lineas[] = '';
            $lineas[] = '📎 Documentos presentados:';
            foreach ($documentos as $doc) {
                $lineas[] = '📄 ' . $doc['tipo'] . ': ' . site_url('documentos/compartido/' . $doc['hash']);
            }
        }

        $lineas[] = '';
        $lineas[] = 'FACTICO CONTABLE';
        $lineas[] = 'ALIAS CI 1591666';
        $lineas[] = 'Cristian Amarilla';

        return implode("\n", $lineas);
    }

    /** Período "AAAA-MM" -> [primer día, último día] en formato DD/MM/YYYY (lo que pide Marangatú, máx. 1 mes de rango). */
    private function rangoDelPeriodo(string $periodo): array
    {
        $primerDia = \DateTimeImmutable::createFromFormat('Y-m-d', $periodo . '-01') ?: new \DateTimeImmutable('first day of this month');
        $ultimoDia = $primerDia->modify('last day of this month');

        return [$primerDia->format('d/m/Y'), $ultimoDia->format('d/m/Y')];
    }

    /**
     * Descarga el .zip del Registro SET (ver docblock de
     * ExportadorRegistroSet). El botón ya viene deshabilitado en la
     * vista mientras haya pendientes, pero el chequeo se repite acá
     * server-side — la URL es de acceso directo por GET, no hay forma
     * de confiar en que el HTML disabled la frenó.
     */
    public function descargarRegistroSet($empresaId, $periodo)
    {
        $this->empresaOFalla($empresaId);

        $exportador = new ExportadorRegistroSet();

        if (! $exportador->listoParaDescargar((int) $empresaId, $periodo)) {
            return redirect()->to(site_url('empresas/' . $empresaId . '/periodo/' . $periodo))
                ->with('error', 'Todavía hay comprobantes pendientes de verificación en este período — no se puede descargar el Registro SET.');
        }

        try {
            $rutaZip = $exportador->generarZip((int) $empresaId, $periodo);
        } catch (\Throwable $e) {
            log_message('error', 'PeriodoFiscalController::descargarRegistroSet() ' . $e->getMessage());

            return redirect()->back()->with('error', 'No se pudo generar el Registro SET: ' . $e->getMessage());
        }

        $empresa       = model(Empresa::class)->find($empresaId);
        $nombreArchivo = $exportador->nombreArchivo($empresa, $periodo);

        // DownloadResponse no tiene un ->deleteAfterSend() propio (CI4) —
        // el shutdown function corre después de que el body ya se mandó.
        register_shutdown_function(static fn () => @unlink($rutaZip));

        return $this->response->download($rutaZip, null)->setFileName($nombreArchivo);
    }

    /**
     * Arranca "Presentar DJ IVA" (formulario 120) en el microservicio de
     * Marangatú con las mismas casillas que muestra la tabla "Casillas de
     * la Declaración Jurada" del período -- ver resumenIva(). El frontend
     * hace polling con presentarDjIvaEstado() para el progreso real.
     */
    public function presentarDjIvaIniciar($empresaId, $periodo)
    {
        $empresa = $this->empresaOFalla($empresaId);

        $aprobados = model(Comprobante::class)
            ->where('empresa_id', $empresaId)
            ->where('periodo', $periodo)
            ->where('estado_verificacion', 'aprobado')
            ->findAll();

        $resumenIva = $this->resumenIva($aprobados, (int) $empresaId, $periodo);

        [$anio, $mes] = array_map('intval', explode('-', $periodo));

        // Las básicas van siempre; el resto solo si hay algo que cargar: con
        // 0 no se toca lo que Marangatú pudiera traer ya completo.
        $casillas = [];
        foreach ($this->casillasDj($resumenIva) as $numero => $casilla) {
            if ($casilla['monto'] > 0 || in_array($numero, [10, 151, 35, 32, 46], true)) {
                $casillas[(string) $numero] = $casilla['monto'];
            }
        }

        $resultado = (new \App\Libraries\Integraciones\MarangatuClient())->iniciarPresentacionDjIva($empresa, $anio, $mes, $casillas);
        $this->seguirPresentacion('dj_iva', $empresa, $periodo, $resultado);

        return $this->response->setJSON($resultado + ['csrf_token' => csrf_hash()]);
    }

    /** Progreso/resultado de un job iniciado con presentarDjIvaIniciar(). */
    public function presentarDjIvaEstado($empresaId, $periodo, $jobId)
    {
        $empresa = $this->empresaOFalla($empresaId);

        $resultado = (new \App\Libraries\Integraciones\MarangatuClient())->obtenerEstadoPresentacionDjIva($empresa, $jobId, $periodo);

        return $this->response->setJSON($resultado);
    }

    /**
     * Arranca el talón Form. 241 del registro mensual de comprobantes
     * (RG 90) del período. No deja presentar un mes que todavía no terminó
     * (Marangatú ya lo ofrece como "pendiente" durante el mes en curso).
     */
    public function presentarTalonIniciar($empresaId, $periodo)
    {
        $empresa = $this->empresaOFalla($empresaId);

        if (! $this->periodoTerminado($periodo)) {
            return $this->response->setJSON([
                'ok'         => false,
                'error'      => "El período {$periodo} todavía no terminó: el talón se presenta recién cuando cierra el mes.",
                'csrf_token' => csrf_hash(),
            ]);
        }

        [$anio, $mes] = array_map('intval', explode('-', $periodo));

        $resultado = (new \App\Libraries\Integraciones\MarangatuClient())->iniciarPresentacionTalon($empresa, $anio, $mes);
        $this->seguirPresentacion('talon', $empresa, $periodo, $resultado);

        return $this->response->setJSON($resultado + ['csrf_token' => csrf_hash()]);
    }

    /** Progreso/resultado de un job iniciado con presentarTalonIniciar(). */
    public function presentarTalonEstado($empresaId, $periodo, $jobId)
    {
        $empresa = $this->empresaOFalla($empresaId);

        $resultado = (new \App\Libraries\Integraciones\MarangatuClient())->obtenerEstadoPresentacionTalon($empresa, $jobId, $periodo);

        return $this->response->setJSON($resultado);
    }

    /**
     * Deja un proceso en el servidor esperando el resultado de la
     * presentación recién iniciada, para que se guarde aunque se cierre la
     * ventana o el navegador (ver SeguirPresentacionMarangatu).
     */
    private function seguirPresentacion(string $tipo, array $empresa, string $periodo, array $inicio): void
    {
        if (empty($inicio['ok']) || empty($inicio['job_id'])) {
            return;
        }

        exec('nohup ' . escapeshellarg($this->phpCli()) . ' ' . escapeshellarg(ROOTPATH . 'spark')
            . ' marangatu:seguir-presentacion'
            . ' --tipo ' . escapeshellarg($tipo)
            . ' --empresa ' . (int) $empresa['id']
            . ' --periodo ' . escapeshellarg($periodo)
            . ' --job ' . escapeshellarg((string) $inicio['job_id'])
            . ' --usuario ' . (int) session()->get('usuario_id')
            . ' >> ' . escapeshellarg(WRITEPATH . 'logs/seguir-presentaciones.log') . ' 2>&1 < /dev/null &');
    }

    /**
     * Botón "Procesar comprobantes virtuales": corre en segundo plano el
     * mismo comando del cron mensual (marangatu:procesar-comprobantes-virtuales)
     * solo para esta empresa y este período, y deja su salida en un log
     * propio que la vista va leyendo (procesarComprobantesEstado).
     * Tarda varios minutos (login + descarga + imputación por Compras y
     * Ventas), por eso no corre dentro del request.
     */
    public function procesarComprobantesIniciar($empresaId, $periodo)
    {
        $empresa = $this->empresaOFalla($empresaId);

        if (! $this->periodoTerminado($periodo)) {
            return $this->response->setJSON([
                'ok'         => false,
                'error'      => "El período {$periodo} todavía no terminó.",
                'csrf_token' => csrf_hash(),
            ]);
        }

        $datos   = $this->request->getJSON(true) ?? [];
        $imputar = ! empty($datos['imputar']);
        $carpeta = $this->carpetaJobsComprobantes();

        // Un solo proceso a la vez por empresa: dos sesiones de Marangatú
        // con el mismo RUC se pisan.
        if ($this->jobComprobantesEnCurso((int) $empresa['id']) !== null) {
            return $this->response->setJSON([
                'ok'         => false,
                'error'      => 'Ya hay una importación corriendo para esta empresa. Esperá a que termine.',
                'csrf_token' => csrf_hash(),
            ]);
        }

        $jobId = bin2hex(random_bytes(8));
        $log   = $carpeta . '/' . (int) $empresa['id'] . '_' . $jobId . '.log';

        $comando = escapeshellarg($this->phpCli()) . ' ' . escapeshellarg(ROOTPATH . 'spark')
            . ' marangatu:procesar-comprobantes-virtuales'
            . ' --empresa ' . (int) $empresa['id']
            . ' --periodo ' . escapeshellarg($periodo)
            . ($imputar ? '' : ' --sin-imputar')
            . ' --sin-aviso';

        file_put_contents($log, '');
        exec('nohup sh -c ' . escapeshellarg($comando . ' >> ' . escapeshellarg($log) . ' 2>&1; echo "__EXIT__:$?" >> ' . escapeshellarg($log)) . ' > /dev/null 2>&1 &');

        return $this->response->setJSON(['ok' => true, 'job_id' => $jobId, 'csrf_token' => csrf_hash()]);
    }

    /** Salida (hasta ahora) de un job iniciado con procesarComprobantesIniciar(). */
    public function procesarComprobantesEstado($empresaId, $periodo, $jobId)
    {
        $empresa = $this->empresaOFalla($empresaId);

        if (! preg_match('/^[a-f0-9]{16}$/', (string) $jobId)) {
            return $this->response->setJSON(['ok' => false, 'error' => 'Job inválido.']);
        }

        $log = $this->carpetaJobsComprobantes() . '/' . (int) $empresa['id'] . '_' . $jobId . '.log';
        if (! is_file($log)) {
            return $this->response->setJSON(['ok' => false, 'error' => 'No se encontró el proceso.']);
        }

        $texto = preg_replace('/\e\[[0-9;]*m/', '', (string) file_get_contents($log));
        $salida = null;
        if (preg_match('/__EXIT__:(\d+)\s*$/', $texto, $m)) {
            $salida = (int) $m[1];
            $texto  = (string) preg_replace('/__EXIT__:\d+\s*$/', '', $texto);
        }

        return $this->response->setJSON([
            'ok'         => true,
            'terminado'  => $salida !== null,
            'exit_code'  => $salida,
            'log'        => trim($texto),
        ]);
    }

    /** job_id de una importación lanzada con el botón que sigue corriendo para la empresa, o null. */
    private function jobComprobantesEnCurso(int $empresaId): ?string
    {
        foreach (glob($this->carpetaJobsComprobantes() . '/' . $empresaId . '_*.log') ?: [] as $log) {
            // 20 min sin escribir en el log = proceso muerto (cada paso
            // escribe una línea y ninguno tarda tanto).
            if (filemtime($log) > time() - 1200 && ! str_contains((string) file_get_contents($log), '__EXIT__:')
                && preg_match('/_([a-f0-9]{16})\.log$/', $log, $m)) {
                return $m[1];
            }
        }

        return null;
    }

    private function carpetaJobsComprobantes(): string
    {
        $carpeta = WRITEPATH . 'logs/comprobantes-virtuales-jobs';
        if (! is_dir($carpeta)) {
            mkdir($carpeta, 0755, true);
        }

        return $carpeta;
    }

    /** En el hosting PHP_BINARY del request web es lsphp, no el CLI. */
    private function phpCli(): string
    {
        $configurado = (string) env('php.cliBinary', '');
        if ($configurado !== '') {
            return $configurado;
        }

        return is_executable('/usr/local/bin/php') ? '/usr/local/bin/php' : PHP_BINARY;
    }

    /** true si el período (AAAA-MM) ya cerró, en hora de Paraguay. */
    private function periodoTerminado(string $periodo): bool
    {
        $actual = (new \DateTimeImmutable('now', new \DateTimeZone('America/Asuncion')))->format('Y-m');

        return preg_match('/^\d{4}-\d{2}$/', $periodo) === 1 && $periodo < $actual;
    }

    private function resumenGeneral(array $todos, array $pendientes, array $aprobados, array $rechazados): array
    {
        return [
            'total'      => count($todos),
            'pendientes' => count($pendientes),
            'aprobados'  => count($aprobados),
            'rechazados' => count($rechazados),
            'importe_total'    => array_sum(array_column($todos, 'total')),
            'importe_aprobado' => array_sum(array_column($aprobados, 'total')),
        ];
    }

    /**
     * Solo sobre aprobados — son los que cuentan para la declaración de IVA
     * (punto 5 del pedido). $profundidadMax limita cuántos períodos hacia
     * atrás se puede ir arrastrando saldo a favor (ver saldosAnteriores),
     * para no recorrer todo el historial de la empresa en cada carga.
     */
    private function resumenIva(array $aprobados, int $empresaId, string $periodo, int $profundidadMax = 36): array
    {
        $resumen = [
            'compras' => ['gravado_10' => 0, 'base_imponible_10' => 0, 'iva_10' => 0, 'gravado_5' => 0, 'base_imponible_5' => 0, 'iva_5' => 0, 'exento' => 0],
            'ventas'  => ['gravado_10' => 0, 'base_imponible_10' => 0, 'iva_10' => 0, 'gravado_5' => 0, 'base_imponible_5' => 0, 'iva_5' => 0, 'exento' => 0],
        ];

        // Aparte de las facturas: en el Formulario 120 las notas de crédito van
        // en su propio renglón. En Ventas están las RECIBIDAS (devuelven
        // crédito fiscal) y en Compras las EMITIDAS, igual que en Marangatú.
        $notas = [
            'ventas'  => ['base_10' => 0, 'base_5' => 0],
            'compras' => ['base_10' => 0, 'base_5' => 0],
        ];
        $idNotaCredito = $this->idNotaCredito();

        foreach ($aprobados as $fila) {
            $libro = $fila['tipo_registro'] === 'ventas' ? 'ventas' : ($fila['tipo_registro'] === 'compras' ? 'compras' : null);
            if (! $libro) {
                continue;
            }

            $g10 = (int) $fila['gravado_10'];
            $g5  = (int) $fila['gravado_5'];
            $i10 = $g10 > 0 ? (int) round($g10 / 11) : 0;
            $i5  = $g5 > 0 ? (int) round($g5 / 21) : 0;

            $resumen[$libro]['gravado_10']        += $g10;
            // "Gravado 10%"/"Gravado 5%" son los montos totales gravados
            // (incluyen el IVA) — la base imponible es ese monto sin el IVA.
            $resumen[$libro]['base_imponible_10'] += $g10 - $i10;
            $resumen[$libro]['iva_10']            += $i10;
            $resumen[$libro]['gravado_5']         += $g5;
            $resumen[$libro]['base_imponible_5']  += $g5 - $i5;
            $resumen[$libro]['iva_5']             += $i5;
            $resumen[$libro]['exento']            += (int) $fila['exento'];

            if ($idNotaCredito !== null && (int) $fila['tipo_comprobante_id'] === $idNotaCredito) {
                $notas[$libro]['base_10'] += $g10 - $i10;
                $notas[$libro]['base_5']  += $g5 - $i5;
            }
        }
        $resumen['notas_credito'] = $notas;

        // Débito fiscal (ventas) menos crédito fiscal (compras) — lo que
        // se termina liquidando a la SET, columna por columna (positivo
        // = IVA a pagar; negativo = saldo a favor).
        $resumen['diferencia'] = [];
        foreach ($resumen['compras'] as $columna => $valorCompras) {
            $resumen['diferencia'][$columna] = $resumen['ventas'][$columna] - $valorCompras;
        }

        // La liquidación real de IVA (a quién le queda debiendo el
        // período) sale solo de las columnas de IVA (10% + 5%) — "Gravado"
        // es la base imponible, no el impuesto, y "Exento" no genera
        // crédito/débito fiscal. Positivo = el contribuyente le debe ese
        // monto al Fisco; negativo = saldo a favor del contribuyente.
        $netoPropio = $resumen['diferencia']['iva_10'] + $resumen['diferencia']['iva_5'];

        // Arrastre: si el período anterior cerró a favor del contribuyente,
        // ese crédito se resta acá (pedido explícito, 2026-12-09) — "neto_iva"
        // pasa a ser el saldo final del período, ya con el arrastre aplicado.
        //
        // El Formulario 120 lleva dos saldos separados, y uno no pasa al
        // otro ("No trasladable al Rubro 4"):
        //   - técnico (casilla 46): compras que superaron a las ventas;
        //   - financiero (casilla 51): retenciones que superaron al impuesto.
        $anterior    = $this->saldosAnteriores($empresaId, $periodo, $profundidadMax);
        $retenciones = model(RetencionRecibida::class)->totalesDelPeriodo($empresaId, $periodo);

        $trasTecnico = $netoPropio - $anterior['tecnico'];
        $determinado = max(0, $trasTecnico); // casilla 55
        $aFavor      = $anterior['financiero'] + $retenciones['iva'];

        $resumen['saldo_favor_anterior']      = $anterior['tecnico'];
        $resumen['saldo_financiero_anterior'] = $anterior['financiero'];
        $resumen['retenciones']               = $retenciones['iva'];
        $resumen['retenciones_cantidad']      = $retenciones['cantidad'];
        $resumen['neto_iva_propio']           = $netoPropio;
        $resumen['neto_iva']                  = $trasTecnico - $aFavor;
        $resumen['saldo_tecnico_siguiente']    = max(0, -$trasTecnico);
        $resumen['saldo_financiero_siguiente'] = max(0, $aFavor - $determinado);

        return $resumen;
    }

    /**
     * Saldo a favor del contribuyente que viene arrastrado de períodos
     * anteriores (crédito fiscal que no se "pierde" de un mes a otro, se
     * sigue restando hasta consumirse). Recursivo porque el saldo del mes
     * anterior puede a su vez traer arrastre de meses más viejos todavía;
     * corta apenas un período no tiene comprobantes aprobados ni
     * retenciones (no hay más historial que arrastrar) o se agota
     * $profundidadMax.
     *
     * @return array{tecnico: int, financiero: int}
     */
    private function saldosAnteriores(int $empresaId, string $periodo, int $profundidadMax): array
    {
        $sinSaldo = ['tecnico' => 0, 'financiero' => 0];

        if ($profundidadMax <= 0) {
            return $sinSaldo;
        }

        $periodoAnterior = date('Y-m', strtotime($periodo . '-01 -1 month'));

        $aprobadosAnterior = model(Comprobante::class)
            ->where('empresa_id', $empresaId)
            ->where('periodo', $periodoAnterior)
            ->where('estado_verificacion', 'aprobado')
            ->findAll();

        if (! $aprobadosAnterior && ! model(RetencionRecibida::class)->totalesDelPeriodo($empresaId, $periodoAnterior)['cantidad']) {
            return $sinSaldo;
        }

        $resumenAnterior = $this->resumenIva($aprobadosAnterior, $empresaId, $periodoAnterior, $profundidadMax - 1);

        return ['tecnico' => $resumenAnterior['saldo_tecnico_siguiente'], 'financiero' => $resumenAnterior['saldo_financiero_siguiente']];
    }

    private function idNotaCredito(): ?int
    {
        $this->idNotaCredito ??= (int) (model(TipoComprobante::class)->where('nombre', 'NOTA DE CRÉDITO')->first()['id'] ?? 0);

        return $this->idNotaCredito ?: null;
    }

    /**
     * Casillas del Formulario 120 que se cargan al presentar, en el orden
     * del formulario. Es la única fuente: la usan la tabla del período y
     * presentarDjIvaIniciar(), para que se presente lo mismo que se ve.
     *
     * @return array<int, array{concepto: string, monto: int}>
     */
    private function casillasDj(array $resumenIva): array
    {
        $ventas  = $resumenIva['ventas'];
        $compras = $resumenIva['compras'];
        $notas   = $resumenIva['notas_credito'];

        $casillas = [
            10  => ['Ventas Base Imponible al 10%', $ventas['base_imponible_10'] - $notas['ventas']['base_10']],
            151 => ['Ventas Base Imponible al 5%', $ventas['base_imponible_5'] - $notas['ventas']['base_5']],
            15  => ['Notas de crédito recibidas, Base Imponible al 10%', $notas['ventas']['base_10']],
            155 => ['Notas de crédito recibidas, Base Imponible al 5%', $notas['ventas']['base_5']],
            35  => ['Compras Base Imponible al 10%', $compras['base_imponible_10'] - $notas['compras']['base_10']],
            32  => ['Compras Base Imponible al 5%', $compras['base_imponible_5'] - $notas['compras']['base_5']],
            37  => ['Notas de crédito emitidas, Base Imponible al 10%', $notas['compras']['base_10']],
            34  => ['Notas de crédito emitidas, Base Imponible al 5%', $notas['compras']['base_5']],
            46  => ['Saldo del período anterior', $resumenIva['saldo_favor_anterior']],
            51  => ['Saldo de retenciones del período anterior', $resumenIva['saldo_financiero_anterior']],
            52  => ['Retenciones computables', $resumenIva['retenciones']],
        ];

        return array_map(static fn ($c) => ['concepto' => $c[0], 'monto' => (int) $c[1]], $casillas);
    }

    private function empresaOFalla($empresaId): array
    {
        $empresa = model(Empresa::class)->find($empresaId);

        if (! $empresa) {
            throw PageNotFoundException::forPageNotFound();
        }

        return $empresa;
    }
}
