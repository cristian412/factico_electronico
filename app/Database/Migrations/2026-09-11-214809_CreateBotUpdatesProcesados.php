<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Idempotencia del webhook: Telegram puede reenviar el mismo update si
 * el bot tarda en responder. Reemplaza el archivo
 * .processed_updates.txt (últimos 200 ids) del bot legacy por una
 * tabla — se podan filas de más de un día en cada insert.
 */
class CreateBotUpdatesProcesados extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'update_id'   => ['type' => 'BIGINT', 'unsigned' => true],
            'procesado_en' => ['type' => 'DATETIME'],
        ]);
        $this->forge->addPrimaryKey('update_id');
        $this->forge->createTable('bot_updates_procesados', true);
    }

    public function down()
    {
        $this->forge->dropTable('bot_updates_procesados', true);
    }
}
