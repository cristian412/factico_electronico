<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Referencia al asiento que generó este comprobante (si se pudo
 * generar) — para el link "ver asiento" y para no volver a generarlo
 * dos veces.
 */
class AddAsientoIdAComprobantes extends Migration
{
    public function up()
    {
        $this->forge->addColumn('comprobantes', [
            'asiento_id' => [
                'type'       => 'INT',
                'constraint' => 10,
                'unsigned'   => true,
                'null'       => true,
                'after'      => 'foto',
            ],
        ]);
    }

    public function down()
    {
        $this->forge->dropColumn('comprobantes', 'asiento_id');
    }
}
