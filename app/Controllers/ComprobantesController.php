<?php

namespace App\Controllers;

use App\Controllers\Crud\CrudController;
use App\Libraries\Comprobantes\CamposComprobante;
use App\Models\Asiento;
use App\Models\Empresa;
use App\Models\Comprobante;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Psr\Log\LoggerInterface;

/**
 * Listado + baja de comprobantes. El alta/edición con foto, OCR y
 * validación SET vive en CargaComprobantesController (ver su docblock):
 * `nuevo`/`crear`/`editar`/`actualizar` de comprobantes están ruteados
 * ahí, no acá (ver app/Config/Routes.php) — este controller sigue
 * extendiendo CrudController solo por index()/eliminar() y por el
 * helper de listado (`scaffold_tabla`, etc.), no porque el CRUD
 * genérico de nuevo/editar siga usándose para comprobantes.
 */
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

    /** Los campos siguen definidos acá porque CrudController los usa para armar columnas por defecto y validarPertenencias() — ver CamposComprobante para la fuente real, compartida con CargaComprobantesController. */
    public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger)
    {
        parent::initController($request, $response, $logger);

        $this->campos = CamposComprobante::definicion();
    }

    public function index()
    {
        $modelo = model(Comprobante::class)->orderBy('fecha_emision', 'DESC');

        // llega desde el link "Comprobantes" del sidebar cuando hay una
        // empresa activa (ver layout/shell) — filtra el listado a esa empresa
        if ($empresaId = $this->request->getGet('empresa_id')) {
            $modelo->where('empresa_id', $empresaId);
        }

        [$comprobantes, $totalPaginas, $pagina, $total] = $this->paginar($modelo);

        // el listado genérico no sabe resolver "empresa_id -> nombre de la
        // empresa" ni formatear guaraníes, así que se arma la fila a mostrar acá
        $empresas = array_column(model(Empresa::class)->findAll(), 'razon_social', 'id');

        foreach ($comprobantes as &$fila) {
            $fila['razon_social'] = ($empresas[$fila['empresa_id']] ?? '?') . ' — ' . $fila['razon_social'];
            $fila['total']        = number_format((float) $fila['total'], 0, ',', '.') . ' Gs.';
        }

        return view('crud/index', [
            'titulo'        => $this->titulo,
            'activeNav'     => 'comprobantes',
            'empresaActiva' => $empresaId ? model(Empresa::class)->find($empresaId) : null,
            'ruta'          => $this->ruta,
            'columnas'      => $this->columnas,
            'filas'         => $comprobantes,
            'pagina'        => $pagina,
            'totalPaginas'  => $totalPaginas,
            'total'         => $total,
            'botonNuevo'    => 'Cargar comprobante',
            // comprobantes/nuevo ahora exige empresa_id (ver CargaComprobantesController::nuevo) —
            // sin esto, "Cargar comprobante" tirado desde un listado sin filtro rompía con 404.
            'botonNuevoUrl' => $empresaId ? site_url($this->ruta . '/nuevo?empresa_id=' . $empresaId) : null,
        ]);
    }

    /**
     * "Anular Factura" de Starsoft — a diferencia de eliminar() (heredado
     * de CrudController, borra el comprobante en sí), esto deja el
     * comprobante como está pero revierte su asiento: lo soft-elimina
     * (Asiento ya usa useSoftDeletes, y los 4 reportes de
     * LibrosContablesController ya filtran deleted_at IS NULL — no hace
     * falta tocar nada ahí) y marca estado=anulado para que no se
     * regenere solo la próxima vez que se edite y guarde el comprobante.
     */
    public function anular($id)
    {
        $fila = model(Comprobante::class)->find($id);

        if (! $fila) {
            throw PageNotFoundException::forPageNotFound();
        }

        if ($fila['estado'] === 'anulado') {
            return redirect()->back()->with('error', 'Ese comprobante ya está anulado.');
        }

        if ($fila['asiento_id']) {
            model(Asiento::class)->delete($fila['asiento_id']);
        }

        model(Comprobante::class)->skipValidation(true)->update($id, ['estado' => 'anulado', 'asiento_id' => null]);

        return redirect()->back()->with('success', 'Comprobante anulado' . ($fila['asiento_id'] ? ' y su asiento contable revertido.' : '.'));
    }
}
