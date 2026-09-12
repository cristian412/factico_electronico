<?php

namespace Tests\Database;

use App\Libraries\TenantContext;
use App\Models\Empresa;
use App\Models\Contador;
use App\Models\Plan;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;

final class EmpresaModelTest extends CIUnitTestCase
{
    use DatabaseTestTrait;

    protected $namespace = 'App';
    protected $refresh   = true;

    protected function setUp(): void
    {
        parent::setUp();
        TenantContext::clear();
    }

    private function crearContador(string $email): array
    {
        $planId     = model(Plan::class)->insert(['slug' => 'test-' . $email, 'nombre' => 'Test', 'limite_clientes' => 10], true);
        $contadores = model(Contador::class);
        $id         = $contadores->insert([
            'razon_social'   => 'Estudio ' . $email,
            'email_contacto' => $email,
            'plan_id'        => $planId,
            'estado'         => 'activo',
        ], true);

        return $contadores->find($id);
    }

    public function testLasCredencialesSeGuardanCifradasYSeDescifranAlLeer(): void
    {
        $contador = $this->crearContador('a@test.local');
        $empresas = model(Empresa::class);

        $id = $empresas->insert([
            'contador_id'    => $contador['id'],
            'razon_social'   => 'Empresa Uno',
            'marangatu_pass' => 'clave-secreta-123',
        ], true);

        // el valor crudo en la base no debe ser el texto plano
        $crudo = $this->db->table('empresas')->where('id', $id)->get()->getRowArray();
        $this->assertNotSame('clave-secreta-123', $crudo['marangatu_pass']);
        $this->assertNotSame('', (string) $crudo['marangatu_pass']);

        // pero el modelo lo devuelve descifrado
        $fila = $empresas->find($id);
        $this->assertSame('clave-secreta-123', $fila['marangatu_pass']);
    }

    public function testUnTenantNoVeEmpresasDeOtroTenant(): void
    {
        $empresas = model(Empresa::class);

        $uno = $this->crearContador('uno@test.local');
        $empresas->insert(['contador_id' => $uno['id'], 'razon_social' => 'Empresa de uno']);

        $otro = $this->crearContador('otro@test.local');
        $empresas->insert(['contador_id' => $otro['id'], 'razon_social' => 'Empresa de otro']);

        TenantContext::set($otro['id']);
        $cruzado = $empresas->where('contador_id', $uno['id'])->findAll();
        $this->assertCount(0, $cruzado);

        $propios = $empresas->findAll();
        $this->assertCount(1, $propios);
        $this->assertSame('Empresa de otro', $propios[0]['razon_social']);
    }
}
