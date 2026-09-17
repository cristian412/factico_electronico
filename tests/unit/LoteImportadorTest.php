<?php

namespace Tests\Unit;

use App\Libraries\Comprobantes\LoteImportador;
use CodeIgniter\Test\CIUnitTestCase;

/**
 * Solo la clasificación de calidad de lectura (pura, sin red ni base) —
 * ver el docblock de clasificarCalidad().
 */
final class LoteImportadorTest extends CIUnitTestCase
{
    private LoteImportador $importador;

    protected function setUp(): void
    {
        parent::setUp();
        $this->importador = new LoteImportador();
    }

    public function testAltaConfianzaYCamposCompletosEsBuena(): void
    {
        $calidad = $this->importador->clasificarCalidad([
            'identificador'    => '80099999-1',
            'fecha_emision'    => '01/07/2026',
            'gravado_10'       => 100000,
            'calidad_lectura'  => 'alta',
        ]);

        $this->assertSame('buena', $calidad);
    }

    public function testConfianzaMediaEsMediocre(): void
    {
        $calidad = $this->importador->clasificarCalidad([
            'identificador'   => '80099999-1',
            'fecha_emision'   => '01/07/2026',
            'gravado_10'      => 100000,
            'calidad_lectura' => 'media',
        ]);

        $this->assertSame('mediocre', $calidad);
    }

    public function testFaltaIdentificadorFuerzaMalaAunqueLaIaDigaAlta(): void
    {
        $calidad = $this->importador->clasificarCalidad([
            'identificador'   => '',
            'fecha_emision'   => '01/07/2026',
            'gravado_10'      => 100000,
            'calidad_lectura' => 'alta',
        ]);

        $this->assertSame('mala', $calidad);
    }

    public function testSinMontosCargadosFuerzaMala(): void
    {
        $calidad = $this->importador->clasificarCalidad([
            'identificador'   => '80099999-1',
            'fecha_emision'   => '01/07/2026',
            'gravado_10'      => 0,
            'gravado_5'       => 0,
            'exento'          => 0,
            'calidad_lectura' => 'alta',
        ]);

        $this->assertSame('mala', $calidad);
    }

    public function testSinSeñalDeCalidadDeLaIaCaeAMediocreSiLosCamposEstanCompletos(): void
    {
        $calidad = $this->importador->clasificarCalidad([
            'identificador' => '80099999-1',
            'fecha_emision' => '01/07/2026',
            'gravado_10'    => 100000,
        ]);

        $this->assertSame('mediocre', $calidad);
    }
}
