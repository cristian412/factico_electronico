<?php

namespace App\Controllers;

use App\Controllers\Crud\CrudController;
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

        return view('crud/index', [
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
}
