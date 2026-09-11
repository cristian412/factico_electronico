<?php

namespace App\Controllers;

use App\Models\Cliente;
use App\Models\CuentaContable;
use CodeIgniter\Exceptions\PageNotFoundException;

/**
 * Plan de cuentas — anidado bajo un cliente (/clientes/{id}/cuentas),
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

    public function index($clienteId)
    {
        $cliente = $this->clienteOFalla($clienteId);
        $cuentas = model(CuentaContable::class)->paraCliente((int) $clienteId);

        return view('cuentas_contables/index', [
            'titulo'  => 'Plan de cuentas',
            'cliente' => $cliente,
            'cuentas' => $cuentas,
        ]);
    }

    public function cargarPlantilla($clienteId)
    {
        $this->clienteOFalla($clienteId);
        $cantidad = model(CuentaContable::class)->cargarPlantilla((int) $clienteId);

        $mensaje = $cantidad > 0
            ? "Se cargaron {$cantidad} cuentas base. Ajustalas a gusto."
            : 'Este cliente ya tenía cuentas cargadas — no se tocó nada.';

        return redirect()->to(site_url("clientes/{$clienteId}/cuentas"))->with('success', $mensaje);
    }

    public function nuevo($clienteId)
    {
        $cliente = $this->clienteOFalla($clienteId);

        return view('cuentas_contables/form', [
            'titulo'  => 'Nueva cuenta',
            'cliente' => $cliente,
            'campos'  => $this->campos,
            'valores' => [],
            'accion'  => site_url("clientes/{$clienteId}/cuentas"),
        ]);
    }

    public function crear($clienteId)
    {
        $this->clienteOFalla($clienteId);

        if (! $this->validate($this->reglas())) {
            return redirect()->to(site_url("clientes/{$clienteId}/cuentas/nuevo"))->withInput()->with('errors', $this->validator->getErrors());
        }

        $datos               = $this->datosDelFormulario();
        $datos['cliente_id'] = $clienteId;

        if (model(CuentaContable::class)->where('cliente_id', $clienteId)->where('codigo', $datos['codigo'])->first()) {
            return redirect()->to(site_url("clientes/{$clienteId}/cuentas/nuevo"))->withInput()->with('error', 'Ya existe una cuenta con ese código para este cliente.');
        }

        model(CuentaContable::class)->insert($datos);

        return redirect()->to(site_url("clientes/{$clienteId}/cuentas"))->with('success', 'Cuenta creada.');
    }

    public function editar($clienteId, $id)
    {
        $cliente = $this->clienteOFalla($clienteId);
        $cuenta  = model(CuentaContable::class)->where('cliente_id', $clienteId)->find($id);

        if (! $cuenta) {
            throw PageNotFoundException::forPageNotFound();
        }

        return view('cuentas_contables/form', [
            'titulo'  => 'Editar cuenta',
            'cliente' => $cliente,
            'campos'  => $this->campos,
            'valores' => $cuenta,
            'accion'  => site_url("clientes/{$clienteId}/cuentas/{$id}"),
        ]);
    }

    public function actualizar($clienteId, $id)
    {
        $this->clienteOFalla($clienteId);
        $cuenta = model(CuentaContable::class)->where('cliente_id', $clienteId)->find($id);

        if (! $cuenta) {
            throw PageNotFoundException::forPageNotFound();
        }

        if (! $this->validate($this->reglas())) {
            return redirect()->to(site_url("clientes/{$clienteId}/cuentas/{$id}/editar"))->withInput()->with('errors', $this->validator->getErrors());
        }

        $datos = $this->datosDelFormulario();

        $existente = model(CuentaContable::class)->where('cliente_id', $clienteId)->where('codigo', $datos['codigo'])->where('id !=', $id)->first();
        if ($existente) {
            return redirect()->to(site_url("clientes/{$clienteId}/cuentas/{$id}/editar"))->withInput()->with('error', 'Ya existe otra cuenta con ese código para este cliente.');
        }

        model(CuentaContable::class)->update($id, $datos);

        return redirect()->to(site_url("clientes/{$clienteId}/cuentas"))->with('success', 'Cuenta actualizada.');
    }

    public function eliminar($clienteId, $id)
    {
        $this->clienteOFalla($clienteId);
        model(CuentaContable::class)->where('cliente_id', $clienteId)->delete($id);

        return redirect()->to(site_url("clientes/{$clienteId}/cuentas"))->with('success', 'Cuenta eliminada.');
    }

    private function clienteOFalla($clienteId): array
    {
        $cliente = model(Cliente::class)->find($clienteId);

        if (! $cliente) {
            throw PageNotFoundException::forPageNotFound();
        }

        return $cliente;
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
