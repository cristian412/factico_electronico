<?php

namespace App\Controllers;

use App\Libraries\CuentasContables\ImportadorPlanCuentas;
use App\Models\CuentaContable;
use App\Models\Empresa;
use CodeIgniter\Exceptions\PageNotFoundException;

/**
 * Plan de cuentas — anidado bajo una empresa (/empresas/{id}/cuentas),
 * no un CRUD plano, así que no extiende CrudController. Reusa
 * scaffold_campos()/scaffold_form() igual que el resto.
 */
class CuentaContableController extends BaseController
{
    private array $campos = [
        'codigo' => [
            'label'       => 'Código',
            'tipo'        => 'text',
            'placeholder' => 'ej. 01.01.01.02',
            'requerido'   => true,
            'reglas'      => 'required|max_length[20]|regex_match[/^[0-9]+(\.[0-9]+)*$/]',
        ],
        'nombre' => [
            'label'     => 'Nombre',
            'tipo'      => 'text',
            'requerido' => true,
            'reglas'    => 'required|max_length[150]',
        ],
        'naturaleza' => [
            'label'     => 'Naturaleza',
            'tipo'      => 'select',
            'opciones'  => ['deudora' => 'Deudora', 'acreedora' => 'Acreedora'],
            'requerido' => true,
            'reglas'    => 'required',
        ],
        'asignable' => [
            'label' => 'Asignable (recibe imputaciones directas)',
            'tipo'  => 'checkbox',
        ],
        'moneda_extranjera' => [
            'label' => 'Moneda extranjera',
            'tipo'  => 'checkbox',
        ],
        'usa_centro_costo' => [
            'label' => 'Usa centro de costo',
            'tipo'  => 'checkbox',
        ],
        'cuenta_set' => [
            'label'       => 'Cuenta SET (Res. 49)',
            'tipo'        => 'text',
            'placeholder' => '1 01 01 01',
            'reglas'      => 'permit_empty|max_length[20]',
        ],
    ];

    public function index($empresaId)
    {
        $empresa = $this->empresaOFalla($empresaId);
        $cuentas = model(CuentaContable::class)->paraEmpresa((int) $empresaId);

        return view('cuentas_contables/index', [
            'titulo'        => 'Plan de cuentas',
            'activeNav'     => 'cuentas',
            'empresa'       => $empresa,
            'empresaActiva' => $empresa,
            'cuentas'       => $cuentas,
        ]);
    }

    public function cargarPlantilla($empresaId)
    {
        $this->empresaOFalla($empresaId);
        $cantidad = model(CuentaContable::class)->cargarPlantilla((int) $empresaId);

        $mensaje = $cantidad > 0
            ? "Se cargaron {$cantidad} cuentas base. Ajustalas a gusto."
            : 'Esta empresa ya tenía cuentas cargadas — no se tocó nada.';

        return redirect()->to(site_url("empresas/{$empresaId}/cuentas"))->with('success', $mensaje);
    }

    /** Pantalla con las instrucciones de formato + el form de subida. */
    public function importar($empresaId)
    {
        $empresa = $this->empresaOFalla($empresaId);

        return view('cuentas_contables/importar', [
            'titulo'        => 'Importar plan de cuentas',
            'activeNav'     => 'cuentas',
            'empresa'       => $empresa,
            'empresaActiva' => $empresa,
        ]);
    }

    /** Descarga un .csv de ejemplo con el formato exacto que espera el importador. */
    public function plantillaCsv($empresaId)
    {
        $this->empresaOFalla($empresaId);

        $filas = [
            ['codigo', 'nombre', 'naturaleza', 'asignable'],
            ['01', 'ACTIVO', 'deudora', 'NO'],
            ['01.01', 'Caja', 'deudora', 'SI'],
            ['01.02', 'Bancos', 'deudora', 'SI'],
            ['02', 'PASIVO', 'acreedora', 'NO'],
            ['02.01', 'Proveedores', 'acreedora', 'SI'],
        ];

        $salida = fopen('php://temp', 'w+');
        foreach ($filas as $fila) {
            fputcsv($salida, $fila, ';');
        }
        rewind($salida);
        $csv = stream_get_contents($salida);
        fclose($salida);

        return $this->response
            ->setHeader('Content-Type', 'text/csv; charset=UTF-8')
            ->setHeader('Content-Disposition', 'attachment; filename="plan-de-cuentas-ejemplo.csv"')
            ->setBody("\xEF\xBB\xBF" . $csv);
    }

    /** Sube el archivo, hace el precálculo y lo guarda en sesión — todavía no toca la base. */
    public function analizarImportacion($empresaId)
    {
        $empresa = $this->empresaOFalla($empresaId);
        $archivo = $this->request->getFile('archivo');

        if (! $archivo || ! $archivo->isValid()) {
            return redirect()->to(site_url("empresas/{$empresaId}/cuentas/importar"))->with('error', 'Subí un archivo .csv o .xlsx.');
        }

        $extension = strtolower($archivo->getClientExtension());
        if (! in_array($extension, ['csv', 'txt', 'xlsx', 'xls'], true)) {
            return redirect()->to(site_url("empresas/{$empresaId}/cuentas/importar"))->with('error', 'Formato no soportado — subí un .csv o .xlsx.');
        }

        $carpetaTmp = WRITEPATH . 'uploads/cuentas_contables/tmp';
        if (! is_dir($carpetaTmp)) {
            mkdir($carpetaTmp, 0755, true);
        }
        $nombreTmp = bin2hex(random_bytes(8)) . '.' . $extension;
        $archivo->move($carpetaTmp, $nombreTmp);
        $rutaTmp = $carpetaTmp . '/' . $nombreTmp;

        try {
            $analisis = (new ImportadorPlanCuentas())->analizar($rutaTmp, (int) $empresaId);
        } catch (\Throwable $e) {
            @unlink($rutaTmp);
            log_message('error', 'CuentaContableController::analizarImportacion() ' . $e->getMessage());

            return redirect()->to(site_url("empresas/{$empresaId}/cuentas/importar"))->with('error', 'No se pudo leer el archivo: ' . $e->getMessage());
        }

        @unlink($rutaTmp);

        session()->set('importacion_cuentas_' . $empresaId, [
            'archivo_nombre' => $archivo->getClientName(),
            'analisis'       => $analisis,
        ]);

        return redirect()->to(site_url("empresas/{$empresaId}/cuentas/importar/vista-previa"));
    }

    /** Muestra el precálculo guardado en sesión por analizarImportacion() — nada se importa todavía. */
    public function vistaPreviaImportacion($empresaId)
    {
        $empresa = $this->empresaOFalla($empresaId);
        $estado  = session('importacion_cuentas_' . $empresaId);

        if (! $estado) {
            return redirect()->to(site_url("empresas/{$empresaId}/cuentas/importar"))->with('error', 'Subí el archivo de nuevo — la vista previa expiró.');
        }

        return view('cuentas_contables/importar_preview', [
            'titulo'        => 'Vista previa de la importación',
            'activeNav'     => 'cuentas',
            'empresa'       => $empresa,
            'empresaActiva' => $empresa,
            'archivoNombre' => $estado['archivo_nombre'],
            'analisis'      => $estado['analisis'],
        ]);
    }

    /** Confirma la importación guardada en sesión — acá recién se escribe en la base. */
    public function confirmarImportacion($empresaId)
    {
        $this->empresaOFalla($empresaId);
        $estado = session('importacion_cuentas_' . $empresaId);

        if (! $estado) {
            return redirect()->to(site_url("empresas/{$empresaId}/cuentas/importar"))->with('error', 'Subí el archivo de nuevo — la vista previa expiró.');
        }

        if ($estado['analisis']['errores'] > 0) {
            return redirect()->to(site_url("empresas/{$empresaId}/cuentas/importar/vista-previa"))->with('error', 'El archivo todavía tiene filas con error — corregilas y volvé a subirlo.');
        }

        $reemplazar = (bool) $this->request->getPost('reemplazar');
        if ($estado['analisis']['empresa_tiene_cuentas'] && ! $reemplazar) {
            return redirect()->to(site_url("empresas/{$empresaId}/cuentas/importar/vista-previa"))->with('error', 'Esta empresa ya tiene un plan de cuentas cargado — marcá "reemplazar" para continuar.');
        }

        $cantidad = (new ImportadorPlanCuentas())->importar($estado['analisis']['filas'], (int) $empresaId, $reemplazar);
        session()->remove('importacion_cuentas_' . $empresaId);

        return redirect()->to(site_url("empresas/{$empresaId}/cuentas"))->with('success', "Se importaron {$cantidad} cuentas.");
    }

    public function nuevo($empresaId)
    {
        $empresa = $this->empresaOFalla($empresaId);

        return view('cuentas_contables/form', [
            'titulo'        => 'Nueva cuenta',
            'activeNav'     => 'cuentas',
            'empresa'       => $empresa,
            'empresaActiva' => $empresa,
            'campos'        => $this->campos,
            'valores'       => [],
            'accion'        => site_url("empresas/{$empresaId}/cuentas"),
        ]);
    }

    public function crear($empresaId)
    {
        $this->empresaOFalla($empresaId);

        if (! $this->validate($this->reglas())) {
            return redirect()->to(site_url("empresas/{$empresaId}/cuentas/nuevo"))->withInput()->with('errors', $this->validator->getErrors());
        }

        $datos               = $this->datosDelFormulario();
        $datos['empresa_id'] = $empresaId;

        if (model(CuentaContable::class)->where('empresa_id', $empresaId)->where('codigo', $datos['codigo'])->first()) {
            return redirect()->to(site_url("empresas/{$empresaId}/cuentas/nuevo"))->withInput()->with('error', 'Ya existe una cuenta con ese código para esta empresa.');
        }

        model(CuentaContable::class)->insert($datos);

        return redirect()->to(site_url("empresas/{$empresaId}/cuentas"))->with('success', 'Cuenta creada.');
    }

    public function editar($empresaId, $id)
    {
        $empresa = $this->empresaOFalla($empresaId);
        $cuenta  = model(CuentaContable::class)->where('empresa_id', $empresaId)->find($id);

        if (! $cuenta) {
            throw PageNotFoundException::forPageNotFound();
        }

        return view('cuentas_contables/form', [
            'titulo'        => 'Editar cuenta',
            'activeNav'     => 'cuentas',
            'empresa'       => $empresa,
            'empresaActiva' => $empresa,
            'campos'        => $this->campos,
            'valores'       => $cuenta,
            'accion'        => site_url("empresas/{$empresaId}/cuentas/{$id}"),
        ]);
    }

    public function actualizar($empresaId, $id)
    {
        $this->empresaOFalla($empresaId);
        $cuenta = model(CuentaContable::class)->where('empresa_id', $empresaId)->find($id);

        if (! $cuenta) {
            throw PageNotFoundException::forPageNotFound();
        }

        if (! $this->validate($this->reglas())) {
            return redirect()->to(site_url("empresas/{$empresaId}/cuentas/{$id}/editar"))->withInput()->with('errors', $this->validator->getErrors());
        }

        $datos = $this->datosDelFormulario();

        $existente = model(CuentaContable::class)->where('empresa_id', $empresaId)->where('codigo', $datos['codigo'])->where('id !=', $id)->first();
        if ($existente) {
            return redirect()->to(site_url("empresas/{$empresaId}/cuentas/{$id}/editar"))->withInput()->with('error', 'Ya existe otra cuenta con ese código para esta empresa.');
        }

        model(CuentaContable::class)->update($id, $datos);

        return redirect()->to(site_url("empresas/{$empresaId}/cuentas"))->with('success', 'Cuenta actualizada.');
    }

    public function eliminar($empresaId, $id)
    {
        $this->empresaOFalla($empresaId);
        model(CuentaContable::class)->where('empresa_id', $empresaId)->delete($id);

        return redirect()->to(site_url("empresas/{$empresaId}/cuentas"))->with('success', 'Cuenta eliminada.');
    }

    /**
     * Vacía el plan de cuentas completo de la empresa (baja lógica, igual
     * que el resto del sistema) para volver a cargarlo desde cero —
     * plantilla base o importación propia. Pensado para el arranque de
     * un nuevo período cuando el plan cargado quedó mal.
     */
    public function vaciar($empresaId)
    {
        $this->empresaOFalla($empresaId);
        model(CuentaContable::class)->where('empresa_id', $empresaId)->delete();

        return redirect()->to(site_url("empresas/{$empresaId}/cuentas"))->with('success', 'Se vació el plan de cuentas. Ya podés cargar uno nuevo.');
    }

    private function empresaOFalla($empresaId): array
    {
        $empresa = model(Empresa::class)->find($empresaId);

        if (! $empresa) {
            throw PageNotFoundException::forPageNotFound();
        }

        return $empresa;
    }

    private function datosDelFormulario(): array
    {
        $datos = [];

        foreach ($this->campos as $nombre => $def) {
            $datos[$nombre] = ($def['tipo'] ?? 'text') === 'checkbox'
                ? ($this->request->getPost($nombre) ? 1 : 0)
                : $this->request->getPost($nombre);
        }

        return $datos;
    }

    private function reglas(): array
    {
        $reglas = [];

        foreach ($this->campos as $nombre => $def) {
            if (! empty($def['reglas'])) {
                $reglas[$nombre] = $def['reglas'];
            }
        }

        return $reglas;
    }
}
