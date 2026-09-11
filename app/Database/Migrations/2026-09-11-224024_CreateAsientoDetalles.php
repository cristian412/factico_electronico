<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Líneas del asiento. No lleva contador_id/cliente_id propio: siempre
 * se llega acá a través de un asiento ya resuelto (y scopeado), nunca
 * se lista de manera independiente entre clientes.
 */
class CreateAsientoDetalles extends Migration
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
            'asiento_id' => [
                'type'       => 'INT',
                'constraint' => 10,
                'unsigned'   => true,
            ],
            'cuenta_id' => [
                'type'       => 'INT',
                'constraint' => 10,
                'unsigned'   => true,
            ],
            'debe' => ['type' => 'INT', 'constraint' => 14, 'default' => 0],
            'haber' => ['type' => 'INT', 'constraint' => 14, 'default' => 0],
            'concepto' => [
                'type'       => 'VARCHAR',
                'constraint' => 255,
                'null'       => true,
            ],
        ]);
        $this->forge->addPrimaryKey('id');
        $this->forge->addForeignKey('asiento_id', 'asientos', 'id', '', 'CASCADE');
        $this->forge->addForeignKey('cuenta_id', 'cuentas_contables', 'id', '', 'RESTRICT');
        $this->forge->addKey('cuenta_id');
        $this->forge->createTable('asiento_detalles', true);
    }

    public function down()
    {
        $this->forge->dropTable('asiento_detalles', true);
    }
}
