<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Cobros a clientes del estudio (M12). Reusa formas_pago (Fase 2) en
 * vez de reimplementarlo — el mismo catálogo sirve para cómo paga un
 * proveedor y cómo paga un cliente al estudio.
 */
class CreateCobros extends Migration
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
            'monto' => [
                'type'       => 'INT',
                'constraint' => 14,
                'comment'    => 'Guaraníes',
            ],
            'fecha_pago' => ['type' => 'DATE'],
            'forma_pago_id' => [
                'type'       => 'INT',
                'constraint' => 10,
                'unsigned'   => true,
                'null'       => true,
            ],
            'usuario_id' => [
                'type'       => 'INT',
                'constraint' => 10,
                'unsigned'   => true,
                'null'       => true,
                'comment'    => 'quién lo registró',
            ],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
            'deleted_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addPrimaryKey('id');
        $this->forge->addForeignKey('contador_id', 'contadores', 'id', '', 'CASCADE');
        $this->forge->addForeignKey('cliente_id', 'clientes', 'id', '', 'CASCADE');
        $this->forge->addForeignKey('forma_pago_id', 'formas_pago', 'id', '', 'SET NULL');
        $this->forge->addForeignKey('usuario_id', 'usuarios', 'id', '', 'SET NULL');
        $this->forge->addKey('fecha_pago');
        $this->forge->createTable('cobros', true);
    }

    public function down()
    {
        $this->forge->dropTable('cobros', true);
    }
}
