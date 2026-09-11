<?php

namespace Tests\Database;

use App\Libraries\TenantContext;
use App\Models\CategoriaComprobante;
use App\Models\Cliente;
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

    private int $clienteId;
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

        $this->clienteId           = model(Cliente::class)->insert(['contador_id' => $contadorId, 'razon_social' => 'Cliente'], true);
        $this->cuentaGastosId      = model(CuentaContable::class)->insert(['cliente_id' => $this->clienteId, 'codigo' => '521', 'nombre' => 'Gastos de Administración', 'naturaleza' => 'deudora'], true);
        $this->cuentaCostosId      = model(CuentaContable::class)->insert(['cliente_id' => $this->clienteId, 'codigo' => '51', 'nombre' => 'Costo de Mercaderías', 'naturaleza' => 'deudora'], true);
        $this->categoriaServiciosId = model(CategoriaComprobante::class)->insert(['grupo' => 'SERVICIOS', 'nombre' => 'agua'], true);
    }

    public function testResuelveLaCuentaEspecificaDeLaCategoria(): void
    {
        model(ImputacionContable::class)->insert([
            'cliente_id'    => $this->clienteId,
            'tipo_registro' => 'compras',
            'categoria_id'  => $this->categoriaServiciosId,
            'cuenta_id'     => $this->cuentaGastosId,
        ]);

        $resuelta = model(ImputacionContable::class)->resolverCuenta($this->clienteId, 'compras', $this->categoriaServiciosId);

        $this->assertSame($this->cuentaGastosId, $resuelta);
    }

    public function testUsaElDefaultDelLibroSiNoHayImputacionEspecifica(): void
    {
        model(ImputacionContable::class)->insert([
            'cliente_id'    => $this->clienteId,
            'tipo_registro' => 'compras',
            'categoria_id'  => null,
            'cuenta_id'     => $this->cuentaCostosId,
        ]);

        // una categoría sin mapeo específico cae al default del libro
        $otraCategoria = model(CategoriaComprobante::class)->insert(['grupo' => 'MERCADERÍAS', 'nombre' => 'Compra de Proveedores'], true);
        $resuelta      = model(ImputacionContable::class)->resolverCuenta($this->clienteId, 'compras', $otraCategoria);

        $this->assertSame($this->cuentaCostosId, $resuelta);
    }

    public function testSinNingunaImputacionNoResuelveNada(): void
    {
        $resuelta = model(ImputacionContable::class)->resolverCuenta($this->clienteId, 'ventas', null);

        $this->assertNull($resuelta);
    }

    public function testConfiguracionContableSeCreaYActualizaSinDuplicar(): void
    {
        $config = model(ConfiguracionContable::class);

        $config->guardarParaCliente($this->clienteId, ['cuenta_caja_id' => $this->cuentaGastosId]);
        $config->guardarParaCliente($this->clienteId, ['cuenta_caja_id' => $this->cuentaCostosId]);

        $filas = $config->where('cliente_id', $this->clienteId)->findAll();
        $this->assertCount(1, $filas);
        $this->assertSame($this->cuentaCostosId, (int) $filas[0]['cuenta_caja_id']);
    }
}
