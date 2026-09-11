<?php

namespace Tests\Database;

use App\Libraries\TenantContext;
use App\Models\Contador;
use App\Models\Plan;
use App\Models\Usuario;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;

/**
 * Fase 0: hash de contraseña y aislamiento entre tenants (decisiones
 * §2.02 y §2.03 del plan). Corre contra la base de tests (SQLite en
 * memoria) con las migraciones reales de la app.
 */
final class UsuarioModelTest extends CIUnitTestCase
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
        $planId    = model(Plan::class)->insert(['slug' => 'test-' . $email, 'nombre' => 'Test', 'limite_clientes' => 10], true);
        $contadores = model(Contador::class);
        $id = $contadores->insert([
            'razon_social'   => 'Estudio ' . $email,
            'email_contacto' => $email,
            'plan_id'        => $planId,
            'estado'         => 'activo',
        ], true);

        return $contadores->find($id);
    }

    public function testLaContrasenaSeGuardaHasheadaYSeVerificaBien(): void
    {
        $contador = $this->crearContador('a@test.local');
        $usuarios = model(Usuario::class);

        $usuarios->insert([
            'contador_id' => $contador['id'],
            'nombre'      => 'Usuario A',
            'email'       => 'a@test.local',
            'password'    => 'clave-correcta',
            'rol'         => 'owner',
        ]);

        $fila = $usuarios->where('email', 'a@test.local')->first();
        $this->assertNotSame('clave-correcta', $fila['password_hash']);
        $this->assertTrue(password_verify('clave-correcta', $fila['password_hash']));

        $this->assertNotFalse($usuarios->verificarPassword('a@test.local', 'clave-correcta'));
        $this->assertFalse($usuarios->verificarPassword('a@test.local', 'clave-incorrecta'));
    }

    public function testUnTenantNoVeUsuariosDeOtroTenant(): void
    {
        $usuarios = model(Usuario::class);

        $uno = $this->crearContador('uno@test.local');
        $usuarios->insert(['contador_id' => $uno['id'], 'nombre' => 'De uno', 'email' => 'u1@test.local', 'password' => 'x']);

        $otro = $this->crearContador('otro@test.local');
        $usuarios->insert(['contador_id' => $otro['id'], 'nombre' => 'De otro', 'email' => 'u2@test.local', 'password' => 'x']);

        TenantContext::set($otro['id']);
        // pido explícitamente el contador_id de "uno" mientras el tenant activo es "otro":
        // el scoping de TenantModel debe imponerse igual y devolver 0 filas.
        $cruzado = $usuarios->where('contador_id', $uno['id'])->findAll();
        $this->assertCount(0, $cruzado);

        TenantContext::set($uno['id']);
        $propio = $usuarios->findAll();
        $this->assertCount(1, $propio);
        $this->assertSame('u1@test.local', $propio[0]['email']);
    }
}
