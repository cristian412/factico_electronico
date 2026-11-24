<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Mismo pedido que ya se resolvió para Documentos (ver
 * AddHashADocumentos): el PDF (KuDE) de una factura emitida tiene que
 * poder compartirse con la empresa por WhatsApp sin login -- el id
 * numérico del cobro es predecible, así que el link público usa este
 * hash en vez del id (ver CobrosController::compartida()).
 */
class AddFacturaHashACobros extends Migration
{
    public function up()
    {
        $this->forge->addColumn('cobros', [
            'factura_hash' => ['type' => 'VARCHAR', 'constraint' => 32, 'null' => true, 'after' => 'factura_error'],
        ]);
        $this->forge->addKey('factura_hash');
        $this->forge->processIndexes('cobros');

        $cobros = $this->db->table('cobros')->select('id')->get()->getResultArray();
        foreach ($cobros as $cobro) {
            $this->db->table('cobros')->where('id', $cobro['id'])->update(['factura_hash' => bin2hex(random_bytes(16))]);
        }
    }

    public function down()
    {
        $this->forge->dropColumn('cobros', 'factura_hash');
    }
}
