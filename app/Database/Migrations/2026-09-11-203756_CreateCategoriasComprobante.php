<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Catálogo global de categorías de gasto/ingreso (agua, luz, combustible,
 * medicamentos...). Colapsa `com_categoria_tipo` + `com_categoria` del
 * esquema legacy en una sola tabla — `grupo` reemplaza a la tabla
 * separada de tipos, que no aportaba nada por sí sola.
 */
class CreateCategoriasComprobante extends Migration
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
            'grupo' => [
                'type'       => 'VARCHAR',
                'constraint' => 60,
            ],
            'nombre' => [
                'type'       => 'VARCHAR',
                'constraint' => 100,
            ],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addPrimaryKey('id');
        $this->forge->addKey('grupo');
        $this->forge->createTable('categorias_comprobante', true);
    }

    public function down()
    {
        $this->forge->dropTable('categorias_comprobante', true);
    }
}
