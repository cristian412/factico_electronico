<?php

namespace App\Controllers\Crud;

/**
 * La parte de CrudController que no depende de ser un CRUD genérico:
 * leer `$campos` y convertirlo en reglas de validación, datos a guardar,
 * opciones resueltas y chequeo de pertenencia. Se separó de CrudController
 * (que sigue usándolo) para que un controller con pantalla propia —
 * como CargaComprobantesController, que deliberadamente NO es un
 * CrudController (ver su docblock) — pueda reusar exactamente la misma
 * lógica de validación sin heredar el motor de index/nuevo/crear genérico.
 *
 * Requiere que la clase que lo usa tenga `protected array $campos` y
 * (por venir de CodeIgniter\Controller) `$this->request`/`$this->validator`.
 */
trait ManejaCamposTrait
{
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

            // Un <select> sin elegir (ej. categoría/forma de pago
            // opcionales) manda '' en el POST, no ausencia del campo —
            // bug real encontrado probando esta pantalla: '' se
            // guardaba tal cual contra una FK nullable y la base
            // rechazaba el insert entero ("Cannot add or update a
            // child row"). Cualquier campo no requerido vacío se
            // guarda como null, nunca como cadena vacía.
            if ($valor === '' && empty($def['requerido'])) {
                $valor = null;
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
     * Resuelve las 'opciones' de los selects (y datalists — ver
     * scaffold_helper::datalist, mismo formato id => label) que se
     * declararon como callable (ej. `fn () => model(Empresa::class)->paraSelect()`)
     * en vez de un array fijo — así el campo refleja datos reales
     * (y ya scopeados por tenant, si el modelo detrás es un TenantModel)
     * en el momento de mostrar el formulario, no un array hardcodeado.
     */
    protected function camposResueltos(): array
    {
        $campos = $this->campos;

        foreach ($campos as $nombre => &$def) {
            if (in_array($def['tipo'] ?? '', ['select', 'datalist'], true) && is_callable($def['opciones'] ?? null)) {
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
}
