<?php

namespace App\Controllers;

use App\Controllers\Crud\CrudController;
use App\Models\Documento;
use App\Models\Empresa;
use App\Models\TipoDocumento;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Psr\Log\LoggerInterface;

/**
 * Empresas tiene ficha propia (pestañas + logo/color) en vez del
 * formulario genérico del scaffold — por eso sobreescribe
 * nuevo/crear/editar/actualizar en vez de dejarlos heredados de
 * CrudController, mismo patrón que DocumentosController con su PDF.
 */
class EmpresasController extends CrudController
{
    protected string $modelClass     = Empresa::class;
    protected string $ruta           = 'empresas';
    protected string $titulo         = 'Empresas';
    protected string $tituloSingular = 'Empresa';

    protected array $columnas = [
        'razon_social' => 'Razón social',
        'ruc'           => 'RUC',
        'estado'        => 'Estado',
    ];

    public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger)
    {
        parent::initController($request, $response, $logger);

        // 'color' solo acepta un hex de la paleta curada — nunca un valor libre
        // (ver artifact-design: dejar elegir cualquier color rompe la sobriedad
        // del sistema). empresa_paleta() vive en branding_helper.
        $this->campos = [
            'razon_social' => [
                'label'     => 'Razón social',
                'tipo'      => 'text',
                'requerido' => true,
                'reglas'    => 'required|min_length[3]|max_length[150]',
            ],
            'ruc' => [
                'label'  => 'RUC',
                'tipo'   => 'text',
                'reglas' => 'permit_empty|max_length[20]',
            ],
            'dv' => [
                'label'  => 'DV',
                'tipo'   => 'text',
                'reglas' => 'permit_empty|max_length[2]',
            ],
            'telefono' => ['label' => 'Teléfono', 'tipo' => 'text'],
            'correo'   => ['label' => 'Correo', 'tipo' => 'email', 'reglas' => 'permit_empty|valid_email'],
            'estado'   => [
                'label'     => 'Estado',
                'tipo'      => 'select',
                'opciones'  => ['activo' => 'Activo', 'inactivo' => 'Inactivo'],
                'requerido' => true,
                'reglas'    => 'required',
            ],
            'iva_afecto'     => ['label' => 'Afecto a IVA', 'tipo' => 'checkbox'],
            'iva_vto'        => ['label' => 'Día de vencimiento IVA', 'tipo' => 'number', 'reglas' => 'permit_empty|is_natural|less_than_equal_to[31]'],
            'irp_afecto'     => ['label' => 'Afecto a IRP', 'tipo' => 'checkbox'],
            'irp_rsp_afecto' => ['label' => 'IRP - Responsabilidad', 'tipo' => 'checkbox'],
            'regimen_renta'  => [
                'label'     => 'Régimen de renta (IRE)',
                'tipo'      => 'select',
                'opciones'  => [
                    'ninguno'      => 'Ninguno',
                    'ire_general'  => 'IRE General',
                    'ire_simple'   => 'IRE SIMPLE',
                    'ire_resimple' => 'IRE RESIMPLE',
                ],
                'requerido' => true,
                'reglas'    => 'required|in_list[ninguno,ire_general,ire_simple,ire_resimple]',
            ],
            // Los defaults de carga de comprobantes (default_afecta_iva/ire/irp,
            // forma de pago y cuentas de imputación) y los timbrados de venta
            // se editan en ConfiguracionContableController, no acá — ver
            // "Todo eso debe estar en la configuración del cliente" en su
            // docblock. Antes vivían mezclados en esta ficha; se movieron
            // para que toda la regla de negocio de carga esté en un solo lugar.
            // Formato hex genérico, no restringido a la paleta curada: la
            // paleta sigue siendo el acceso rápido recomendado en el form,
            // pero ahora también se puede elegir cualquier color con el
            // selector nativo (pedido explícito: "color picker libre").
            'color'                  => ['label' => 'Color primario', 'tipo' => 'hidden', 'reglas' => 'permit_empty|regex_match[/^#[0-9a-fA-F]{6}$/]'],
            'color_secundario'       => ['label' => 'Color secundario', 'tipo' => 'hidden', 'reglas' => 'permit_empty|regex_match[/^#[0-9a-fA-F]{6}$/]'],
            'color_fondo_sidebar'    => ['label' => 'Fondo del sidebar', 'tipo' => 'hidden', 'reglas' => 'permit_empty|regex_match[/^#[0-9a-fA-F]{6}$/]'],
            'opacidad_fondo_sidebar' => ['label' => 'Opacidad del fondo', 'tipo' => 'hidden', 'reglas' => 'permit_empty|is_natural|less_than_equal_to[100]'],
            'marangatu_pass' => ['label' => 'Clave Marangatú', 'tipo' => 'text', 'sensible' => true],
            'marangatu_imputacion_automatica' => ['label' => 'Imputar comprobantes automáticamente', 'tipo' => 'checkbox'],
            'marangatu_obligacion_imputacion' => [
                'label'    => 'Obligación destino al imputar',
                'tipo'     => 'select',
                'opciones' => [
                    'iva_general' => 'IVA General',
                    'irp_rsp'     => 'IRP - RSP',
                    'ire'         => 'IRE',
                    'no_imputar'  => 'No Imputar',
                ],
                'reglas'   => 'permit_empty|in_list[iva_general,irp_rsp,ire,no_imputar]',
            ],
            'ips_rei_pass'   => ['label' => 'Clave IPS REI', 'tipo' => 'text', 'sensible' => true],
            'siara_pass'     => ['label' => 'Clave SIARA', 'tipo' => 'text', 'sensible' => true],
            'hechauka_pass'  => ['label' => 'Clave Hechauka', 'tipo' => 'text', 'sensible' => true],
            'mt_reop_pass'   => ['label' => 'Clave MT REOP', 'tipo' => 'text', 'sensible' => true],
            'seprelad_pass'  => ['label' => 'Clave SEPRELAD', 'tipo' => 'text', 'sensible' => true],
        ];
    }

    /** orden=iva_vto es el default (pedido explícito): al abrir el listado ya se ve ordenado por vencimiento próximo. */
    private const ORDEN_PERMITIDO = ['iva_vto', 'razon_social'];

    public function index()
    {
        $q      = trim((string) $this->request->getGet('q'));
        $estado = (string) $this->request->getGet('estado');
        $orden  = (string) $this->request->getGet('orden');
        $orden  = in_array($orden, self::ORDEN_PERMITIDO, true) ? $orden : 'iva_vto';
        $dir    = strtolower((string) $this->request->getGet('dir')) === 'desc' ? 'desc' : 'asc';

        $modelo = model(Empresa::class);

        if ($orden === 'iva_vto') {
            // Las empresas sin día de vencimiento cargado (iva_vto NULL) van
            // siempre al final, sea cual sea la dirección — si no, ASC las
            // pone primero (NULL ordena antes que cualquier número) y tapa
            // justo las que sí tienen fecha próxima, que es lo que se
            // quiere ver primero.
            $modelo->orderBy('iva_vto IS NULL, iva_vto ' . $dir, '', false);
        } else {
            $modelo->orderBy('razon_social', $dir);
        }

        if ($q !== '') {
            $modelo->groupStart()->like('razon_social', $q)->orLike('ruc', $q)->groupEnd();
        }
        if (in_array($estado, ['activo', 'inactivo'], true)) {
            $modelo->where('estado', $estado);
        }

        $empresas         = $modelo->findAll();
        $periodoAnterior  = date('Y-m', strtotime('first day of last month'));
        $empresasConDj    = $this->empresasConDjPresentada($periodoAnterior);

        foreach ($empresas as &$fila) {
            $fila['dj_mes_anterior_presentada'] = in_array((int) $fila['id'], $empresasConDj, true);
        }

        return view('empresas/index', [
            'titulo'          => 'Empresas',
            'activeNav'       => 'empresas',
            'empresas'        => $empresas,
            'q'               => $q,
            'estado'          => $estado,
            'orden'           => $orden,
            'dir'             => $dir,
            'periodoAnterior' => $periodoAnterior,
        ]);
    }

    /**
     * IDs de empresa que ya tienen una Declaración Jurada (o su
     * Rectificativa — sigue contando como presentada) cargada en
     * Documentos para el período dado. Un solo query para todo el
     * listado, no uno por fila.
     */
    private function empresasConDjPresentada(string $periodo): array
    {
        $tipoIds = model(TipoDocumento::class)->like('nombre', 'Declaración Jurada', 'after')->findColumn('id');

        if (empty($tipoIds)) {
            return [];
        }

        return array_map('intval', model(Documento::class)
            ->whereIn('tipo_documento_id', $tipoIds)
            ->where('periodo', $periodo)
            ->findColumn('empresa_id') ?? []);
    }

    public function nuevo()
    {
        return view('empresas/form', [
            'titulo'        => 'Nueva empresa',
            'activeNav'     => 'empresas',
            'campos'        => $this->camposResueltos(),
            'valores'       => [],
            'accion'        => site_url('empresas'),
            'paleta'        => empresa_paleta(),
            'paletaSidebar' => fondo_sidebar_paleta(),
        ]);
    }

    public function crear()
    {
        if (! $this->validate($this->reglas())) {
            return redirect()->to(site_url('empresas/nuevo'))->withInput()->with('errors', $this->validator->getErrors());
        }

        $id = model(Empresa::class)->insert($this->datosDelFormulario(false), true);

        $this->guardarLogoSiVino((int) $id);
        $this->guardarImagenSidebarSiVino((int) $id);

        return redirect()->to(site_url('empresas'))->with('success', 'Empresa guardada.');
    }

    /** Dashboard de la empresa: a donde se entra desde el listado, con sus datos y acceso a Editar. */
    public function panel($id)
    {
        $fila = $this->modelo()->find($id);

        if (! $fila) {
            throw PageNotFoundException::forPageNotFound();
        }

        $mesActual = date('Y-m');

        return view('empresas/panel', [
            'titulo'          => $fila['razon_social'],
            'activeNav'       => 'panel',
            'empresaActiva'   => $fila,
            'empresa'         => $fila,
            'proximoVtoIva'   => Empresa::proximoVencimientoIva($fila),
            'comprobantesMes' => model(\App\Models\Comprobante::class)->where('empresa_id', $id)->where('periodo', $mesActual)->countAllResults(),
            'cobrosMes'       => (float) (model(\App\Models\Cobro::class)
                ->where('empresa_id', $id)
                ->where('fecha_pago >=', $mesActual . '-01')
                ->where('fecha_pago <', date('Y-m-d', strtotime($mesActual . '-01 +1 month')))
                ->selectSum('monto')
                ->first()['monto'] ?? 0),
            'documentosTotal' => model(\App\Models\Documento::class)->where('empresa_id', $id)->countAllResults(),
        ]);
    }

    /**
     * Arranca la consulta integral a Marangatú ("CONSULTAR MARANGATU": datos
     * básicos, declaraciones, cuenta corriente, timbrados 5 años,
     * certificado de cumplimiento) en el microservicio y devuelve de
     * inmediato un job_id — el frontend hace polling con
     * consultarMarangatuEstado() para ver el progreso real.
     */
    public function consultarMarangatuIniciar($id)
    {
        $fila = $this->modelo()->find($id);

        if (! $fila) {
            throw PageNotFoundException::forPageNotFound();
        }

        $resultado = (new \App\Libraries\Integraciones\MarangatuClient())->iniciarConsultaTodo($fila);

        return $this->response->setJSON($resultado + ['csrf_token' => csrf_hash()]);
    }

    /** Progreso/resultado de un job iniciado con consultarMarangatuIniciar(). */
    public function consultarMarangatuEstado($id, $jobId)
    {
        $fila = $this->modelo()->find($id);

        if (! $fila) {
            throw PageNotFoundException::forPageNotFound();
        }

        $resultado = (new \App\Libraries\Integraciones\MarangatuClient())->obtenerEstadoConsultaTodo($fila, $jobId);

        return $this->response->setJSON($resultado);
    }

    /** Vista final de una consulta integral ya completa (o con error) — ver consultarMarangatuIniciar(). */
    public function consultarMarangatuResultado($id, $jobId)
    {
        $fila = $this->modelo()->find($id);

        if (! $fila) {
            throw PageNotFoundException::forPageNotFound();
        }

        $estado = (new \App\Libraries\Integraciones\MarangatuClient())->obtenerEstadoConsultaTodo($fila, $jobId);

        return view('empresas/consulta_marangatu_resultado', [
            'titulo'        => 'Consulta Marangatú · ' . $fila['razon_social'],
            'activeNav'     => 'panel',
            'empresaActiva' => $fila,
            'empresa'       => $fila,
            'estado'        => $estado,
        ]);
    }

    public function editar($id)
    {
        $fila = $this->modelo()->find($id);

        if (! $fila) {
            throw PageNotFoundException::forPageNotFound();
        }

        return view('empresas/form', [
            'titulo'        => 'Configuración · ' . $fila['razon_social'],
            'activeNav'     => 'config-empresa',
            'empresaActiva' => $fila,
            'campos'        => $this->camposResueltos(),
            'valores'       => $fila,
            'accion'        => site_url('empresas/' . $id),
            'paleta'        => empresa_paleta(),
            'paletaSidebar' => fondo_sidebar_paleta(),
        ]);
    }

    public function actualizar($id)
    {
        $fila = $this->modelo()->find($id);

        if (! $fila) {
            throw PageNotFoundException::forPageNotFound();
        }

        if (! $this->validate($this->reglas())) {
            return redirect()->to(site_url('empresas/' . $id . '/editar'))->withInput()->with('errors', $this->validator->getErrors());
        }

        model(Empresa::class)->update($id, $this->datosDelFormulario(true));

        $this->guardarLogoSiVino((int) $id);
        $this->guardarImagenSidebarSiVino((int) $id);

        if ($this->request->getPost('quitar_imagen_fondo_sidebar')) {
            model(Empresa::class)->skipValidation(true)->update($id, ['imagen_fondo_sidebar' => null]);
        }

        return redirect()->to(site_url('empresas/' . $id . '/editar'))->with('success', 'Empresa actualizada.');
    }

    /** Sirve el logo ya escapado del webroot — mismo patrón que DocumentosController::archivo(). */
    public function logo($id)
    {
        $fila = model(Empresa::class)->find($id);

        if (! $fila || empty($fila['logo_path'])) {
            throw PageNotFoundException::forPageNotFound();
        }

        $ruta = WRITEPATH . 'uploads/empresas_logos/' . $fila['contador_id'] . '/' . $fila['logo_path'];

        if (! is_file($ruta)) {
            throw PageNotFoundException::forPageNotFound();
        }

        return $this->servirArchivoCacheado($ruta, $this->tipoMimeImagen($ruta));
    }

    /** Sirve la imagen de fondo del sidebar de esta empresa — mismo patrón que logo(). */
    public function fondoSidebar($id)
    {
        $fila = model(Empresa::class)->find($id);

        if (! $fila || empty($fila['imagen_fondo_sidebar'])) {
            throw PageNotFoundException::forPageNotFound();
        }

        $ruta = WRITEPATH . 'uploads/empresas_fondos/' . $fila['contador_id'] . '/' . $fila['imagen_fondo_sidebar'];

        if (! is_file($ruta)) {
            throw PageNotFoundException::forPageNotFound();
        }

        return $this->servirArchivoCacheado($ruta, $this->tipoMimeImagen($ruta));
    }

    private function guardarLogoSiVino(int $id): void
    {
        $archivo = $this->request->getFile('logo');

        if (! $archivo || ! $archivo->isValid() || $archivo->hasMoved()) {
            return;
        }

        $contadorId = session()->get('contador_id');
        $carpeta    = WRITEPATH . 'uploads/empresas_logos/' . $contadorId;

        if (! is_dir($carpeta)) {
            mkdir($carpeta, 0755, true);
        }

        $ext    = strtolower($archivo->getClientExtension() ?: $archivo->guessExtension() ?: 'png');
        $nombre = $id . '.' . $ext;

        // El logo solo se pinta como ícono chico (38px en el listado, 32px
        // en el sidebar) — guardar el original tal cual subido hacía que
        // /empresas bajara varios MB por fila (se vio un caso real de
        // 2.2MB para un ícono de 38px). fit() recorta al cuadrado como
        // hace el CSS (background-size:cover), así no se deforma; solo se
        // aplica si el original es más grande que el destino, para no
        // agrandar (y perder calidad de) un logo que ya viene chico.
        $medidas = $ext !== 'svg' ? @getimagesize($archivo->getTempName()) : false;

        if ($medidas && ($medidas[0] > 256 || $medidas[1] > 256)) {
            service('image')->withFile($archivo->getTempName())->fit(256, 256, 'center')->save($carpeta . '/' . $nombre, 82);
            $archivo->delete();
        } else {
            $archivo->move($carpeta, $nombre, true);
        }

        model(Empresa::class)->skipValidation(true)->update($id, ['logo_path' => $nombre]);
    }

    private function guardarImagenSidebarSiVino(int $id): void
    {
        $archivo = $this->request->getFile('imagen_fondo_sidebar');

        if (! $archivo || ! $archivo->isValid() || $archivo->hasMoved()) {
            return;
        }

        $contadorId = session()->get('contador_id');
        $carpeta    = WRITEPATH . 'uploads/empresas_fondos/' . $contadorId;

        if (! is_dir($carpeta)) {
            mkdir($carpeta, 0755, true);
        }

        $ext    = strtolower($archivo->getClientExtension() ?: $archivo->guessExtension() ?: 'jpg');
        $nombre = $id . '.' . $ext;

        // Fondo del sidebar: se ve grande, pero igual no hace falta
        // guardar el original a resolución de cámara — 1600px de ancho
        // alcanza de sobra y evita el mismo problema que el logo. Solo se
        // achica si el original es más ancho, para no agrandar uno chico.
        $medidas = $ext !== 'svg' ? @getimagesize($archivo->getTempName()) : false;

        if ($medidas && $medidas[0] > 1600) {
            service('image')->withFile($archivo->getTempName())->resize(1600, 1600, true, 'width')->save($carpeta . '/' . $nombre, 82);
            $archivo->delete();
        } else {
            $archivo->move($carpeta, $nombre, true);
        }

        model(Empresa::class)->skipValidation(true)->update($id, ['imagen_fondo_sidebar' => $nombre]);
    }
}
