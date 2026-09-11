<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Estado de la conversación por chat — reemplaza los archivos planos
 * (ruc_base_$chat_id.txt, libro_$chat_id.txt, temp_$chat_id.json,
 * editando_todo_$chat_id.txt) del bot legacy. Un archivo por chat no
 * escala a más de un servidor ni es fácil de inspeccionar; una tabla sí.
 */
class CreateBotSesiones extends Migration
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
            'chat_id' => [
                'type'       => 'VARCHAR',
                'constraint' => 40,
            ],
            'ruc_base' => [
                'type'       => 'VARCHAR',
                'constraint' => 20,
                'null'       => true,
            ],
            'libro' => [
                'type'       => 'ENUM',
                'constraint' => ['compras', 'ventas', 'ingresos', 'egresos'],
                'null'       => true,
            ],
            'borrador' => [
                'type'    => 'TEXT',
                'null'    => true,
                'comment' => 'JSON con los campos detectados, pendientes de confirmar',
            ],
            'editando' => [
                'type'       => 'TINYINT',
                'constraint' => 1,
                'default'    => 0,
            ],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addPrimaryKey('id');
        $this->forge->addUniqueKey('chat_id');
        $this->forge->createTable('bot_sesiones', true);
    }

    public function down()
    {
        $this->forge->dropTable('bot_sesiones', true);
    }
}
