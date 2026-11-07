<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/** Suma 'estado_cuenta' al ENUM `tipo` de marangatu_consultas — ver MarangatuClient::consultarEstadoCuenta(). */
class AddEstadoCuentaATipoMarangatuConsultas extends Migration
{
    // ALTER TABLE ... MODIFY COLUMN es sintaxis MySQL — rompía la
    // suite de tests (SQLite). $this->forge->modifyColumn() genera el
    // DDL correcto para cada driver (incluido el rebuild de tabla que
    // SQLite necesita para esto), así que da el mismo resultado en
    // MySQL sin esa dependencia.
    public function up()
    {
        $this->forge->modifyColumn('marangatu_consultas', [
            'tipo' => [
                'name' => 'tipo',
                'type' => 'ENUM',
                'constraint' => ['cuenta_corriente', 'comprobantes_registrados', 'estado_cuenta'],
                'null' => false,
            ],
        ]);
    }

    public function down()
    {
        $this->forge->modifyColumn('marangatu_consultas', [
            'tipo' => [
                'name' => 'tipo',
                'type' => 'ENUM',
                'constraint' => ['cuenta_corriente', 'comprobantes_registrados'],
                'null' => false,
            ],
        ]);
    }
}
