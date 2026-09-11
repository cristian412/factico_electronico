<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Cola de trabajos pesados del bot (M11). El propio bot legacy tenía
 * este comentario en el webhook: "responder rápido a Telegram... si
 * el bot tarda (OpenAI + SET + varios sendMessage) sin devolver
 * respuesta, Telegram interpreta que falló y reintenta" — y lo
 * resolvía con fastcgi_finish_request(), que solo funciona bajo
 * PHP-FPM y sigue atado al mismo request. Acá el webhook solo encola
 * y responde al toque; un worker aparte (spark bot:procesar-cola,
 * pensado para correr por cron) hace el trabajo lento.
 *
 * No es TenantModel: como bot_vinculaciones/bot_sesiones, se resuelve
 * por chat_id antes de saber a qué contador pertenece.
 */
class CreateBotTrabajos extends Migration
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
            'tipo' => [
                'type'       => 'ENUM',
                'constraint' => ['procesar_foto'],
                'default'    => 'procesar_foto',
            ],
            'payload' => [
                'type' => 'TEXT',
                'comment' => 'JSON — ej. {"file_id": "..."}',
            ],
            'estado' => [
                'type'       => 'ENUM',
                'constraint' => ['pendiente', 'procesando', 'completado', 'error'],
                'default'    => 'pendiente',
            ],
            'intentos' => [
                'type'       => 'TINYINT',
                'constraint' => 3,
                'unsigned'   => true,
                'default'    => 0,
            ],
            'error_mensaje' => [
                'type' => 'VARCHAR',
                'constraint' => 255,
                'null' => true,
            ],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addPrimaryKey('id');
        $this->forge->addKey(['estado', 'id']);
        $this->forge->createTable('bot_trabajos', true);
    }

    public function down()
    {
        $this->forge->dropTable('bot_trabajos', true);
    }
}
