<?php

namespace Tests\Database;

use App\Libraries\CuentasContables\ImportadorPlanCuentas;
use App\Libraries\TenantContext;
use App\Models\Contador;
use App\Models\CuentaContable;
use App\Models\Empresa;
use App\Models\Plan;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;

final class ImportadorPlanCuentasTest extends CIUnitTestCase
{
    use DatabaseTestTrait;

    protected $namespace = 'App';
    protected $refresh   = true;

    protected function setUp(): void
    {
        parent::setUp();
        TenantContext::clear();
    }

    private function crearContadorYEmpresa(string $email): array
    {
        $planId     = model(Plan::class)->insert(['slug' => 'test-' . $email, 'nombre' => 'Test', 'limite_clientes' => 10], true);
        $contadorId = model(Contador::class)->insert([
            'razon_social'   => 'Estudio ' . $email,
            'email_contacto' => $email,
            'plan_id'        => $planId,
            'estado'         => 'activo',
        ], true);

        TenantContext::set($contadorId);
        $empresaId = model(Empresa::class)->insert(['contador_id' => $contadorId, 'razon_social' => 'Empresa de ' . $email], true);

        return ['contador_id' => $contadorId, 'empresa_id' => $empresaId];
    }

    private function escribirCsv(string $contenido): string
    {
        $ruta = WRITEPATH . 'uploads/cuentas_contables/tmp/test-' . bin2hex(random_bytes(6)) . '.csv';
        if (! is_dir(dirname($ruta))) {
            mkdir(dirname($ruta), 0755, true);
        }
        file_put_contents($ruta, $contenido);

        return $ruta;
    }

    public function testArchivoValidoQuedaOkYAsignableSeInfiereDeLosHijos(): void
    {
        $ids = $this->crearContadorYEmpresa('a@test.local');
        TenantContext::set($ids['contador_id']);

        $ruta = $this->escribirCsv(
            "codigo,nombre,naturaleza\n" .
            "01,ACTIVO,deudora\n" .
            "01.01,Caja,deudora\n"
        );

        $analisis = (new ImportadorPlanCuentas())->analizar($ruta, $ids['empresa_id']);

        $this->assertSame(2, $analisis['total']);
        $this->assertSame(2, $analisis['ok']);
        $this->assertSame(0, $analisis['errores']);
        $this->assertFalse($analisis['filas'][0]['asignable']); // "01" tiene un hijo ("01.01") en el archivo
        $this->assertTrue($analisis['filas'][1]['asignable']);  // "01.01" no tiene hijos
        $this->assertSame(1, $analisis['filas'][0]['nivel']);
        $this->assertSame(2, $analisis['filas'][1]['nivel']);
    }

    public function testColumnaAsignableExplicitaGanaSobreLaInferencia(): void
    {
        $ids = $this->crearContadorYEmpresa('b@test.local');
        TenantContext::set($ids['contador_id']);

        $ruta = $this->escribirCsv(
            "codigo,nombre,naturaleza,asignable\n" .
            "01,ACTIVO,deudora,SI\n"
        );

        $analisis = (new ImportadorPlanCuentas())->analizar($ruta, $ids['empresa_id']);

        $this->assertTrue($analisis['filas'][0]['asignable']);
    }

    public function testCodigoRepetidoYNaturalezaInvalidaQuedanComoError(): void
    {
        $ids = $this->crearContadorYEmpresa('c@test.local');
        TenantContext::set($ids['contador_id']);

        $ruta = $this->escribirCsv(
            "codigo,nombre,naturaleza\n" .
            "01,ACTIVO,deudora\n" .
            "01,ACTIVO DUPLICADO,deudora\n" .
            "02,PASIVO,no-existe\n"
        );

        $analisis = (new ImportadorPlanCuentas())->analizar($ruta, $ids['empresa_id']);

        $this->assertSame(3, $analisis['total']);
        $this->assertSame(2, $analisis['errores']); // el duplicado (2ª fila) y la naturaleza inválida
        $this->assertSame('error', $analisis['filas'][1]['estado']);
        $this->assertSame('error', $analisis['filas'][2]['estado']);
    }

    public function testFaltaColumnaObligatoriaRevienta(): void
    {
        $ids = $this->crearContadorYEmpresa('d@test.local');
        TenantContext::set($ids['contador_id']);

        $ruta = $this->escribirCsv("codigo,nombre\n01,ACTIVO\n");

        $this->expectException(\RuntimeException::class);
        (new ImportadorPlanCuentas())->analizar($ruta, $ids['empresa_id']);
    }

    public function testImportarInsertaSoloLasFilasSinError(): void
    {
        $ids = $this->crearContadorYEmpresa('e@test.local');
        TenantContext::set($ids['contador_id']);

        $ruta     = $this->escribirCsv("codigo,nombre,naturaleza\n01,ACTIVO,deudora\n01,DUPLICADA,deudora\n");
        $analisis = (new ImportadorPlanCuentas())->analizar($ruta, $ids['empresa_id']);

        $cantidad = (new ImportadorPlanCuentas())->importar($analisis['filas'], $ids['empresa_id'], false);

        $this->assertSame(1, $cantidad);
        $this->assertCount(1, model(CuentaContable::class)->paraEmpresa($ids['empresa_id']));
    }

    public function testImportarConReemplazarBorraLasCuentasAnteriores(): void
    {
        $ids = $this->crearContadorYEmpresa('f@test.local');
        TenantContext::set($ids['contador_id']);

        $cuentas = model(CuentaContable::class);
        $cuentas->insert(['empresa_id' => $ids['empresa_id'], 'codigo' => '99', 'nombre' => 'Vieja', 'naturaleza' => 'deudora']);

        $ruta     = $this->escribirCsv("codigo,nombre,naturaleza\n01,ACTIVO,deudora\n");
        $analisis = (new ImportadorPlanCuentas())->analizar($ruta, $ids['empresa_id']);

        $this->assertTrue($analisis['empresa_tiene_cuentas']);

        (new ImportadorPlanCuentas())->importar($analisis['filas'], $ids['empresa_id'], true);

        $restantes = $cuentas->paraEmpresa($ids['empresa_id']);
        $this->assertCount(1, $restantes);
        $this->assertSame('01', $restantes[0]['codigo']);
    }

    public function testDelimitadorPuntoYComaSeDetectaSolo(): void
    {
        $ids = $this->crearContadorYEmpresa('g@test.local');
        TenantContext::set($ids['contador_id']);

        $ruta = $this->escribirCsv("codigo;nombre;naturaleza\n01;ACTIVO;deudora\n");

        $analisis = (new ImportadorPlanCuentas())->analizar($ruta, $ids['empresa_id']);

        $this->assertSame(1, $analisis['total']);
        $this->assertSame(0, $analisis['errores']);
        $this->assertSame('ACTIVO', $analisis['filas'][0]['nombre']);
    }
}
