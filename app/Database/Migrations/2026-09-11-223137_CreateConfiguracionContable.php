<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Cuentas por defecto de un cliente — la mitad "fija" de cada asiento
 * automático (ej. toda compra a crédito acredita Proveedores, toda
 * venta grava IVA Débito 10%). Un registro por cliente. La otra mitad
 * del asiento (a qué gasto/costo/ingreso imputar) sale de
 * imputaciones_contables, no de acá.
 */
class CreateConfiguracionContable extends Migration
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
            'cuenta_caja_id'             => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'null' => true],
            'cuenta_bancos_id'           => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'null' => true],
            'cuenta_proveedores_id'      => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'null' => true],
            'cuenta_clientes_id'         => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'null' => true],
            'cuenta_iva_credito_10_id'   => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'null' => true],
            'cuenta_iva_credito_5_id'    => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'null' => true],
            'cuenta_iva_debito_10_id'    => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'null' => true],
            'cuenta_iva_debito_5_id'     => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'null' => true],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addPrimaryKey('id');
        $this->forge->addForeignKey('contador_id', 'contadores', 'id', '', 'CASCADE');
        $this->forge->addForeignKey('cliente_id', 'clientes', 'id', '', 'CASCADE');
        $this->forge->addUniqueKey('cliente_id');
        foreach (['cuenta_caja_id', 'cuenta_bancos_id', 'cuenta_proveedores_id', 'cuenta_clientes_id', 'cuenta_iva_credito_10_id', 'cuenta_iva_credito_5_id', 'cuenta_iva_debito_10_id', 'cuenta_iva_debito_5_id'] as $columna) {
            $this->forge->addForeignKey($columna, 'cuentas_contables', 'id', '', 'SET NULL');
        }
        $this->forge->createTable('configuracion_contable', true);
    }

    public function down()
    {
        $this->forge->dropTable('configuracion_contable', true);
    }
}
