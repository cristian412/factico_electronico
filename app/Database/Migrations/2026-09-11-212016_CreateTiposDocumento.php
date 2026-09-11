<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/** Catálogo global (no tenant-scoped): viene de doc_tipo en el esquema legacy. */
class CreateTiposDocumento extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id' => [
                'type'           => 'INT',
                'constraint'     => 10,
                'unsigned'       => true,
                'auto_increment' => true,
            ],
            'nombre' => [
                'type'       => 'VARCHAR',
                'constraint' => 100,
            ],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addPrimaryKey('id');
        $this->forge->addUniqueKey('nombre');
        $this->forge->createTable('tipos_documento', true);
    }

    public function down()
    {
        $this->forge->dropTable('tipos_documento', true);
    }
}
