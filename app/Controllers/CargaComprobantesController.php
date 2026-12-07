<?php

namespace App\Controllers;

use App\Controllers\Crud\GeneraAsientoTrait;
use App\Controllers\Crud\ManejaCamposTrait;
use App\Libraries\Bot\ResumenComprobante;
use App\Libraries\Comprobantes\CamposComprobante;
use App\Libraries\Comprobantes\ConsultaContraparte;
use App\Libraries\Ocr\ClaudeExtractor;
use App\Libraries\Ocr\ExtractorFacturaConFallback;
use App\Libraries\Ocr\OpenAiExtractor;
use App\Libraries\Set\ValidadorTimbrado;
use App\Models\Asiento;
use App\Models\Comprobante;
use App\Models\Empresa;
use App\Models\EmpresaTimbrado;
use App\Models\ImputacionContable;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Psr\Log\LoggerInterface;

/**
 * La pantalla "pro" de carga de comprobantes: foto del comprobante a la
 * izquierda (con zoom/contraste/brillo y un botón "Aplicar OCR"),
 * formulario a la derecha, con identificador/timbrado que se validan
 * en vivo. Es el reemplazo de `Comprobantes_cargar.php` + `edit.php` +
 * `formulario_script.php` del CI3 legacy.
 *
 * Deliberadamente NO extiende CrudController ni vive dentro de
 * ComprobantesController (ver la nota en la memoria del proyecto: esta
 * pantalla iba a crecer mucho — foto, OCR, SET — y mezclarla con el CRUD
 * genérico la iba a hacer difícil de mantener). Sí reusa, vía trait, la
 * misma lógica de validación/guardado que usa CrudController
 * (ManejaCamposTrait) para que ambos caminos validen y guarden
 * exactamente igual — y CamposComprobante para no duplicar la
 * definición de campos.
 *
 * Rutea nuevo/crear/editar/actualizar de `comprobantes/...` (ver
 * Routes.php) — ComprobantesController se queda solo con index/eliminar.
 */
class CargaComprobantesController extends BaseController
{
    use ManejaCamposTrait;
    use GeneraAsientoTrait;

    protected array $campos;

    /**
     * Campos que entran al grid/Tab-Enter principal pero que NO se
     * limpian entre un comprobante y el siguiente — en la práctica se
     * cargan muchos comprobantes seguidos del mismo tipo/libro para el
     * mismo cliente (ver limpiarEntrada() en cargar.php, que los
     * saltea). identificador_tipo/medio_generacion se movieron acá el
     * 2026-09-18; tipo_comprobante_id se sumó el mismo día al pasar a
     * ser parte del orden real del formulario; tipo_registro se sumó el
     * 2026-09-19 al salir de la franja de contexto (ver docblock de
     * ORDEN_ENTRADA) — mismo motivo que siempre tuvo: "Cristian pidió
     * explícitamente que tipo_registro (COMPRAS/VENTAS) persista".
     *
     * empresa_id NO está acá: ya no es un campo del formulario — la
     * empresa es el "entorno" desde el que se entra a esta pantalla
     * (?empresa_id= en la URL, igual que el resto del sistema), no algo
     * que se elija de nuevo cada vez. Sigue en $this->campos (heredado
     * de CamposComprobante) porque ManejaCamposTrait lo necesita para
     * validar/guardar — solo no se renderiza como <select>, va como
     * hidden (ver cargar.php).
     */
    private const CAMPOS_PERSISTENTES = ['tipo_registro', 'tipo_comprobante_id', 'identificador_tipo', 'medio_generacion'];

    /**
     * El resto de los campos, en el orden real de tabulación/Enter — el
     * "true-order" pedido por Cristian (2026-09-18), calcado del orden
     * en que aparecen los datos en un comprobante fiscal real: libro
     * (Compras/Ventas/Ingresos/Egresos — pedido explícito 2026-09-19:
     * "Tipo de registro ponemos encima de Tipo de comprobante", salió
     * de su franja aparte de arriba y pasó a ser el PRIMER campo acá),
     * tipo de comprobante, medio de generación (autofocus — foco fijo
     * por id en cargar.php, no depende de la posición acá), timbrado,
     * identificación del emisor, numeración, condición de venta, fecha/
     * período y recién ahí los montos. Al llegar al último (no_imputa)
     * con Tab/Enter se guarda y se abre un comprobante nuevo en blanco
     * (ver cargar.php). En el formulario denso de dos columnas (ver
     * .carga-entrada--densa / $dividirEnDosColumnas en cargar.php) los
     * primeros campos visibles de acá son la columna izquierda y el
     * resto la derecha — el corte es fijo (antes de 'forma_pago_id'),
     * no por altura, así que cualquier cambio de orden ACÁ mueve campos
     * de columna solo si cruza esa marca.
     */
    private const ORDEN_ENTRADA = [
        'tipo_registro', 'tipo_comprobante_id', 'medio_generacion',
        'timbrado', 'identificador_tipo', 'identificador', 'razon_social',
        'numero_comprobante', 'condicion_venta', 'fecha_emision', 'periodo',
        'gravado_10', 'cuenta_grav_10_id', 'gravado_5', 'cuenta_grav_5_id', 'exento', 'cuenta_exenta_id',
        'forma_pago_id',
        'cuenta', 'concepto',
        'retencion_iva', 'retencion_renta', 'monto_inversion', 'cuenta_inversion_id', 'estado',
        'afecta_iva', 'afecta_ire', 'afecta_irp', 'moneda_extranjera', 'no_imputa',
    ];

    public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger)
    {
        parent::initController($request, $response, $logger);

        $this->campos = CamposComprobante::definicion();
    }

    /**
     * Esta pantalla ya no se entra "al aire" — siempre se llega desde
     * una empresa activa (?empresa_id=, igual que comprobantes/documentos/
     * cobros en el sidebar). Cristian pidió explícitamente que "el
     * entorno sea del cliente": sin empresa_id no hay contexto para
     * precargar tipo_registro/tipo_comprobante_id/identificador_tipo
     * desde su último comprobante ni para los defaults de
     * afecta_iva/ire/irp/moneda_extranjera/no_imputa de su ficha.
     */
    public function nuevo()
    {
        $empresaId = (int) $this->request->getGet('empresa_id');
        $empresa   = $empresaId ? model(Empresa::class)->find($empresaId) : null;

        if (! $empresa) {
            throw PageNotFoundException::forPageNotFound('Entrá a "Cargar comprobante" desde una empresa (Empresas → elegí una → Comprobantes).');
        }

        // reescribe $this->campos (armado sin empresa en initController,
        // que corre antes de saber cuál) con las cuentas del plan de
        // cuentas REAL de esta empresa para los 3 selects de imputación
        // por balde — ver CamposComprobante::definicion().
        $this->campos = CamposComprobante::definicion($empresa['id']);

        $valores = [
            'empresa_id'                 => $empresa['id'],
            'default_afecta_iva'         => $empresa['default_afecta_iva'],
            'default_afecta_ire'         => $empresa['default_afecta_ire'],
            'default_afecta_irp'         => $empresa['default_afecta_irp'],
            'default_moneda_extranjera'  => $empresa['default_moneda_extranjera'],
            'default_no_imputa'          => $empresa['default_no_imputa'],
            'default_forma_pago_id'      => $empresa['default_forma_pago_id'],
            'default_cuenta_grav_10_id'  => $empresa['default_cuenta_grav_10_id'],
            'default_cuenta_grav_5_id'   => $empresa['default_cuenta_grav_5_id'],
            'default_cuenta_exenta_id'   => $empresa['default_cuenta_exenta_id'],
            'default_cuenta_inversion_id' => $empresa['default_cuenta_inversion_id'],
        ] + $this->valoresDeUltimoComprobante($empresa['id']);

        // los campos de Comprobante se llaman afecta_iva/forma_pago_id/...
        // (no default_afecta_iva/...) — scaffold_campos() los busca por el
        // nombre real del campo en $valores.
        $valores['afecta_iva']         = $valores['default_afecta_iva'];
        $valores['afecta_ire']         = $valores['default_afecta_ire'];
        $valores['afecta_irp']         = $valores['default_afecta_irp'];
        $valores['moneda_extranjera']  = $valores['default_moneda_extranjera'];
        $valores['no_imputa']          = $valores['default_no_imputa'];
        $valores['forma_pago_id']      = $valores['default_forma_pago_id'];
        $valores['cuenta_inversion_id'] = $valores['default_cuenta_inversion_id'];

        $campos = $this->camposResueltos();

        // "Cuenta" (campo virtual, ver CamposComprobante::definicion()):
        // prioriza la cuenta configurada para este libro en la card
        // Compras/Ventas (ImputacionContable — "a qué gasto/costo
        // corresponde") y, si todavía no hay nada configurado ahí, cae
        // al viejo default por balde de la ficha de Empresa (huérfano
        // desde que se sacó de "Valores por defecto", pero sigue
        // sirviendo de red de contención para quien no migró). Los 3
        // baldes son readonly (ver CamposComprobante) y arrancan
        // espejando esto mismo — antes cada uno tenía su propio default
        // independiente, así que al cargar un comprobante nuevo no
        // "estiraba" lo configurado en la card Compras/Ventas.
        $opcionesCuenta         = $campos['cuenta']['opciones'];
        $imputacionesPorLibro   = array_column(model(ImputacionContable::class)->paraEmpresa($empresa['id']), 'cuenta_id', 'tipo_registro');
        $valores['cuenta']      = $imputacionesPorLibro[$valores['tipo_registro'] ?? ''] ?? $valores['default_cuenta_grav_10_id'];
        $valores['cuenta_grav_10_id'] = $valores['cuenta'];
        $valores['cuenta_grav_5_id']  = $valores['cuenta'];
        $valores['cuenta_exenta_id']  = $valores['cuenta'];

        // mapa libro => {id, texto} para que el JS actualice "Cuenta"
        // solo cuando cambia Tipo de registro (ver actualizarCuentaLibro()
        // en cargar.php) sin ida y vuelta al server.
        $defaultsCuentaPorLibro = [];
        foreach (['compras', 'ventas', 'ingresos', 'egresos'] as $libro) {
            $cuentaId = $imputacionesPorLibro[$libro] ?? null;
            $defaultsCuentaPorLibro[$libro] = $cuentaId ? ['id' => $cuentaId, 'texto' => $opcionesCuenta[$cuentaId] ?? ''] : null;
        }

        $camposEntrada = [];
        foreach (self::ORDEN_ENTRADA as $nombre) {
            $camposEntrada[$nombre] = $campos[$nombre];
        }

        return view('comprobantes/cargar', [
            'titulo'                 => 'Cargar comprobante',
            'activeNav'              => 'comprobantes',
            'empresaActiva'          => $empresa,
            'sistemaCarga'           => $empresa['sistema_carga'] ?? 'manual',
            'modoRapido'             => true,
            'camposEntrada'          => $camposEntrada,
            'ordenEntrada'           => self::ORDEN_ENTRADA,
            'camposPersistentes'     => self::CAMPOS_PERSISTENTES,
            'valores'                => $valores,
            'defaultsCuentaPorLibro' => $defaultsCuentaPorLibro,
            'accion'                 => site_url('comprobantes'),
            'fotoUrl'                => null,
            // bug real reportado: mandaba a comprobantes/ sin
            // ?empresa_id=, que cae en el listado genérico sin ninguna
            // empresa activa (nada que ver con lo que se estaba
            // cargando). Esta pantalla siempre se entra DESDE una
            // empresa (ver el PageNotFoundException de arriba si falta
            // empresa_id), así que "Cancelar" vuelve al perfil de esa
            // misma empresa — misma ruta que ya usa el chip de la
            // empresa activa en el sidebar (ver layout/shell.php).
            'urlCancelar'            => site_url('empresas/' . $empresa['id'] . '/editar'),
        ]);
    }

    /**
     * "Tipo de registro. Tipo de comprobante. Tipo de identificador.
     * deben estirar el último cargado de dicho cliente" — el último
     * comprobante de ESTA empresa (cualquier fecha, el más reciente por
     * id), no el último del contador en general.
     */
    private function valoresDeUltimoComprobante(int $empresaId): array
    {
        $ultimo = model(Comprobante::class)->where('empresa_id', $empresaId)->orderBy('id', 'DESC')->first();

        if (! $ultimo) {
            return [];
        }

        return [
            'tipo_registro'       => $ultimo['tipo_registro'],
            'tipo_comprobante_id' => $ultimo['tipo_comprobante_id'],
            'identificador_tipo'  => $ultimo['identificador_tipo'],
        ];
    }

    public function crear()
    {
        if (! $this->validate($this->reglas()) || ! $this->validarPertenencias()) {
            if ($this->request->isAJAX()) {
                return $this->response->setStatusCode(422)->setJSON([
                    'ok'         => false,
                    'errors'     => $this->validator->getErrors(),
                    'csrf_token' => csrf_hash(),
                ]);
            }

            return redirect()->to(site_url('comprobantes/nuevo'))->withInput()->with('errors', $this->validator->getErrors());
        }

        // El filtro CSRF ya verificó y regeneró el token para esta
        // request (regenerate=true) antes de llegar acá. Si algo revienta
        // de acá para abajo (bug real que pasó: gravado_5 NOT NULL
        // recibiendo null) y no devolvemos csrf_token en la respuesta,
        // el hidden <input> de la página queda con el token viejo — el
        // guardado siguiente (aunque el usuario haya arreglado el dato)
        // vuelve a fallar, esta vez con 403, sin forma de salir del
        // bucle salvo recargar la página entera. Por eso este try/catch:
        // cualquier excepción en modo AJAX se convierte en un JSON con
        // el mensaje real y el token fresco, nunca en la página de
        // error de CodeIgniter (que no trae csrf_token).
        try {
            $id = model(Comprobante::class)->insert($this->resolverNumeracionVentas($this->datosDelFormulario(false)), true);

            $this->guardarFotoSiVino((int) $id);

            $mensaje = $this->generarAsientoYMensaje((int) $id);
        } catch (\Throwable $e) {
            log_message('error', 'CargaComprobantesController::crear() ' . $e->getMessage());

            if ($this->request->isAJAX()) {
                return $this->response->setStatusCode(500)->setJSON([
                    'ok'         => false,
                    'errors'     => ['general' => 'No se pudo guardar: ' . $e->getMessage()],
                    'csrf_token' => csrf_hash(),
                ]);
            }

            throw $e;
        }

        if ($this->request->isAJAX()) {
            return $this->response->setJSON(['ok' => true, 'mensaje' => $mensaje, 'csrf_token' => csrf_hash()]);
        }

        return redirect()->to(site_url('comprobantes'))->with('success', $mensaje);
    }

    private const LISTAS_VALIDAS = ['pendiente', 'aprobado', 'rechazado'];

    /**
     * `?lista=pendiente|aprobado|rechazado&periodo=AAAA-MM&modal=1` es
     * cómo se llega acá desde el hub Empresa → Período Fiscal (ver
     * PeriodoFiscalController) — `lista` dice de cuál de las 3 listas
     * salió este comprobante: si es "pendiente" activa el modo
     * verificación (banner, botón Rechazar, "Guardar" pasa a aprobar);
     * en cualquier caso, al guardar salta solo al SIGUIENTE comprobante
     * de esa misma lista (punto explícito de Cristian: "debe abrir el
     * siguiente que le sigue en su lista", no solo para pendientes).
     */
    public function editar($id)
    {
        $fila = model(Comprobante::class)->find($id);

        if (! $fila) {
            throw PageNotFoundException::forPageNotFound();
        }

        // mismo motivo que en nuevo(): las 3 cuentas de imputación por
        // balde necesitan el plan de cuentas real de la empresa dueña
        // de este comprobante, no la lista vacía por defecto.
        $this->campos = CamposComprobante::definicion((int) $fila['empresa_id']);

        // Empresa y Tipo de registro no se editan acá (pedido explícito:
        // "esos datos no se cambian") — se muestran fijos en la cabecera
        // del formulario en vez de como campos, ver cargar.php.
        $empresa = model(Empresa::class)->find((int) $fila['empresa_id']);

        // Un comprobante capturado por OCR (bot/lote de PDF) nunca trae
        // forma de pago ni cuenta de imputación — eso no lo extrae la
        // IA. Sin este fallback la pantalla de verificación mostraba
        // esos campos en blanco aunque la empresa ya tenga todo
        // preconfigurado (bug real reportado: "no estira... que está
        // preconfigurado" — mismo default que ya aplica nuevo()).
        $valores = $fila;

        if (empty($valores['forma_pago_id'])) {
            $valores['forma_pago_id'] = $empresa['default_forma_pago_id'] ?? null;
        }
        if (empty($valores['cuenta_inversion_id'])) {
            $valores['cuenta_inversion_id'] = $empresa['default_cuenta_inversion_id'] ?? null;
        }

        // "Cuenta" (campo virtual — ver CamposComprobante::definicion())
        // y sus 3 espejos (readonly): priorizan la cuenta configurada
        // para este libro en la card Compras/Ventas (ImputacionContable)
        // — si ninguno de los 3 baldes trae ya algo propio, caen los 3
        // a esa misma cuenta; si alguno ya tenía un valor propio (carga
        // manual previa), se respeta.
        $cuentaLibro = model(ImputacionContable::class)->resolverCuenta((int) $fila['empresa_id'], $fila['tipo_registro'])
            ?? $empresa['default_cuenta_grav_10_id'] ?? null;
        foreach (['cuenta_grav_10_id', 'cuenta_grav_5_id', 'cuenta_exenta_id'] as $campo) {
            if (empty($valores[$campo])) {
                $valores[$campo] = $cuentaLibro;
            }
        }
        $valores['cuenta'] = $valores['cuenta_grav_10_id'] ?: $cuentaLibro;

        $lista        = (string) $this->request->getGet('lista');
        $listaValida  = in_array($lista, self::LISTAS_VALIDAS, true) ? $lista : '';
        $periodo      = (string) $this->request->getGet('periodo');
        $modoEmbed    = (bool) $this->request->getGet('modal');

        // "3 de 10" en la cabecera mientras se verifica uno por uno
        // (pedido explícito de Cristian) — solo tiene sentido si este
        // comprobante vino de una de las 3 listas del hub.
        $posicionLista = $listaValida !== ''
            ? $this->posicionEnLista((int) $fila['empresa_id'], $periodo, $listaValida, (int) $id)
            : null;

        return view('comprobantes/cargar', [
            'titulo'              => 'Editar comprobante',
            'activeNav'           => 'comprobantes',
            'modoRapido'          => false,
            'campos'              => $this->camposResueltos(),
            'ordenEntrada'        => self::ORDEN_ENTRADA,
            'valores'             => $valores,
            'empresaActiva'       => $empresa,
            'sistemaCarga'        => $empresa['sistema_carga'] ?? 'manual',
            'accion'              => site_url('comprobantes/' . $id),
            'fotoUrl'             => $fila['foto'] ? site_url('comprobantes/' . $id . '/foto') : null,
            'lista'               => $listaValida,
            'modoVerificacion'    => $lista === 'pendiente',
            'periodoVerificacion' => $periodo,
            'modoEmbed'           => $modoEmbed,
            'posicionLista'       => $posicionLista,
            // a dónde vuelve "Cancelar": si vino del hub de período fiscal
            // (lista+periodo), ahí mismo — nunca al listado plano genérico
            // (bug real: mandaba a /comprobantes, que adentro del modal
            // renderiza el shell completo con sidebar, "pantalla equivocada").
            'urlCancelar'         => $listaValida !== ''
                ? site_url('empresas/' . $fila['empresa_id'] . '/periodo/' . $periodo)
                : site_url('comprobantes'),
        ]);
    }

    public function actualizar($id)
    {
        $fila = model(Comprobante::class)->find($id);

        if (! $fila) {
            throw PageNotFoundException::forPageNotFound();
        }

        $lista   = (string) $this->request->getPost('lista');
        $periodo = (string) $this->request->getPost('periodo_verificacion');
        $modal   = (bool) $this->request->getPost('modal');

        if (! $this->validate($this->reglas()) || ! $this->validarPertenencias()) {
            // preserva el contexto (lista/período/modal) para no perderlo si hay que corregir algo y reintentar
            $volver = site_url('comprobantes/' . $id . '/editar') . '?' . http_build_query(array_filter([
                'lista'   => $lista ?: null,
                'periodo' => $periodo ?: null,
                'modal'   => $modal ? 1 : null,
            ]));

            return redirect()->to($volver)->withInput()->with('errors', $this->validator->getErrors());
        }

        model(Comprobante::class)->update($id, $this->datosDelFormulario(true));

        $this->guardarFotoSiVino((int) $id);

        if ($lista === 'pendiente') {
            // Guardar, en modo verificación, ES la aprobación (punto 7
            // del pedido): registra la verificación, genera el asiento
            // (recién ahora — ver LoteImportador, que deliberadamente
            // no lo genera al extraer con IA) y salta al siguiente
            // comprobante pendiente de este mismo período sin volver al hub.
            model(Comprobante::class)->skipValidation(true)->update($id, ['estado_verificacion' => 'aprobado']);
            $this->generarAsientoYMensaje((int) $id, 'Comprobante aprobado');

            // sigue viendo PENDIENTES (la cola de verificación), no
            // aprobados — aprobar uno no significa "pasá a revisar los
            // ya aprobados", significa "seguí verificando lo que falta".
            return redirect()->to($this->siguienteEnListaOAlHub((int) $fila['empresa_id'], $periodo, 'pendiente', (int) $id, $modal))
                ->with('success', 'Comprobante aprobado.');
        }

        // ya tenía asiento (de cuando se creó) — no se regenera al editar,
        // eso es un ajuste contable aparte que todavía no existe. Un
        // comprobante anulado (ver ComprobantesController::anular())
        // tampoco genera uno nuevo solo al guardar — anular() ya dejó
        // asiento_id en null a propósito, así que sin este chequeo
        // quedaría regenerado por accidente en la próxima edición.
        $mensaje = $fila['asiento_id'] || $fila['estado'] === 'anulado'
            ? 'Comprobante actualizado.'
            : $this->generarAsientoYMensaje((int) $id, 'Comprobante actualizado');

        if (in_array($lista, self::LISTAS_VALIDAS, true)) {
            // viene del hub (aprobados/rechazados, ya revisados de antes)
            // — sigue en esa misma lista, nunca al listado genérico
            // desconectado (eso rompía el modal: ver docblock de la clase).
            return redirect()->to($this->siguienteEnListaOAlHub((int) $fila['empresa_id'], $periodo, $lista, (int) $id, $modal))
                ->with('success', $mensaje);
        }

        return redirect()->to(site_url('comprobantes'))->with('success', $mensaje);
    }

    /**
     * Rechazo con motivo — botón aparte de "Guardar" en modo
     * verificación (ver cargar.php). Igual que actualizar() en modo
     * verificación, salta solo al siguiente pendiente del período.
     */
    public function rechazar($id)
    {
        $fila = model(Comprobante::class)->find($id);

        if (! $fila) {
            throw PageNotFoundException::forPageNotFound();
        }

        $motivosValidos = ['mal_escaneado', 'ilegible', 'otro_cliente', 'otra_empresa', 'es_kude', 'comprobante_defectuoso', 'otro'];
        $motivo         = (string) $this->request->getPost('motivo_rechazo');
        $detalle        = (string) $this->request->getPost('motivo_rechazo_detalle');
        $periodo        = (string) $this->request->getPost('periodo_verificacion');
        $modal          = (bool) $this->request->getPost('modal');

        if (! in_array($motivo, $motivosValidos, true)) {
            return $this->response->setStatusCode(422)->setJSON(['ok' => false, 'errors' => ['motivo_rechazo' => 'Elegí un motivo de rechazo.']]);
        }

        model(Comprobante::class)->skipValidation(true)->update($id, [
            'estado_verificacion'    => 'rechazado',
            'motivo_rechazo'         => $motivo,
            'motivo_rechazo_detalle' => $detalle !== '' ? $detalle : null,
        ]);

        return $this->response->setJSON([
            'ok'            => true,
            'mensaje'       => 'Comprobante rechazado.',
            'siguiente_url' => $this->siguienteEnListaOAlHub((int) $fila['empresa_id'], $periodo, 'pendiente', (int) $id, $modal),
        ]);
    }

    /**
     * "Anular Factura" de Starsoft — a diferencia de eliminar() (CRUD
     * genérico en ComprobantesController, borra el comprobante en sí),
     * esto deja el comprobante como está pero revierte su asiento: lo
     * soft-elimina (Asiento ya usa useSoftDeletes, y los 4 reportes de
     * LibrosContablesController ya filtran deleted_at IS NULL) y marca
     * estado=anulado para que no se regenere solo la próxima vez que se
     * edite y guarde el comprobante.
     *
     * Vive acá (no en ComprobantesController, donde estaba antes) y pide
     * motivo igual que rechazar() — "estado" (cargado/anulado/...) y
     * "estado_verificacion" (pendiente/aprobado/rechazado) son
     * ortogonales por diseño (ver AddVerificacionAComprobantes), pero un
     * comprobante anulado tiene que dejar de contar para IVA y salir de
     * Pendientes/Aprobados en el hub — por eso anular también deja
     * estado_verificacion=rechazado, con el mismo motivo_rechazo que
     * usa la lista de Rechazados (bug real reportado: sin esto, el
     * comprobante anulado seguía apareciendo en su lista de siempre).
     */
    public function anular($id)
    {
        $fila = model(Comprobante::class)->find($id);

        if (! $fila) {
            throw PageNotFoundException::forPageNotFound();
        }

        if ($fila['estado'] === 'anulado') {
            return $this->response->setStatusCode(422)->setJSON(['ok' => false, 'errors' => ['motivo_anulacion' => 'Ese comprobante ya está anulado.']]);
        }

        $motivosValidos = ['mal_escaneado', 'ilegible', 'otro_cliente', 'otra_empresa', 'es_kude', 'comprobante_defectuoso', 'otro'];
        $motivo         = (string) $this->request->getPost('motivo_anulacion');
        $detalle        = (string) $this->request->getPost('motivo_anulacion_detalle');
        $lista          = (string) $this->request->getPost('lista');
        $periodo        = (string) $this->request->getPost('periodo_verificacion');
        $modal          = (bool) $this->request->getPost('modal');

        if (! in_array($motivo, $motivosValidos, true)) {
            return $this->response->setStatusCode(422)->setJSON(['ok' => false, 'errors' => ['motivo_anulacion' => 'Elegí un motivo de anulación.']]);
        }

        if ($fila['asiento_id']) {
            model(Asiento::class)->delete($fila['asiento_id']);
        }

        model(Comprobante::class)->skipValidation(true)->update($id, [
            'estado'                 => 'anulado',
            'asiento_id'             => null,
            'estado_verificacion'    => 'rechazado',
            'motivo_rechazo'         => $motivo,
            'motivo_rechazo_detalle' => $detalle !== '' ? $detalle : null,
        ]);

        $listaOrigen = in_array($lista, self::LISTAS_VALIDAS, true) ? $lista : '';

        return $this->response->setJSON([
            'ok'            => true,
            'mensaje'       => 'Comprobante anulado' . ($fila['asiento_id'] ? ' y su asiento contable revertido.' : '.'),
            'siguiente_url' => $listaOrigen !== ''
                ? $this->siguienteEnListaOAlHub((int) $fila['empresa_id'], $periodo, $listaOrigen, (int) $id, $modal)
                : site_url('comprobantes'),
        ]);
    }

    /**
     * Posición (1-based) de este comprobante dentro de su lista
     * (pendientes/aprobados/rechazados) de esta empresa+período, para
     * mostrar "3 de 10" en la cabecera mientras se verifica uno por
     * uno — mismo orden que el hub y que siguienteEnListaOAlHub() (id
     * DESC: el más nuevo es la posición 1).
     *
     * @return array{posicion: int, total: int}
     */
    private function posicionEnLista(int $empresaId, string $periodo, string $estadoVerificacion, int $idActual): array
    {
        $comprobantes = model(Comprobante::class);

        $total = $comprobantes
            ->where('empresa_id', $empresaId)
            ->where('periodo', $periodo)
            ->where('estado_verificacion', $estadoVerificacion)
            ->countAllResults();

        $posicion = $comprobantes
            ->where('empresa_id', $empresaId)
            ->where('periodo', $periodo)
            ->where('estado_verificacion', $estadoVerificacion)
            ->where('id >=', $idActual)
            ->countAllResults();

        return ['posicion' => $posicion, 'total' => $total];
    }

    /**
     * Siguiente comprobante de esa misma empresa+período+lista (pendiente/
     * aprobado/rechazado), o el hub del período si ya no queda ninguno más.
     * Las 3 listas del hub muestran id DESC (ver PeriodoFiscalController)
     * — "el siguiente que le sigue en su lista" es el próximo id más
     * chico que el actual dentro del mismo grupo, no cualquier otro.
     */
    private function siguienteEnListaOAlHub(int $empresaId, string $periodo, string $estadoVerificacion, int $idActual, bool $modal): string
    {
        $siguiente = model(Comprobante::class)
            ->where('empresa_id', $empresaId)
            ->where('periodo', $periodo)
            ->where('estado_verificacion', $estadoVerificacion)
            ->where('id <', $idActual)
            ->orderBy('id', 'DESC')
            ->first();

        if ($siguiente) {
            $url = site_url('comprobantes/' . $siguiente['id'] . '/editar?lista=' . $estadoVerificacion . '&periodo=' . urlencode($periodo));

            return $modal ? $url . '&modal=1' : $url;
        }

        return site_url('empresas/' . $empresaId . '/periodo/' . $periodo) . '?verificado=1';
    }

    /** Sirve la foto ya escapada del webroot, con el scoping de tenant de siempre (find() de un TenantModel). */
    public function foto($id)
    {
        $fila = model(Comprobante::class)->find($id);

        if (! $fila || empty($fila['foto'])) {
            throw PageNotFoundException::forPageNotFound();
        }

        $ruta = WRITEPATH . 'uploads/comprobantes/' . $fila['contador_id'] . '/' . $fila['foto'];

        if (! is_file($ruta)) {
            throw PageNotFoundException::forPageNotFound();
        }

        $mime = mime_content_type($ruta) ?: 'image/jpeg';

        return $this->servirArchivoCacheado($ruta, $mime);
    }

    /**
     * AJAX: extrae los campos de la foto recién subida con GPT-4o
     * (mismo extractor que usa el bot) y los devuelve para autocompletar
     * el form. No guarda nada todavía — el comprobante se guarda recién
     * al enviar el formulario completo.
     */
    public function ocr()
    {
        $archivo = $this->request->getFile('foto');

        // El filtro CSRF ya validó y regeneró el token para esta request
        // (regenerate=true) antes de llegar acá — el hidden <input> que
        // csrf_field() puso en la página quedó desactualizado, así que
        // cada respuesta de este endpoint devuelve el token nuevo para
        // que el JS lo pise y el submit final del formulario no falle.
        $csrfToken = csrf_hash();

        if (! $archivo || ! $archivo->isValid()) {
            return $this->response->setStatusCode(422)->setJSON(['error' => 'Subí una foto primero.', 'csrf_token' => $csrfToken]);
        }

        $carpetaTmp = WRITEPATH . 'uploads/comprobantes/tmp';
        if (! is_dir($carpetaTmp)) {
            mkdir($carpetaTmp, 0755, true);
        }

        $nombreTmp = bin2hex(random_bytes(8)) . '.' . ($archivo->getExtension() ?: 'jpg');
        $archivo->move($carpetaTmp, $nombreTmp);
        $rutaTmp = $carpetaTmp . '/' . $nombreTmp;

        $extractor = new ExtractorFacturaConFallback(new OpenAiExtractor(), new ClaudeExtractor());
        $datos     = $extractor->extraer($rutaTmp, ['empresas_conocidas' => ResumenComprobante::empresasConocidas()]);
        @unlink($rutaTmp);

        if (isset($datos['error'])) {
            return $this->response->setStatusCode(422)->setJSON(['error' => 'No se pudo leer la factura: ' . $datos['error'], 'csrf_token' => $csrfToken]);
        }

        if (! empty($datos['fecha_emision'])) {
            $datos['fecha_emision'] = ResumenComprobante::aFechaMysql($datos['fecha_emision']);
        }

        $datos['csrf_token'] = $csrfToken;

        return $this->response->setJSON($datos);
    }

    /** AJAX: autocompleta razón social a partir del identificador (historial propio, después padrón real). */
    public function identificador($valor)
    {
        $resultado = (new ConsultaContraparte())->resolver(urldecode($valor));

        return $this->response->setJSON($resultado ?? ['encontrado' => false]);
    }

    /** AJAX: valida timbrado + comprobante contra el servicio real de la SET. */
    public function validarTimbrado()
    {
        $datos = ResumenComprobante::paraSet([
            'identificador'       => (string) $this->request->getGet('identificador'),
            'timbrado'            => (string) $this->request->getGet('timbrado'),
            'numero_comprobante'  => (string) $this->request->getGet('numero_comprobante'),
            'fecha_emision'       => (string) $this->request->getGet('fecha_emision'),
            'medio_generacion'    => (string) $this->request->getGet('medio_generacion'),
        ]);

        return $this->response->setJSON((new ValidadorTimbrado())->validar($datos));
    }

    /**
     * AJAX: para VENTAS — solo VISTA PREVIA del timbrado/próximo número
     * configurado (no consume nada; el número real se asigna recién al
     * guardar, en resolverNumeracionVentas(), para no saltear números
     * si el usuario cambia de campo sin llegar a guardar).
     */
    public function siguienteNumero()
    {
        $empresaId = (int) $this->request->getGet('empresa_id');
        $tipoId    = (int) $this->request->getGet('tipo_comprobante_id');

        if (! $empresaId || ! $tipoId) {
            return $this->response->setJSON(['encontrado' => false]);
        }

        $timbrado = model(EmpresaTimbrado::class)->activoParaEmpresa($empresaId, $tipoId);

        if (! $timbrado) {
            return $this->response->setJSON(['encontrado' => false]);
        }

        return $this->response->setJSON([
            'encontrado'         => true,
            'timbrado'           => $timbrado['timbrado'],
            'numero_comprobante' => model(EmpresaTimbrado::class)->formatearNumero($timbrado, (int) $timbrado['proximo_numero']),
        ]);
    }

    /**
     * Para una VENTA con timbrado configurado, el timbrado y el número
     * de comprobante NUNCA se toman de lo que mandó el formulario (eso
     * es solo una vista previa que puede haber quedado vieja) — se
     * resuelven y CONSUMEN acá, justo antes de guardar, para que dos
     * comprobantes nunca puedan llevarse el mismo número. Si no hay
     * timbrado configurado para esa empresa+tipo, no se toca nada y
     * sigue siendo carga manual (igual que compras).
     */
    private function resolverNumeracionVentas(array $datos): array
    {
        if (($datos['tipo_registro'] ?? null) !== 'ventas' || empty($datos['empresa_id']) || empty($datos['tipo_comprobante_id'])) {
            return $datos;
        }

        $timbradoModel = model(EmpresaTimbrado::class);
        $timbrado      = $timbradoModel->activoParaEmpresa((int) $datos['empresa_id'], (int) $datos['tipo_comprobante_id']);

        if (! $timbrado) {
            return $datos;
        }

        $datos['timbrado']           = $timbrado['timbrado'];
        $datos['numero_comprobante'] = $timbradoModel->consumirSiguiente((int) $timbrado['id']);

        return $datos;
    }

    private function guardarFotoSiVino(int $id): void
    {
        $archivo = $this->request->getFile('foto');

        if (! $archivo || ! $archivo->isValid() || $archivo->hasMoved()) {
            return;
        }

        $contadorId = session()->get('contador_id');
        $carpeta    = WRITEPATH . 'uploads/comprobantes/' . $contadorId;

        if (! is_dir($carpeta)) {
            mkdir($carpeta, 0755, true);
        }

        $nombre = $id . '.' . ($archivo->getExtension() ?: 'jpg');
        $archivo->move($carpeta, $nombre, true);

        model(Comprobante::class)->skipValidation(true)->update($id, ['foto' => $nombre]);
    }
}
