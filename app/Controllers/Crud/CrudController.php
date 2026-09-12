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
            'titulo'   => $this->titulo,
            'ruta'     => $this->ruta,
            'columnas' => $this->columnas ?: $this->columnasPorDefecto(),
            'filas'    => $filas,
        ]);
    }

    public function nuevo()
    {
        return view('crud/form', [
            'titulo'  => 'Nuevo ' . $this->tituloSingular(),
            'ruta'    => $this->ruta,
            'campos'  => $this->camposResueltos(),
            'valores' => [],
            'accion'  => site_url($this->ruta),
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
            'titulo'  => 'Editar ' . $this->tituloSingular(),
            'ruta'    => $this->ruta,
            'campos'  => $this->camposResueltos(),
            'valores' => $fila,
            'accion'  => site_url($this->ruta . '/' . $id),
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

    /**
     * Arma el array a guardar a partir del POST, según `$campos`.
     * Los campos marcados `sensible => true` (ej. contraseñas) no se
     * pisan con un valor vacío en una actualización, para no borrar
     * sin querer un dato que no se tocó en el formulario.
     */
    protected function datosDelFormulario(bool $esActualizacion): array
    {
        $datos = [];

        foreach ($this->campos as $nombre => $def) {
            if (($def['tipo'] ?? 'text') === 'checkbox') {
                $datos[$nombre] = $this->request->getPost($nombre) ? 1 : 0;

                continue;
            }

            $valor = $this->request->getPost($nombre);

            if (! empty($def['sensible']) && $esActualizacion && ($valor === null || $valor === '')) {
                continue;
            }

            $datos[$nombre] = $valor;
        }

        return $datos;
    }

    protected function reglas(): array
    {
        $reglas = [];

        foreach ($this->campos as $nombre => $def) {
            if (! empty($def['reglas'])) {
                $reglas[$nombre] = $def['reglas'];
            }
        }

        return $reglas;
    }

    /**
     * Resuelve las 'opciones' de los selects que se declararon como
     * callable (ej. `fn () => model(Empresa::class)->paraSelect()`) en
     * vez de un array fijo — así el select refleja datos reales
     * (y ya scopeados por tenant, si el modelo detrás es un TenantModel)
     * en el momento de mostrar el formulario, no un array hardcodeado.
     */
    protected function camposResueltos(): array
    {
        $campos = $this->campos;

        foreach ($campos as $nombre => &$def) {
            if (($def['tipo'] ?? '') === 'select' && is_callable($def['opciones'] ?? null)) {
                $def['opciones'] = ($def['opciones'])();
            }
        }

        return $campos;
    }

    /**
     * Campos marcados `perteneceA => Modelo::class` se validan contra
     * ese modelo antes de guardar: si el id posteado no existe según
     * `Modelo::find()`, se rechaza. Es la defensa contra un select
     * manipulado a mano en el navegador — y como los modelos de tenant
     * ya se auto-filtran, esto también evita que alguien cuelgue un
     * comprobante de una empresa de OTRO estudio sin escribir nada de
     * lógica de tenant acá.
     */
    protected function validarPertenencias(): bool
    {
        $ok = true;

        foreach ($this->campos as $nombre => $def) {
            if (empty($def['perteneceA'])) {
                continue;
            }

            $valor = $this->request->getPost($nombre);

            if ($valor === null || $valor === '') {
                continue; // 'required' ya lo cubre si hacía falta
            }

            if (! model($def['perteneceA'])->find($valor)) {
                $this->validator->setError($nombre, 'Seleccioná un valor válido.');
                $ok = false;
            }
        }

        return $ok;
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
