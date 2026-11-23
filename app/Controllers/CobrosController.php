<?php

namespace App\Controllers;

use App\Controllers\Crud\CrudController;
use App\Libraries\Integraciones\EkuatiaEmisorClient;
use App\Models\Empresa;
use App\Models\Cobro;
use App\Models\FormaPago;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Psr\Log\LoggerInterface;

class CobrosController extends CrudController
{
    protected string $modelClass     = Cobro::class;
    protected string $ruta           = 'cobros';
    protected string $titulo         = 'Cobros';
    protected string $tituloSingular = 'Cobro';

    protected array $columnas = [
        'empresa'    => 'Empresa',
        'monto'      => 'Monto',
        'fecha_pago' => 'Fecha',
        'forma_pago' => 'Forma de pago',
    ];

    /** 'opciones' con closures no puede ser un valor por defecto de propiedad (ver ComprobantesController). */
    public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger)
    {
        parent::initController($request, $response, $logger);

        $this->campos = [
            'empresa_id' => [
                'label'      => 'Empresa',
                'tipo'       => 'select',
                'requerido'  => true,
                'reglas'     => 'required|is_natural_no_zero',
                'perteneceA' => Empresa::class,
                'opciones'   => static fn () => array_column(
                    model(Empresa::class)->orderBy('razon_social')->findAll(),
                    'razon_social',
                    'id'
                ),
            ],
            'monto' => [
                'label'     => 'Monto (Gs.)',
                'tipo'      => 'number',
                'requerido' => true,
                'reglas'    => 'required|is_natural_no_zero',
            ],
            'fecha_pago' => [
                'label'     => 'Fecha de pago',
                'tipo'      => 'date',
                'requerido' => true,
                'reglas'    => 'required|valid_date',
            ],
            'forma_pago_id' => [
                'label'      => 'Forma de pago',
                'tipo'       => 'select',
                'perteneceA' => FormaPago::class,
                'reglas'     => 'permit_empty|is_natural_no_zero',
                'opciones'   => static fn () => model(FormaPago::class)->paraSelect(),
            ],
        ];
    }

    public function index()
    {
        $modelo = model(Cobro::class)->orderBy('fecha_pago', 'DESC');

        if ($empresaId = $this->request->getGet('empresa_id')) {
            $modelo->where('empresa_id', $empresaId);
        }

        $cobros    = $modelo->findAll();
        $empresas  = array_column(model(Empresa::class)->findAll(), 'razon_social', 'id');
        $formas    = model(FormaPago::class)->paraSelect();

        foreach ($cobros as &$fila) {
            $fila['empresa']    = $empresas[$fila['empresa_id']] ?? '?';
            $fila['forma_pago'] = $formas[$fila['forma_pago_id']] ?? '—';
            $fila['monto']      = number_format((float) $fila['monto'], 0, ',', '.') . ' Gs.';
        }

        return view('cobros/index', [
            'titulo'        => $this->titulo,
            'activeNav'     => 'cobros',
            'empresaActiva' => $empresaId ? model(Empresa::class)->find($empresaId) : null,
            'ruta'          => $this->ruta,
            'columnas'      => $this->columnas,
            'filas'         => $cobros,
        ]);
    }

    public function crear()
    {
        if (! $this->validate($this->reglas()) || ! $this->validarPertenencias()) {
            return redirect()->to(site_url($this->ruta . '/nuevo'))->withInput()->with('errors', $this->validator->getErrors());
        }

        $datos               = $this->datosDelFormulario(false);
        $datos['usuario_id'] = session()->get('usuario_id');

        $this->modelo()->insert($datos);

        return redirect()->to(site_url($this->ruta))->with('success', 'Cobro guardado.');
    }

    /**
     * Emite la Factura Electrónica de este cobro vía el servicio externo
     * ekuatia-emisor (login + formulario + firma remota en la DNIT). No es
     * instantáneo — el navegador real del otro lado tarda varios segundos.
     */
    public function emitirFactura($id)
    {
        $volverA = site_url($this->ruta) . ($this->request->getPost('empresa_id') ? '?empresa_id=' . $this->request->getPost('empresa_id') : '');

        $cobro = $this->modelo()->find($id);
        if (! $cobro) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }

        if (! empty($cobro['factura_emitida_en'])) {
            return $this->respuestaEmision($volverA, false, 'Este cobro ya tiene una factura emitida (CDC ' . $cobro['cdc'] . ').', $cobro['cdc']);
        }

        $empresa = model(Empresa::class)->find($cobro['empresa_id']);
        if (! $empresa || empty($empresa['ruc']) || empty($empresa['dv']) || empty($empresa['razon_social'])) {
            return $this->respuestaEmision($volverA, false, 'La empresa de este cobro no tiene RUC, dígito verificador o razón social cargados.');
        }

        $resultado = (new EkuatiaEmisorClient())->emitirFactura([
            'ruc'         => $empresa['ruc'],
            'dv'          => $empresa['dv'],
            'razonSocial' => $empresa['razon_social'],
            'descripcion' => 'Servicios de contabilidad - ' . $this->nombrePeriodo($cobro['fecha_pago']),
            'monto'       => (int) $cobro['monto'],
        ]);

        // emitirFactura() puede tardar varios minutos (login con reintentos +
        // firma remota): confirmado en vivo que en ese lapso MySQL cierra la
        // conexión por inactividad ("MySQL server has gone away") y el
        // guardado de abajo fallaba. reconnect() la vuelve a abrir si hace
        // falta.
        db_connect()->reconnect();

        if ($resultado['ok'] ?? false) {
            $this->modelo()->update($id, [
                'cdc'                => $resultado['cdc'] ?? null,
                'factura_emitida_en' => date('Y-m-d H:i:s'),
                'factura_error'      => null,
            ]);

            return $this->respuestaEmision($volverA, true, 'Factura electrónica emitida. CDC: ' . ($resultado['cdc'] ?? '?'), $resultado['cdc'] ?? null);
        }

        $this->modelo()->update($id, ['factura_error' => $resultado['error'] ?? 'Error desconocido']);

        return $this->respuestaEmision($volverA, false, 'No se pudo emitir la factura: ' . ($resultado['error'] ?? 'error desconocido'));
    }

    /**
     * El botón "Emitir factura" llama a esto por fetch (no un submit normal)
     * para poder mostrar el resultado DENTRO del modal de progreso antes de
     * recargar la lista. Si por algún motivo llega sin ese header (JS
     * deshabilitado), cae al redirect+flash de siempre.
     */
    private function respuestaEmision(string $volverA, bool $ok, string $mensaje, ?string $cdc = null)
    {
        if ($this->request->isAJAX()) {
            return $this->response->setJSON(['ok' => $ok, 'mensaje' => $mensaje, 'cdc' => $cdc, 'volverA' => $volverA]);
        }

        $redirect = redirect()->to($volverA);

        return $ok ? $redirect->with('success', $mensaje) : $redirect->with('errors', ['factura' => $mensaje]);
    }

    /**
     * Paso actual de la emisión en curso (si hay una), consultado por JS
     * mientras el usuario espera en la ventana de progreso.
     */
    public function estadoEmision()
    {
        return $this->response->setJSON((new EkuatiaEmisorClient())->consultarEstado());
    }

    private function nombrePeriodo(string $fechaPago): string
    {
        $meses = ['enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio', 'julio', 'agosto', 'septiembre', 'octubre', 'noviembre', 'diciembre'];
        $fecha = new \DateTime($fechaPago);

        return $meses[(int) $fecha->format('n') - 1] . ' ' . $fecha->format('Y');
    }
}
