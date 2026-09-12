<?php

namespace Tests\Database;

use App\Libraries\TenantContext;
use App\Models\Empresa;
use App\Models\Contador;
use App\Models\Documento;
use App\Models\Plan;
use App\Models\TipoDocumento;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;

final class DocumentoModelTest extends CIUnitTestCase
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

    public function testUnTenantNoVeDocumentosDeOtroTenant(): void
    {
        $documentos = model(Documento::class);
        $tipoId     = model(TipoDocumento::class)->insert(['nombre' => 'Declaración Jurada IVA'], true);

        $uno        = $this->crearContador('uno@test.local');
        $empresaUno = model(Empresa::class)->find(model(Empresa::class)->insert(['contador_id' => $uno['id'], 'razon_social' => 'Empresa de uno'], true));
        $idUno      = $documentos->insert([
            'contador_id' => $uno['id'], 'empresa_id' => $empresaUno['id'], 'tipo_documento_id' => $tipoId,
            'periodo' => '2026-01', 'archivo' => '1.pdf',
        ], true);

        $otro        = $this->crearContador('otro@test.local');
        $empresaOtro = model(Empresa::class)->find(model(Empresa::class)->insert(['contador_id' => $otro['id'], 'razon_social' => 'Empresa de otro'], true));
        $documentos->insert([
            'contador_id' => $otro['id'], 'empresa_id' => $empresaOtro['id'], 'tipo_documento_id' => $tipoId,
            'periodo' => '2026-01', 'archivo' => '2.pdf',
        ]);

        TenantContext::set($otro['id']);
        $this->assertCount(1, $documentos->findAll());
        // el mismo find() que usa DocumentosController::archivo() para
        // decidir si sirve el PDF o devuelve 404
        $this->assertNull($documentos->find($idUno));
    }
}
