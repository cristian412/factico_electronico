<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Catálogo global (no tenant-scoped) de tipos de comprobante fiscal
 * paraguayo: factura, autofactura, nota de crédito, etc. Viene del
 * `cod_tipo_comprobante` legacy — se simplifica sacando la columna
 * "tipos" (a qué tipo de registro aplica cada uno); si hace falta
 * filtrar el select por eso, se agrega después.
 */
class CreateTiposComprobante extends Migration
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
        $this->forge->createTable('tipos_comprobante', true);
    }

    public function down()
    {
        $this->forge->dropTable('tipos_comprobante', true);
    }
}
