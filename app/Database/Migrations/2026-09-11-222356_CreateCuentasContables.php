<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Plan de cuentas — Fase 6, inspirado en la pantalla "Plan de Cuentas"
 * de Starsoft Millenium que pasó Cristian. Es POR CLIENTE, no por
 * contador: cada contribuyente tiene su propio plan, como en cualquier
 * software contable real (las cuentas de un cliente no tienen nada que
 * ver con las de otro, aunque los administre el mismo estudio).
 *
 * La jerarquía se lee del propio código (1 → 11 → 111 → 1111 → 11111,
 * como en la referencia) en vez de un parent_id — `nivel` es sólo el
 * largo del código, se recalcula solo.
 */
class CreateCuentasContables extends Migration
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
            'codigo' => [
                'type'       => 'VARCHAR',
                'constraint' => 10,
                'comment'    => 'ej. 11111 — el largo define el nivel (1 a 5)',
            ],
            'nombre' => [
                'type'       => 'VARCHAR',
                'constraint' => 150,
            ],
            'nivel' => [
                'type'       => 'TINYINT',
                'constraint' => 1,
                'comment'    => 'strlen(codigo), recalculado por el modelo',
            ],
            'naturaleza' => [
                'type'       => 'ENUM',
                'constraint' => ['deudora', 'acreedora'],
            ],
            'asignable' => [
                'type'       => 'TINYINT',
                'constraint' => 1,
                'default'    => 1,
                'comment'    => 'S/N de Starsoft: si NO, es cuenta de agrupación, no recibe imputaciones directas',
            ],
            'moneda_extranjera' => [
                'type'       => 'TINYINT',
                'constraint' => 1,
                'default'    => 0,
            ],
            'usa_centro_costo' => [
                'type'       => 'TINYINT',
                'constraint' => 1,
                'default'    => 0,
            ],
            'cuenta_set' => [
                'type'       => 'VARCHAR',
                'constraint' => 20,
                'null'       => true,
                'comment'    => 'mapeo al plan de cuentas SET (Estados Financieros Res. 49)',
            ],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
            'deleted_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addPrimaryKey('id');
        $this->forge->addForeignKey('contador_id', 'contadores', 'id', '', 'CASCADE');
        $this->forge->addForeignKey('cliente_id', 'clientes', 'id', '', 'CASCADE');
        $this->forge->addKey(['cliente_id', 'codigo']);
        $this->forge->createTable('cuentas_contables', true);
    }

    public function down()
    {
        $this->forge->dropTable('cuentas_contables', true);
    }
}
