<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * El tenant: un estudio contable. Todo lo demás (usuarios de staff,
 * clientes fiscales y lo que cuelgue de ellos) se scopea a un contador_id
 * que en algún punto de su cadena de FKs llega hasta acá.
 */
class CreateContadores extends Migration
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
            'razon_social' => [
                'type'       => 'VARCHAR',
                'constraint' => 150,
            ],
            'ruc' => [
                'type'       => 'VARCHAR',
                'constraint' => 20,
                'null'       => true,
                'comment'    => 'RUC del propio estudio, sin DV',
            ],
            'dv' => [
                'type'       => 'VARCHAR',
                'constraint' => 2,
                'null'       => true,
            ],
            'email_contacto' => [
                'type'       => 'VARCHAR',
                'constraint' => 150,
            ],
            'telefono' => [
                'type'       => 'VARCHAR',
                'constraint' => 40,
                'null'       => true,
            ],
            'plan_id' => [
                'type'       => 'INT',
                'constraint' => 10,
                'unsigned'   => true,
            ],
            'limite_clientes_override' => [
                'type'       => 'INT',
                'constraint' => 10,
                'unsigned'   => true,
                'null'       => true,
                'comment'    => 'Si está seteado, pisa el límite del plan para este contador puntual',
            ],
            'estado' => [
                'type'       => 'ENUM',
                'constraint' => ['trial', 'activo', 'suspendido'],
                'default'    => 'trial',
            ],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
            'deleted_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addPrimaryKey('id');
        $this->forge->addForeignKey('plan_id', 'planes', 'id', '', 'RESTRICT');
        $this->forge->addKey('estado');
        $this->forge->createTable('contadores', true);
    }

    public function down()
    {
        $this->forge->dropTable('contadores', true);
    }
}
