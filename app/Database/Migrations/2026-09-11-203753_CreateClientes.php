<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Clientes fiscales del estudio (los contribuyentes). Simplifica los
 * catálogos SI/NO del esquema legacy (cliente_iva, cliente_irp,
 * cliente_irp_rsp, cliente_estado) a columnas booleanas/enum directas —
 * no ganaban nada siendo tablas aparte. Las credenciales de los 6
 * portales fiscales se guardan cifradas (Cliente::cifrarCredenciales).
 */
class CreateClientes extends Migration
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
            'razon_social' => [
                'type'       => 'VARCHAR',
                'constraint' => 150,
            ],
            'ruc' => [
                'type'       => 'VARCHAR',
                'constraint' => 20,
                'null'       => true,
            ],
            'dv' => [
                'type'       => 'VARCHAR',
                'constraint' => 2,
                'null'       => true,
            ],
            'telefono' => [
                'type'       => 'VARCHAR',
                'constraint' => 40,
                'null'       => true,
            ],
            'correo' => [
                'type'       => 'VARCHAR',
                'constraint' => 150,
                'null'       => true,
            ],
            'iva_afecto' => [
                'type'       => 'TINYINT',
                'constraint' => 1,
                'default'    => 0,
            ],
            'iva_vto' => [
                'type'       => 'TINYINT',
                'constraint' => 2,
                'unsigned'   => true,
                'null'       => true,
                'comment'    => 'Día del mes de vencimiento de IVA',
            ],
            'irp_afecto' => [
                'type'       => 'TINYINT',
                'constraint' => 1,
                'default'    => 0,
            ],
            'irp_rsp_afecto' => [
                'type'       => 'TINYINT',
                'constraint' => 1,
                'default'    => 0,
            ],
            'estado' => [
                'type'       => 'ENUM',
                'constraint' => ['activo', 'inactivo'],
                'default'    => 'activo',
            ],
            // Credenciales de portales fiscales, cifradas at-rest (decisión §2.03).
            'marangatu_pass' => ['type' => 'TEXT', 'null' => true],
            'ips_rei_pass'   => ['type' => 'TEXT', 'null' => true],
            'siara_pass'     => ['type' => 'TEXT', 'null' => true],
            'hechauka_pass'  => ['type' => 'TEXT', 'null' => true],
            'mt_reop_pass'   => ['type' => 'TEXT', 'null' => true],
            'seprelad_pass'  => ['type' => 'TEXT', 'null' => true],
            'created_at'     => ['type' => 'DATETIME', 'null' => true],
            'updated_at'     => ['type' => 'DATETIME', 'null' => true],
            'deleted_at'     => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addPrimaryKey('id');
        $this->forge->addForeignKey('contador_id', 'contadores', 'id', '', 'CASCADE');
        $this->forge->addKey('estado');
        $this->forge->createTable('clientes', true);
    }

    public function down()
    {
        $this->forge->dropTable('clientes', true);
    }
}
