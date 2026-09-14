<?php

namespace Tests\Unit;

use App\Controllers\Crud\ManejaCamposTrait;
use CodeIgniter\Test\CIUnitTestCase;

/**
 * Bug real encontrado probando la pantalla de carga de comprobantes:
 * un <select> opcional (ej. categoría, forma de pago) que se deja sin
 * elegir manda '' en el POST — no ausencia del campo —, y eso se
 * guardaba tal cual contra una foreign key nullable, reventando el
 * insert entero ("Cannot add or update a child row"). Afecta a
 * cualquier módulo que use CrudController/ManejaCamposTrait, no solo
 * comprobantes. Ver el fix en datosDelFormulario().
 */
final class ManejaCamposTraitTest extends CIUnitTestCase
{
    private function datosDelFormulario(array $campos, array $post, bool $esActualizacion = false): array
    {
        $controlador = new class () {
            use ManejaCamposTrait;

            public array $campos = [];
            public $request;

            public function datos(bool $esActualizacion): array
            {
                return $this->datosDelFormulario($esActualizacion);
            }
        };

        $controlador->campos  = $campos;
        $controlador->request = new class ($post) {
            public function __construct(private array $post)
            {
            }

            public function getPost(string $nombre)
            {
                return $this->post[$nombre] ?? null;
            }
        };

        return $controlador->datos($esActualizacion);
    }

    public function testUnSelectOpcionalSinElegirSeGuardaComoNullNoComoCadenaVacia(): void
    {
        $campos = [
            'categoria_id' => ['tipo' => 'select', 'reglas' => 'permit_empty|is_natural_no_zero'],
        ];

        $datos = $this->datosDelFormulario($campos, ['categoria_id' => '']);

        $this->assertNull($datos['categoria_id']);
    }

    public function testUnCampoRequeridoVacioSeGuardaTalCual(): void
    {
        // si es requerido, la validación de arriba ya lo rechaza antes de
        // llegar acá — no hay que "arreglarlo" a null silenciosamente.
        $campos = [
            'razon_social' => ['tipo' => 'text', 'requerido' => true, 'reglas' => 'required'],
        ];

        $datos = $this->datosDelFormulario($campos, ['razon_social' => '']);

        $this->assertSame('', $datos['razon_social']);
    }

    public function testUnValorRealNoSeToca(): void
    {
        $campos = [
            'categoria_id' => ['tipo' => 'select', 'reglas' => 'permit_empty|is_natural_no_zero'],
        ];

        $datos = $this->datosDelFormulario($campos, ['categoria_id' => '5']);

        $this->assertSame('5', $datos['categoria_id']);
    }
}
