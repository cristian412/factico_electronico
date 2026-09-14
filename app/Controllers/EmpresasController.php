<?php

namespace App\Controllers;

use App\Controllers\Crud\CrudController;
use App\Models\CuentaContable;
use App\Models\Empresa;
use App\Models\FormaPago;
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
            // Defaults para la pantalla de carga de comprobantes (comprobantes/nuevo)
            // — Cristian pidió que estos 5 checkboxes ya no se toquen a mano en
            // cada comprobante, sino que salgan predefinidos de acá.
            'default_afecta_iva'        => ['label' => 'Afecta IVA (default)', 'tipo' => 'checkbox'],
            'default_afecta_ire'        => ['label' => 'Afecta IRE (default)', 'tipo' => 'checkbox'],
            'default_afecta_irp'        => ['label' => 'Afecta IRP (default)', 'tipo' => 'checkbox'],
            'default_moneda_extranjera' => ['label' => 'Moneda extranjera (default)', 'tipo' => 'checkbox'],
            'default_no_imputa'         => ['label' => 'No imputa (default)', 'tipo' => 'checkbox'],
            // Forma de pago y cuentas de imputación por balde — mismo
            // criterio: se predefinen acá, se pueden ajustar comprobante
            // por comprobante igual. Las 'opciones' quedan vacías: esta
            // vista es 100% hecha a mano (no usa scaffold_campos), las
            // reales se resuelven y pasan aparte en editar() — acá solo
            // hace falta 'perteneceA' para que la validación del guardado
            // ande (ManejaCamposTrait).
            'default_forma_pago_id'     => ['label' => 'Forma de pago (default)', 'tipo' => 'select', 'perteneceA' => FormaPago::class, 'reglas' => 'permit_empty|is_natural_no_zero'],
            'default_cuenta_grav_10_id' => ['label' => 'Cuenta gravado 10% (default)', 'tipo' => 'select', 'perteneceA' => CuentaContable::class, 'reglas' => 'permit_empty|is_natural_no_zero'],
            'default_cuenta_grav_5_id'  => ['label' => 'Cuenta gravado 5% (default)', 'tipo' => 'select', 'perteneceA' => CuentaContable::class, 'reglas' => 'permit_empty|is_natural_no_zero'],
            'default_cuenta_exenta_id'  => ['label' => 'Cuenta exento (default)', 'tipo' => 'select', 'perteneceA' => CuentaContable::class, 'reglas' => 'permit_empty|is_natural_no_zero'],
            // Formato hex genérico, no restringido a la paleta curada: la
            // paleta sigue siendo el acceso rápido recomendado en el form,
            // pero ahora también se puede elegir cualquier color con el
            // selector nativo (pedido explícito: "color picker libre").
            'color'                  => ['label' => 'Color primario', 'tipo' => 'hidden', 'reglas' => 'permit_empty|regex_match[/^#[0-9a-fA-F]{6}$/]'],
            'color_secundario'       => ['label' => 'Color secundario', 'tipo' => 'hidden', 'reglas' => 'permit_empty|regex_match[/^#[0-9a-fA-F]{6}$/]'],
            'color_fondo_sidebar'    => ['label' => 'Fondo del sidebar', 'tipo' => 'hidden', 'reglas' => 'permit_empty|regex_match[/^#[0-9a-fA-F]{6}$/]'],
            'opacidad_fondo_sidebar' => ['label' => 'Opacidad del fondo', 'tipo' => 'hidden', 'reglas' => 'permit_empty|is_natural|less_than_equal_to[100]'],
            'marangatu_pass' => ['label' => 'Clave Marangatú', 'tipo' => 'text', 'sensible' => true],
            'ips_rei_pass'   => ['label' => 'Clave IPS REI', 'tipo' => 'text', 'sensible' => true],
            'siara_pass'     => ['label' => 'Clave SIARA', 'tipo' => 'text', 'sensible' => true],
            'hechauka_pass'  => ['label' => 'Clave Hechauka', 'tipo' => 'text', 'sensible' => true],
            'mt_reop_pass'   => ['label' => 'Clave MT REOP', 'tipo' => 'text', 'sensible' => true],
            'seprelad_pass'  => ['label' => 'Clave SEPRELAD', 'tipo' => 'text', 'sensible' => true],
        ];
    }

    public function index()
    {
        $q      = trim((string) $this->request->getGet('q'));
        $estado = (string) $this->request->getGet('estado');

        $modelo = model(Empresa::class)->orderBy('razon_social');

        if ($q !== '') {
            $modelo->groupStart()->like('razon_social', $q)->orLike('ruc', $q)->groupEnd();
        }
        if (in_array($estado, ['activo', 'inactivo'], true)) {
            $modelo->where('estado', $estado);
        }

        return view('empresas/index', [
            'titulo'    => 'Empresas',
            'activeNav' => 'empresas',
            'empresas'  => $modelo->findAll(),
            'q'         => $q,
            'estado'    => $estado,
        ]);
    }

    public function nuevo()
    {
        return view('empresas/form', [
            'titulo'           => 'Nueva empresa',
            'activeNav'        => 'empresas',
            'campos'           => $this->camposResueltos(),
            'valores'          => [],
            'accion'           => site_url('empresas'),
            'paleta'           => empresa_paleta(),
            'paletaSidebar'    => fondo_sidebar_paleta(),
            'formasPago'       => model(FormaPago::class)->paraSelect(),
            // sin plan de cuentas todavía (recién se carga después de
            // crear la empresa) — la vista oculta esa parte si viene vacío.
            'cuentasContables' => [],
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

    public function editar($id)
    {
        $fila = $this->modelo()->find($id);

        if (! $fila) {
            throw PageNotFoundException::forPageNotFound();
        }

        return view('empresas/form', [
            'titulo'              => 'Configuración · ' . $fila['razon_social'],
            'activeNav'           => 'config-empresa',
            'empresaActiva'       => $fila,
            'campos'              => $this->camposResueltos(),
            'valores'             => $fila,
            'accion'              => site_url('empresas/' . $id),
            'paleta'              => empresa_paleta(),
            'paletaSidebar'       => fondo_sidebar_paleta(),
            // hecho a mano acá (no vía 'opciones' de $campos) porque
            // empresas/form.php es una vista custom, no scaffold_campos —
            // y solo tiene sentido con un id de empresa ya conocido (el
            // plan de cuentas es por empresa; nuevo() no tiene uno todavía).
            'formasPago'          => model(FormaPago::class)->paraSelect(),
            'cuentasContables'    => model(CuentaContable::class)->paraSelect((int) $id),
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

        $tipo = match (pathinfo($ruta, PATHINFO_EXTENSION)) {
            'svg'   => 'image/svg+xml',
            'png'   => 'image/png',
            'webp'  => 'image/webp',
            default => 'image/jpeg',
        };

        return $this->response->setContentType($tipo)->setBody(file_get_contents($ruta));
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

        $tipo = match (pathinfo($ruta, PATHINFO_EXTENSION)) {
            'svg'   => 'image/svg+xml',
            'png'   => 'image/png',
            'webp'  => 'image/webp',
            default => 'image/jpeg',
        };

        return $this->response->setContentType($tipo)->setBody(file_get_contents($ruta));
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
        $archivo->move($carpeta, $nombre, true);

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
        $archivo->move($carpeta, $nombre, true);

        model(Empresa::class)->skipValidation(true)->update($id, ['imagen_fondo_sidebar' => $nombre]);
    }
}
