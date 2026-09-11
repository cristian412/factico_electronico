<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * El panel que pidió Cristian: "compras -> gastos = cuenta X,
 * compras -> costos = cuenta Y". Por cliente, por tipo de registro
 * (compras/ventas/ingresos/egresos) y opcionalmente por categoría del
 * comprobante — con categoria_id null actúa como default de ese tipo
 * de registro cuando el comprobante no tiene una categoría más
 * específica mapeada.
 */
class CreateImputacionesContables extends Migration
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
            'tipo_registro' => [
                'type'       => 'ENUM',
                'constraint' => ['ventas', 'compras', 'ingresos', 'egresos'],
            ],
            'categoria_id' => [
                'type'       => 'INT',
                'constraint' => 10,
                'unsigned'   => true,
                'null'       => true,
                'comment'    => 'null = default de este tipo_registro para el cliente',
            ],
            'cuenta_id' => [
                'type'       => 'INT',
                'constraint' => 10,
                'unsigned'   => true,
            ],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addPrimaryKey('id');
        $this->forge->addForeignKey('contador_id', 'contadores', 'id', '', 'CASCADE');
        $this->forge->addForeignKey('cliente_id', 'clientes', 'id', '', 'CASCADE');
        $this->forge->addForeignKey('categoria_id', 'categorias_comprobante', 'id', '', 'CASCADE');
        $this->forge->addForeignKey('cuenta_id', 'cuentas_contables', 'id', '', 'CASCADE');
        $this->forge->addKey(['cliente_id', 'tipo_registro']);
        $this->forge->createTable('imputaciones_contables', true);
    }

    public function down()
    {
        $this->forge->dropTable('imputaciones_contables', true);
    }
}
