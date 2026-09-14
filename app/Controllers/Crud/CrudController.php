<?php

namespace App\Controllers\Crud;

use App\Controllers\BaseController;
use CodeIgniter\Exceptions\PageNotFoundException;

/**
 * Motor de CRUD por configuración: declarás `$modelClass`, `$ruta`,
 * `$titulo` y `$campos` en el controller hijo, y index/nuevo/crear/
 * editar/actualizar/eliminar salen solos. Es el reemplazo de
 * `Request_model::form()/grid()/update()` + `showhtml_helper.php` de
 * CI3 — misma idea (ahorrar el HTML+SQL repetitivo de cada módulo),
 * pero corriendo sobre modelos reales (con su scoping de tenant,
 * validación y casteo propios) en vez de SQL armado a mano.
 *
 * Un controller hijo típico:
 *
 *   class EmpresasController extends CrudController
 *   {
 *       protected string $modelClass = Empresa::class;
 *       protected string $ruta       = 'empresas';
 *       protected string $titulo     = 'Empresas';
 *       protected array $campos = [
 *           'razon_social' => ['label' => 'Razón social', 'tipo' => 'text', 'requerido' => true, 'reglas' => 'required|max_length[150]'],
 *           'estado'       => ['label' => 'Estado', 'tipo' => 'select', 'opciones' => ['activo' => 'Activo', 'inactivo' => 'Inactivo']],
 *       ];
 *   }
 */
abstract class CrudController extends BaseController
{
    use ManejaCamposTrait;

    protected string $modelClass;
    protected string $ruta;
    protected string $titulo;
    protected string $tituloSingular = '';

    /** @var array<string, array<string, mixed>> */
    protected array $campos = [];

    /** @var array<string, string> columna => label; si queda vacío, se arma de $campos */
    protected array $columnas = [];

    protected function modelo()
    {
        return model($this->modelClass);
    }

    public function index()
    {
        $filas = $this->modelo()->orderBy('id', 'DESC')->findAll();

        return view('crud/index', [
            'titulo'    => $this->titulo,
            'activeNav' => $this->ruta,
            'ruta'      => $this->ruta,
            'columnas'  => $this->columnas ?: $this->columnasPorDefecto(),
            'filas'     => $filas,
        ]);
    }

    public function nuevo()
    {
        return view('crud/form', [
            'titulo'    => 'Nuevo ' . $this->tituloSingular(),
            'activeNav' => $this->ruta,
            'ruta'      => $this->ruta,
            'campos'    => $this->camposResueltos(),
            'valores'   => [],
            'accion'    => site_url($this->ruta),
        ]);
    }

    public function crear()
    {
        if (! $this->validate($this->reglas()) || ! $this->validarPertenencias()) {
            return redirect()->to(site_url($this->ruta . '/nuevo'))->withInput()->with('errors', $this->validator->getErrors());
        }

        $this->modelo()->insert($this->datosDelFormulario(false));

        return redirect()->to(site_url($this->ruta))->with('success', $this->tituloSingular() . ' guardado.');
    }

    public function editar($id)
    {
        $fila = $this->modelo()->find($id);

        if (! $fila) {
            throw PageNotFoundException::forPageNotFound();
        }

        return view('crud/form', [
            'titulo'    => 'Editar ' . $this->tituloSingular(),
            'activeNav' => $this->ruta,
            'ruta'      => $this->ruta,
            'campos'    => $this->camposResueltos(),
            'valores'   => $fila,
            'accion'    => site_url($this->ruta . '/' . $id),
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

        $this->modelo()->update($id, $this->datosDelFormulario(true));

        return redirect()->to(site_url($this->ruta))->with('success', $this->tituloSingular() . ' actualizado.');
    }

    public function eliminar($id)
    {
        $this->modelo()->delete($id);

        return redirect()->to(site_url($this->ruta))->with('success', $this->tituloSingular() . ' eliminado.');
    }

    private function tituloSingular(): string
    {
        return $this->tituloSingular ?: rtrim($this->titulo, 's');
    }

    protected function columnasPorDefecto(): array
    {
        $columnas = [];

        foreach ($this->campos as $nombre => $def) {
            if (($def['tipo'] ?? 'text') !== 'password' && empty($def['sensible'])) {
                $columnas[$nombre] = $def['label'] ?? ucfirst($nombre);
            }
        }

        return $columnas;
    }
}
