<?php

namespace App\Controllers;

use App\Controllers\Crud\CrudController;
use App\Models\CategoriaComprobante;
use App\Models\Empresa;
use App\Models\Comprobante;
use App\Models\FormaPago;
use App\Models\TipoComprobante;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Psr\Log\LoggerInterface;

class ComprobantesController extends CrudController
{
    protected string $modelClass     = Comprobante::class;
    protected string $ruta           = 'comprobantes';
    protected string $titulo         = 'Comprobantes';
    protected string $tituloSingular = 'Comprobante';

    protected array $columnas = [
        'fecha_emision'       => 'Fecha',
        'razon_social'        => 'Contraparte',
        'numero_comprobante'  => 'Comprobante',
        'total'               => 'Total',
        'estado'              => 'Estado',
    ];

    /**
     * $campos usa closures en 'opciones' (para leer catálogos/empresas
     * reales al momento de mostrar el form), y una propiedad de clase no
     * puede inicializarse con una closure — PHP la trata como expresión
     * no-constante. Por eso se arma acá, no como valor por defecto.
     */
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
                // dinámico: solo las empresas del tenant activo (Empresa es TenantModel)
                'opciones'   => static fn () => array_column(
                    model(Empresa::class)->orderBy('razon_social')->findAll(),
                    'razon_social',
                    'id'
                ),
            ],
            'tipo_registro' => [
                'label'     => 'Tipo de registro',
                'tipo'      => 'select',
                'requerido' => true,
                'reglas'    => 'required',
                'opciones'  => ['ventas' => 'Ventas', 'compras' => 'Compras', 'ingresos' => 'Ingresos', 'egresos' => 'Egresos'],
            ],
            'tipo_comprobante_id' => [
                'label'      => 'Tipo de comprobante',
                'tipo'       => 'select',
                'requerido'  => true,
                'reglas'     => 'required|is_natural_no_zero',
                'perteneceA' => TipoComprobante::class,
                'opciones'   => static fn () => model(TipoComprobante::class)->paraSelect(),
            ],
            'razon_social' => [
                'label'     => 'Razón social (contraparte)',
                'tipo'      => 'text',
                'requerido' => true,
                'reglas'    => 'required|max_length[255]',
            ],
            'identificador_tipo' => [
                'label'    => 'Tipo de identificador',
                'tipo'     => 'select',
                'opciones' => ['ruc' => 'RUC', 'cedula' => 'Cédula'],
                'reglas'   => 'required',
            ],
            'identificador' => [
                'label'     => 'RUC / CI (contraparte)',
                'tipo'      => 'text',
                'requerido' => true,
                'reglas'    => 'required|max_length[20]',
            ],
            'fecha_emision' => [
                'label'     => 'Fecha de emisión',
                'tipo'      => 'date',
                'requerido' => true,
                'reglas'    => 'required|valid_date',
            ],
            'timbrado' => [
                'label'  => 'Timbrado',
                'tipo'   => 'text',
                'reglas' => 'permit_empty|max_length[20]',
            ],
            'numero_comprobante' => [
                'label'       => 'Número de comprobante',
                'tipo'        => 'text',
                'placeholder' => '001-001-0001234',
                'reglas'      => 'permit_empty|max_length[30]',
            ],
            'condicion_venta' => [
                'label'    => 'Condición de venta',
                'tipo'     => 'select',
                'opciones' => ['contado' => 'Contado', 'credito' => 'Crédito'],
                'reglas'   => 'required',
            ],
            'medio_generacion' => [
                'label'    => 'Medio de generación',
                'tipo'     => 'select',
                'opciones' => [
                    'autoimpresor' => 'Autoimpresor',
                    'preimpreso'   => 'Preimpreso',
                    'virtual'      => 'Comprobante virtual',
                    'electronico'  => 'Documento electrónico',
                ],
                'reglas' => 'required',
            ],
            'forma_pago_id' => [
                'label'      => 'Forma de pago',
                'tipo'       => 'select',
                'perteneceA' => FormaPago::class,
                'reglas'     => 'permit_empty|is_natural_no_zero',
                'opciones'   => static fn () => model(FormaPago::class)->paraSelect(),
            ],
            'categoria_id' => [
                'label'      => 'Categoría',
                'tipo'       => 'select',
                'perteneceA' => CategoriaComprobante::class,
                'reglas'     => 'permit_empty|is_natural_no_zero',
                'opciones'   => static fn () => model(CategoriaComprobante::class)->paraSelect(),
            ],
            'gravado_10' => ['label' => 'Gravado 10%', 'tipo' => 'number', 'reglas' => 'permit_empty|is_natural'],
            'gravado_5'  => ['label' => 'Gravado 5%', 'tipo' => 'number', 'reglas' => 'permit_empty|is_natural'],
            'exento'     => ['label' => 'Exento', 'tipo' => 'number', 'reglas' => 'permit_empty|is_natural'],
            'afecta_iva' => ['label' => 'Afecta IVA', 'tipo' => 'checkbox'],
            'afecta_ire' => ['label' => 'Afecta IRE', 'tipo' => 'checkbox'],
            'afecta_irp' => ['label' => 'Afecta IRP', 'tipo' => 'checkbox'],
            'moneda_extranjera' => ['label' => 'Moneda extranjera', 'tipo' => 'checkbox'],
            'no_imputa'  => ['label' => 'No imputa', 'tipo' => 'checkbox'],
            'estado' => [
                'label'    => 'Estado',
                'tipo'     => 'select',
                'opciones' => [
                    'cargado'        => 'Cargado',
                    'ilegible'       => 'Ilegible',
                    'ruc_incorrecto' => 'RUC incorrecto',
                    'incompleto'     => 'Incompleto',
                    'duplicado'      => 'Duplicado',
                    'otro_periodo'   => 'Corresponde a otro período',
                ],
                'reglas' => 'required',
            ],
        ];
    }

    public function index()
    {
        $comprobantes = model(Comprobante::class)->orderBy('fecha_emision', 'DESC')->findAll();

        // el listado genérico no sabe resolver "empresa_id -> nombre de la
        // empresa" ni formatear guaraníes, así que se arma la fila a mostrar acá
        $empresas = array_column(model(Empresa::class)->findAll(), 'razon_social', 'id');

        foreach ($comprobantes as &$fila) {
            $fila['razon_social'] = ($empresas[$fila['empresa_id']] ?? '?') . ' — ' . $fila['razon_social'];
            $fila['total']        = number_format((float) $fila['total'], 0, ',', '.') . ' Gs.';
        }

        return view('crud/index', [
            'titulo'   => $this->titulo,
            'ruta'     => $this->ruta,
            'columnas' => $this->columnas,
            'filas'    => $comprobantes,
        ]);
    }

    public function crear()
    {
        if (! $this->validate($this->reglas()) || ! $this->validarPertenencias()) {
            return redirect()->to(site_url($this->ruta . '/nuevo'))->withInput()->with('errors', $this->validator->getErrors());
        }

        $id = model(Comprobante::class)->insert($this->datosDelFormulario(false), true);

        return redirect()->to(site_url($this->ruta))->with('success', $this->generarAsientoYMensaje((int) $id));
    }

    public function actualizar($id)
    {
        $fila = $this->modelo()->find($id);

        if (! $fila) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }

        if (! $this->validate($this->reglas()) || ! $this->validarPertenencias()) {
            return redirect()->to(site_url($this->ruta . '/' . $id . '/editar'))->withInput()->with('errors', $this->validator->getErrors());
        }

        model(Comprobante::class)->update($id, $this->datosDelFormulario(true));

        // ya tenía asiento (de cuando se creó) — no se regenera al editar,
        // eso es un ajuste contable aparte que todavía no existe.
        $mensaje = $fila['asiento_id']
            ? 'Comprobante actualizado.'
            : $this->generarAsientoYMensaje((int) $id, 'Comprobante actualizado');

        return redirect()->to(site_url($this->ruta))->with('success', $mensaje);
    }

    /** Intenta generar el asiento y devuelve el mensaje flash a mostrar, con o sin éxito. */
    private function generarAsientoYMensaje(int $comprobanteId, string $prefijo = 'Comprobante guardado'): string
    {
        $comprobante = model(Comprobante::class)->find($comprobanteId);
        $resultado   = (new \App\Libraries\Contabilidad\AsientoGenerador())->generarDesdeComprobante($comprobante);

        return $resultado['ok']
            ? $prefijo . '. Asiento contable generado.'
            : $prefijo . '. Sin asiento contable: ' . $resultado['motivo'];
    }
}
