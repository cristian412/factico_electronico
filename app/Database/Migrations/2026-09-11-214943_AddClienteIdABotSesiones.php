<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * El /ruc del legacy guardaba el RUC en un txt y listo — acá lo
 * resolvemos contra un Cliente real del contador vinculado (mejor:
 * ata la captura a un registro real, no a un texto suelto) y se
 * recuerda el id resuelto para no tener que re-buscarlo en cada foto.
 */
class AddClienteIdABotSesiones extends Migration
{
    public function up()
    {
        $this->forge->addColumn('bot_sesiones', [
            'cliente_id' => [
                'type'       => 'INT',
                'constraint' => 10,
                'unsigned'   => true,
                'null'       => true,
                'after'      => 'ruc_base',
            ],
        ]);
    }

    public function down()
    {
        $this->forge->dropColumn('bot_sesiones', 'cliente_id');
    }
}
