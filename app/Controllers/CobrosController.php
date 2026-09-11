<?php

namespace App\Controllers;

use App\Controllers\Crud\CrudController;
use App\Models\Cliente;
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
        'cliente'    => 'Cliente',
        'monto'      => 'Monto',
        'fecha_pago' => 'Fecha',
        'forma_pago' => 'Forma de pago',
    ];

    /** 'opciones' con closures no puede ser un valor por defecto de propiedad (ver ComprobantesController). */
    public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger)
    {
        parent::initController($request, $response, $logger);

        $this->campos = [
            'cliente_id' => [
                'label'      => 'Cliente',
                'tipo'       => 'select',
                'requerido'  => true,
                'reglas'     => 'required|is_natural_no_zero',
                'perteneceA' => Cliente::class,
                'opciones'   => static fn () => array_column(
                    model(Cliente::class)->orderBy('razon_social')->findAll(),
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
        $cobros    = model(Cobro::class)->orderBy('fecha_pago', 'DESC')->findAll();
        $clientes  = array_column(model(Cliente::class)->findAll(), 'razon_social', 'id');
        $formas    = model(FormaPago::class)->paraSelect();

        foreach ($cobros as &$fila) {
            $fila['cliente']    = $clientes[$fila['cliente_id']] ?? '?';
            $fila['forma_pago'] = $formas[$fila['forma_pago_id']] ?? '—';
            $fila['monto']      = number_format((float) $fila['monto'], 0, ',', '.') . ' Gs.';
        }

        return view('crud/index', [
            'titulo'   => $this->titulo,
            'ruta'     => $this->ruta,
            'columnas' => $this->columnas,
            'filas'    => $cobros,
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
