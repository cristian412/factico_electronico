<?php

namespace App\Controllers;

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
            'placeholder' => 'ej. 11111',
            'requerido'   => true,
            'reglas'      => 'required|max_length[10]|regex_match[/^[0-9]+$/]',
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
