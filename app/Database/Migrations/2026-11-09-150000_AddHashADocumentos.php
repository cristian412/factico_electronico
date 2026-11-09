<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Pedido de Cristian: el PDF de un Documento tiene que poder compartirse
 * con el contribuyente (link público, sin login) y copiarse para
 * WhatsApp — el id numérico es predecible y adivinable (/documentos/1,
 * /documentos/2...), así que el link público usa este hash en vez del
 * id. Se completa con un valor al azar para los documentos que ya
 * existían, así "Copiar link" funciona también para esos.
 */
class AddHashADocumentos extends Migration
{
    public function up()
    {
        $this->forge->addColumn('documentos', [
            'hash' => ['type' => 'VARCHAR', 'constraint' => 32, 'null' => true, 'after' => 'archivo'],
        ]);
        $this->forge->addKey('hash');
        $this->forge->processIndexes('documentos');

        $documentos = $this->db->table('documentos')->select('id')->get()->getResultArray();
        foreach ($documentos as $documento) {
            $this->db->table('documentos')->where('id', $documento['id'])->update(['hash' => bin2hex(random_bytes(16))]);
        }
    }

    public function down()
    {
        $this->forge->dropColumn('documentos', 'hash');
    }
}
