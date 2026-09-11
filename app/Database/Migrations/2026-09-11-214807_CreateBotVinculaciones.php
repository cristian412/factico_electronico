<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Un chat de Telegram vinculado a un contador. No es TenantModel: se
 * busca por chat_id (no hay tenant activo todavía en un webhook), y
 * ESTA búsqueda es justamente la que resuelve cuál es el tenant.
 */
class CreateBotVinculaciones extends Migration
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
            'contador_id' => [
                'type'       => 'INT',
                'constraint' => 10,
                'unsigned'   => true,
            ],
            'chat_id' => [
                'type'       => 'VARCHAR',
                'constraint' => 40,
            ],
            'telegram_nombre' => [
                'type'       => 'VARCHAR',
                'constraint' => 150,
                'null'       => true,
            ],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addPrimaryKey('id');
        $this->forge->addForeignKey('contador_id', 'contadores', 'id', '', 'CASCADE');
        $this->forge->addUniqueKey('chat_id');
        $this->forge->createTable('bot_vinculaciones', true);
    }

    public function down()
    {
        $this->forge->dropTable('bot_vinculaciones', true);
    }
}
