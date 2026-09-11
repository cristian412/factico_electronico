<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Cabecera del asiento (Libro Diario). La numeración es correlativa
 * POR CLIENTE (como en cualquier software contable real) — la resuelve
 * Asiento::siguienteNumero(), no un auto_increment global.
 */
class CreateAsientos extends Migration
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
            'cliente_id' => [
                'type'       => 'INT',
                'constraint' => 10,
                'unsigned'   => true,
            ],
            'numero' => [
                'type'       => 'INT',
                'constraint' => 10,
                'unsigned'   => true,
                'comment'    => 'correlativo por cliente, no global',
            ],
            'fecha' => ['type' => 'DATE'],
            'concepto' => [
                'type'       => 'VARCHAR',
                'constraint' => 255,
            ],
            'origen_tipo' => [
                'type'       => 'ENUM',
                'constraint' => ['comprobante', 'manual'],
                'default'    => 'manual',
            ],
            'origen_id' => [
                'type'       => 'INT',
                'constraint' => 10,
                'unsigned'   => true,
                'null'       => true,
                'comment'    => 'id del comprobante que lo generó, si aplica',
            ],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
            'deleted_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addPrimaryKey('id');
        $this->forge->addForeignKey('contador_id', 'contadores', 'id', '', 'CASCADE');
        $this->forge->addForeignKey('cliente_id', 'clientes', 'id', '', 'CASCADE');
        $this->forge->addKey(['cliente_id', 'numero']);
        $this->forge->addKey(['cliente_id', 'fecha']);
        $this->forge->createTable('asientos', true);
    }

    public function down()
    {
        $this->forge->dropTable('asientos', true);
    }
}
