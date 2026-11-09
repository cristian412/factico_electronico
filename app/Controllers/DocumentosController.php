<?php

namespace App\Controllers;

use App\Controllers\Crud\CrudController;
use App\Models\Empresa;
use App\Models\Documento;
use App\Models\TipoDocumento;
use App\Models\Usuario;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Psr\Log\LoggerInterface;

class DocumentosController extends CrudController
{
    protected string $modelClass     = Documento::class;
    protected string $ruta           = 'documentos';
    protected string $titulo         = 'Documentos';
    protected string $tituloSingular = 'Documento';

    protected array $columnas = [
        'empresa'      => 'Empresa',
        'tipo'         => 'Tipo',
        'periodo'      => 'Período',
        'usuario'      => 'Cargado por',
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
            'tipo_documento_id' => [
                'label'      => 'Tipo de documento',
                'tipo'       => 'select',
                'requerido'  => true,
                'reglas'     => 'required|is_natural_no_zero',
                'perteneceA' => TipoDocumento::class,
                'opciones'   => static fn () => model(TipoDocumento::class)->paraSelect(),
            ],
            'periodo' => [
                'label'       => 'Período',
                'tipo'        => 'text',
                'placeholder' => '2026-09',
                'requerido'   => true,
                'reglas'      => 'required|regex_match[/^\d{4}-\d{2}$/]',
            ],
            'observacion' => [
                'label'     => 'Observación',
                'tipo'      => 'textarea',
                'requerido' => false,
            ],
        ];
    }

    /**
     * Listado general de Documentos, con filtro por empresa y por tipo.
     * El filtro de tipo es una búsqueda libre por nombre (no un select
     * exacto): pedido explícito de Cristian para que poner "Declaración
     * Jurada" muestre también las Rectificativas (contienen esa frase),
     * y poner "Rectificativa" muestre solo esas.
     */
    public function index()
    {
        $modelo = model(Documento::class)->orderBy('periodo', 'DESC');

        $empresaId = $this->request->getGet('empresa_id');
        if ($empresaId) {
            $modelo->where('empresa_id', $empresaId);
        }

        $tipos = model(TipoDocumento::class)->paraSelect();

        $q = trim((string) $this->request->getGet('q'));
        if ($q !== '') {
            $tipoIdsQueMatchean = array_keys(array_filter(
                $tipos,
                static fn ($nombre) => mb_stripos($nombre, $q) !== false
            ));
            $modelo->whereIn('tipo_documento_id', $tipoIdsQueMatchean ?: [0]);
        }

        $documentos = $modelo->findAll();
        $empresas   = array_column(model(Empresa::class)->findAll(), 'razon_social', 'id');
        $usuarios   = array_column(model(Usuario::class)->findAll(), 'nombre', 'id');

        foreach ($documentos as &$fila) {
            $fila['empresa'] = $empresas[$fila['empresa_id']] ?? '?';
            $fila['tipo']    = $tipos[$fila['tipo_documento_id']] ?? '?';
            $fila['usuario'] = $usuarios[$fila['usuario_id']] ?? '—';
        }

        return view('documentos/index', [
            'titulo'          => $this->titulo,
            'activeNav'       => 'documentos',
            'empresaActiva'   => $empresaId ? model(Empresa::class)->find($empresaId) : null,
            'empresaIdFiltro' => $empresaId,
            'empresas'        => $empresas,
            'q'               => $q,
            'ruta'            => $this->ruta,
            'columnas'        => $this->columnas,
            'filas'           => $documentos,
        ]);
    }

    public function nuevo()
    {
        return view('crud/form', [
            'titulo'    => 'Nuevo documento',
            'activeNav' => $this->ruta,
            'ruta'      => $this->ruta,
            'campos'    => $this->camposResueltos(),
            'valores'   => [],
            'accion'    => site_url($this->ruta),
            'archivo'   => true, // le dice a la vista que agregue el <input type="file">
        ]);
    }

    public function crear()
    {
        $archivoSubido = $this->request->getFile('archivo');
        $archivoOk     = $archivoSubido && $archivoSubido->isValid() && ! $archivoSubido->hasMoved();

        if (! $this->validate($this->reglas()) || ! $this->validarPertenencias()) {
            return redirect()->to(site_url($this->ruta . '/nuevo'))->withInput()->with('errors', $this->validator->getErrors());
        }

        if (! $archivoOk) {
            return redirect()->to(site_url($this->ruta . '/nuevo'))->withInput()->with('error', 'Falta subir el PDF del documento.');
        }

        $datos               = $this->datosDelFormulario(false);
        $datos['usuario_id'] = session()->get('usuario_id');

        $id = model(Documento::class)->insert($datos, true);

        $this->guardarArchivo((int) $id, $archivoSubido);

        return redirect()->to(site_url($this->ruta))->with('success', 'Documento guardado.');
    }

    public function editar($id)
    {
        $fila = $this->modelo()->find($id);

        if (! $fila) {
            throw PageNotFoundException::forPageNotFound();
        }

        return view('crud/form', [
            'titulo'    => 'Editar documento',
            'activeNav' => $this->ruta,
            'ruta'      => $this->ruta,
            'campos'    => $this->camposResueltos(),
            'valores'   => $fila,
            'accion'    => site_url($this->ruta . '/' . $id),
            'archivo'   => true,
        ]);
    }

    public function actualizar($id)
    {
        $fila = $this->modelo()->find($id);

        if (! $fila) {
            throw PageNotFoundException::forPageNotFound();
        }

        if (! $this->validate($this->reglas()) || ! $this->validarPertenencias()) {
            return redirect()->to(site_url($this->ruta . '/' . $id . '/editar'))->withInput()->with('errors', $this->validator->getErrors());
        }

        // a diferencia de crear(), acá NO se pisa usuario_id — "Cargado
        // por" tiene que seguir mostrando quién subió el documento
        // originalmente, no quién lo editó después.
        model(Documento::class)->update($id, $this->datosDelFormulario(true));

        $archivoSubido = $this->request->getFile('archivo');
        if ($archivoSubido && $archivoSubido->isValid() && ! $archivoSubido->hasMoved()) {
            $this->guardarArchivo((int) $id, $archivoSubido);
        }

        return redirect()->to(site_url($this->ruta))->with('success', 'Documento actualizado.');
    }

    /** Sirve el PDF ya escapado del webroot, respetando el scoping de tenant de siempre. */
    public function archivo($id)
    {
        $fila = model(Documento::class)->find($id);

        if (! $fila || empty($fila['archivo'])) {
            throw PageNotFoundException::forPageNotFound();
        }

        $ruta = WRITEPATH . 'uploads/documentos/' . $fila['contador_id'] . '/' . $fila['archivo'];

        if (! is_file($ruta)) {
            throw PageNotFoundException::forPageNotFound();
        }

        return $this->servirArchivoCacheado($ruta, 'application/pdf', $this->nombreArchivoDescarga($fila));
    }

    /**
     * Mismo PDF que archivo(), pero por una ruta pública (sin 'auth' —
     * ver Routes.php) y buscando por hash en vez de id: es el link que
     * se comparte con el contribuyente. Sin TenantContext activo (nadie
     * inició sesión), TenantModel::builder() no filtra por contador_id
     * — está bien: el hash de 128 bits ya es la única credencial que
     * hace falta acá, matchea un solo documento sin importar de qué
     * contador sea.
     */
    public function compartido($hash)
    {
        $fila = model(Documento::class)->where('hash', $hash)->first();

        if (! $fila || empty($fila['archivo'])) {
            throw PageNotFoundException::forPageNotFound();
        }

        $ruta = WRITEPATH . 'uploads/documentos/' . $fila['contador_id'] . '/' . $fila['archivo'];

        if (! is_file($ruta)) {
            throw PageNotFoundException::forPageNotFound();
        }

        return $this->servirArchivoCacheado($ruta, 'application/pdf', $this->nombreArchivoDescarga($fila));
    }

    /** RUC-NOMBRE-PERIODOFISCAL-TIPODOCUMENTO.pdf — pedido explícito de Cristian. */
    private function nombreArchivoDescarga(array $documento): string
    {
        $empresa = model(Empresa::class)->find($documento['empresa_id']);
        $tipo    = model(TipoDocumento::class)->find($documento['tipo_documento_id']);

        $ruc = $empresa ? $empresa['ruc'] . ($empresa['dv'] ?: '') : '';

        return implode('-', [
            slug_archivo($ruc ?: 'SIN-RUC'),
            slug_archivo($empresa['razon_social'] ?? 'SIN-EMPRESA'),
            $documento['periodo'],
            slug_archivo($tipo['nombre'] ?? 'DOCUMENTO'),
        ]) . '.pdf';
    }

    private function guardarArchivo(int $id, $archivoSubido): void
    {
        $contadorId = session()->get('contador_id');
        $carpeta    = WRITEPATH . 'uploads/documentos/' . $contadorId;

        if (! is_dir($carpeta)) {
            mkdir($carpeta, 0755, true);
        }

        $nombre = $id . '.pdf';
        $archivoSubido->move($carpeta, $nombre, true);

        model(Documento::class)->skipValidation(true)->update($id, ['archivo' => $nombre]);
    }
}
