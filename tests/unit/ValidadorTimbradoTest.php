<?php

namespace Tests\Unit;

use App\Libraries\Set\ValidadorTimbrado;
use CodeIgniter\Test\CIUnitTestCase;
use ReflectionMethod;

/**
 * Solo la conversión de fecha (pura, sin red) — la llamada real a la
 * SET se prueba a mano/por integración. Bug real que esto fija: antes
 * se reenviaba fecha_emision en formato Y-m-d (el que usa todo el
 * resto del sistema) tal cual a un parámetro que la SET espera en
 * dd/mm/yyyy, y la API respondía un error de formato Oracle en vez de
 * VALIDO/INVALIDO — ver el docblock de aFechaSet().
 */
final class ValidadorTimbradoTest extends CIUnitTestCase
{
    private function aFechaSet(string $fechaMysql): string
    {
        $metodo = new ReflectionMethod(ValidadorTimbrado::class, 'aFechaSet');
        $metodo->setAccessible(true);

        return $metodo->invoke(new ValidadorTimbrado(null, 'clave-de-prueba'), $fechaMysql);
    }

    public function testConvierteYMdAFormatoQueEsperaLaSet(): void
    {
        $this->assertSame('05/09/2026', $this->aFechaSet('2026-09-05'));
    }

    public function testUnaFechaYaMalformadaSeDevuelveTalCualEnVezDeReventar(): void
    {
        $this->assertSame('no-es-una-fecha', $this->aFechaSet('no-es-una-fecha'));
    }
}
