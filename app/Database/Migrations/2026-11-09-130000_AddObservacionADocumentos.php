<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Pedido de Cristian (2026-11-09): la carga de un documento desde
 * Período Fiscal tiene que quedar relacionada con contribuyente, período
 * fiscal, tipo de documento, fecha/hora de carga y quién cargó — todo
 * eso ya existía (empresa_id, periodo, tipo_documento_id, created_at,
 * usuario_id) — más una observación libre, que es lo único que faltaba.
 */
class AddObservacionADocumentos extends Migration
{
    public function up()
    {
        $this->forge->addColumn('documentos', [
            'observacion' => ['type' => 'TEXT', 'null' => true, 'after' => 'periodo'],
        ]);
    }

    public function down()
    {
        $this->forge->dropColumn('documentos', 'observacion');
    }
}
