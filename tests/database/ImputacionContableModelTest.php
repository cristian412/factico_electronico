<?php

namespace Tests\Database;

use App\Libraries\TenantContext;
use App\Models\CategoriaComprobante;
use App\Models\Empresa;
use App\Models\Contador;
use App\Models\ConfiguracionContable;
use App\Models\CuentaContable;
use App\Models\ImputacionContable;
use App\Models\Plan;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;

final class ImputacionContableModelTest extends CIUnitTestCase
{
    use DatabaseTestTrait;

    protected $namespace = 'App';
    protected $refresh   = true;

    private int $empresaId;
    private int $cuentaGastosId;
    private int $cuentaCostosId;
    private int $categoriaServiciosId;

    protected function setUp(): void
    {
        parent::setUp();
        TenantContext::clear();

        $planId     = model(Plan::class)->insert(['slug' => 'test', 'nombre' => 'Test', 'limite_clientes' => 10], true);
        $contadorId = model(Contador::class)->insert(['razon_social' => 'Estudio', 'email_contacto' => 'a@test.local', 'plan_id' => $planId, 'estado' => 'activo'], true);

        TenantContext::set($contadorId);

        $this->empresaId           = model(Empresa::class)->insert(['contador_id' => $contadorId, 'razon_social' => 'Empresa'], true);
        $this->cuentaGastosId      = model(CuentaContable::class)->insert(['empresa_id' => $this->empresaId, 'codigo' => '521', 'nombre' => 'Gastos de Administración', 'naturaleza' => 'deudora'], true);
        $this->cuentaCostosId      = model(CuentaContable::class)->insert(['empresa_id' => $this->empresaId, 'codigo' => '51', 'nombre' => 'Costo de Mercaderías', 'naturaleza' => 'deudora'], true);
        $this->categoriaServiciosId = model(CategoriaComprobante::class)->insert(['grupo' => 'SERVICIOS', 'nombre' => 'agua'], true);
    }

    public function testResuelveLaCuentaEspecificaDeLaCategoria(): void
    {
        model(ImputacionContable::class)->insert([
            'empresa_id'    => $this->empresaId,
            'tipo_registro' => 'compras',
            'categoria_id'  => $this->categoriaServiciosId,
            'cuenta_id'     => $this->cuentaGastosId,
        ]);

        $resuelta = model(ImputacionContable::class)->resolverCuenta($this->empresaId, 'compras', $this->categoriaServiciosId);

        $this->assertSame($this->cuentaGastosId, $resuelta);
    }

    public function testUsaElDefaultDelLibroSiNoHayImputacionEspecifica(): void
    {
        model(ImputacionContable::class)->insert([
            'empresa_id'    => $this->empresaId,
            'tipo_registro' => 'compras',
            'categoria_id'  => null,
            'cuenta_id'     => $this->cuentaCostosId,
        ]);

        // una categoría sin mapeo específico cae al default del libro
        $otraCategoria = model(CategoriaComprobante::class)->insert(['grupo' => 'MERCADERÍAS', 'nombre' => 'Compra de Proveedores'], true);
        $resuelta      = model(ImputacionContable::class)->resolverCuenta($this->empresaId, 'compras', $otraCategoria);

        $this->assertSame($this->cuentaCostosId, $resuelta);
    }

    public function testSinNingunaImputacionNoResuelveNada(): void
    {
        $resuelta = model(ImputacionContable::class)->resolverCuenta($this->empresaId, 'ventas', null);

        $this->assertNull($resuelta);
    }

    public function testConfiguracionContableSeCreaYActualizaSinDuplicar(): void
    {
        $config = model(ConfiguracionContable::class);

        $config->guardarParaEmpresa($this->empresaId, ['cuenta_caja_id' => $this->cuentaGastosId]);
        $config->guardarParaEmpresa($this->empresaId, ['cuenta_caja_id' => $this->cuentaCostosId]);

        $filas = $config->where('empresa_id', $this->empresaId)->findAll();
        $this->assertCount(1, $filas);
        $this->assertSame($this->cuentaCostosId, (int) $filas[0]['cuenta_caja_id']);
    }
}
