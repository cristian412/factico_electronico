<?php

namespace Tests\Database;

use App\Libraries\TenantContext;
use App\Models\Comprobante;
use App\Models\ComprobanteLote;
use App\Models\ComprobanteLotePagina;
use App\Models\Contador;
use App\Models\Empresa;
use App\Models\Plan;
use App\Models\TipoComprobante;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;

final class ComprobanteLoteModelTest extends CIUnitTestCase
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

    public function testUnLoteYSusPaginasSeCreanYVinculanAUnComprobante(): void
    {
        $contador = $this->crearContador('lote@test.local');
        $empresa  = model(Empresa::class)->find(model(Empresa::class)->insert(['contador_id' => $contador['id'], 'razon_social' => 'Empresa X'], true));
        $tipoId   = model(TipoComprobante::class)->insert(['nombre' => 'FACTURA'], true);

        TenantContext::set($contador['id']);

        $lotes  = model(ComprobanteLote::class);
        $loteId = $lotes->insert([
            'empresa_id'    => $empresa['id'],
            'tipo_registro' => 'compras',
            'periodo'       => '2026-07',
            'archivo'       => '1.pdf',
            'total_paginas' => 2,
            'estado'        => 'procesando',
        ], true);

        $comprobantes  = model(Comprobante::class);
        $comprobanteId = $comprobantes->insert([
            'empresa_id' => $empresa['id'], 'tipo_comprobante_id' => $tipoId, 'tipo_registro' => 'compras',
            'razon_social' => 'Proveedor X', 'identificador' => '80099999-1', 'fecha_emision' => '2026-07-01',
            'periodo' => '2026-07', 'origen' => 'pdf_lote', 'estado_verificacion' => 'pendiente', 'calidad_lectura' => 'buena',
            'lote_id' => $loteId,
        ], true);

        $paginas = model(ComprobanteLotePagina::class);
        $paginas->insert(['lote_id' => $loteId, 'numero_pagina' => 1, 'comprobante_id' => $comprobanteId, 'estado' => 'listo']);
        $paginas->insert(['lote_id' => $loteId, 'numero_pagina' => 2, 'estado' => 'error', 'error_mensaje' => 'archivo_no_encontrado']);

        $lotes->update($loteId, ['estado' => 'completado']);

        $filasPaginas = $paginas->where('lote_id', $loteId)->orderBy('numero_pagina')->findAll();
        $this->assertCount(2, $filasPaginas);
        $this->assertSame('listo', $filasPaginas[0]['estado']);
        $this->assertSame($comprobanteId, $filasPaginas[0]['comprobante_id']);
        $this->assertSame('error', $filasPaginas[1]['estado']);
        $this->assertSame('archivo_no_encontrado', $filasPaginas[1]['error_mensaje']);

        $comprobante = $comprobantes->find($comprobanteId);
        $this->assertSame('pdf_lote', $comprobante['origen']);
        $this->assertSame('pendiente', $comprobante['estado_verificacion']);
        $this->assertSame('buena', $comprobante['calidad_lectura']);
        $this->assertSame($loteId, (int) $comprobante['lote_id']);
    }

    public function testUnComprobanteManualQuedaAprobadoPorDefecto(): void
    {
        $contador = $this->crearContador('manual@test.local');
        $empresa  = model(Empresa::class)->find(model(Empresa::class)->insert(['contador_id' => $contador['id'], 'razon_social' => 'Empresa X'], true));
        $tipoId   = model(TipoComprobante::class)->insert(['nombre' => 'FACTURA'], true);

        TenantContext::set($contador['id']);

        $comprobantes = model(Comprobante::class);
        $id           = $comprobantes->insert([
            'empresa_id' => $empresa['id'], 'tipo_comprobante_id' => $tipoId, 'tipo_registro' => 'compras',
            'razon_social' => 'Proveedor Y', 'identificador' => '80088888-2', 'fecha_emision' => '2026-07-01',
        ], true);

        $fila = $comprobantes->find($id);
        $this->assertSame('manual', $fila['origen']);
        $this->assertSame('aprobado', $fila['estado_verificacion']);
        $this->assertNull($fila['calidad_lectura']);
    }

    public function testUnLoteNoEsVisibleParaOtroTenant(): void
    {
        $lotes = model(ComprobanteLote::class);

        $uno        = $this->crearContador('uno-lote@test.local');
        $empresaUno = model(Empresa::class)->find(model(Empresa::class)->insert(['contador_id' => $uno['id'], 'razon_social' => 'Empresa de uno'], true));
        $lotes->insert(['contador_id' => $uno['id'], 'empresa_id' => $empresaUno['id'], 'tipo_registro' => 'compras', 'periodo' => '2026-07', 'archivo' => 'a.pdf']);

        $otro        = $this->crearContador('otro-lote@test.local');
        $empresaOtro = model(Empresa::class)->find(model(Empresa::class)->insert(['contador_id' => $otro['id'], 'razon_social' => 'Empresa de otro'], true));
        $lotes->insert(['contador_id' => $otro['id'], 'empresa_id' => $empresaOtro['id'], 'tipo_registro' => 'compras', 'periodo' => '2026-07', 'archivo' => 'b.pdf']);

        TenantContext::set($otro['id']);
        $this->assertCount(1, $lotes->findAll());
    }
}
