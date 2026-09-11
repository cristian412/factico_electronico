<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Catálogo de planes de suscripción. Vive en su propia tabla (en vez de
 * hardcodear los límites en `contadores`) para poder ajustar precios y
 * límites sin migraciones nuevas.
 */
class CreatePlanes extends Migration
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
            'slug' => [
                'type'       => 'VARCHAR',
                'constraint' => 40,
                'comment'    => 'Identificador estable, ej: starter, pro',
            ],
            'nombre' => [
                'type'       => 'VARCHAR',
                'constraint' => 80,
            ],
            'limite_clientes' => [
                'type'    => 'INT',
                'constraint' => 10,
                'unsigned' => true,
                'comment' => 'Cantidad máxima de clientes fiscales que puede cargar un contador en este plan',
            ],
            'precio_mensual_gs' => [
                'type'       => 'INT',
                'constraint' => 12,
                'unsigned'   => true,
                'null'       => true,
                'comment'    => 'Precio en guaraníes, null = a convenir/interno',
            ],
            'activo' => [
                'type'       => 'TINYINT',
                'constraint' => 1,
                'default'    => 1,
            ],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addPrimaryKey('id');
        $this->forge->addUniqueKey('slug');
        $this->forge->createTable('planes', true);
    }

    public function down()
    {
        $this->forge->dropTable('planes', true);
    }
}
