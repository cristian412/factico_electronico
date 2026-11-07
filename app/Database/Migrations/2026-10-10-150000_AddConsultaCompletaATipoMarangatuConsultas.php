<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/** Suma 'consulta_completa' al ENUM `tipo` de marangatu_consultas — ver MarangatuClient::obtenerEstadoConsultaTodo(). */
class AddConsultaCompletaATipoMarangatuConsultas extends Migration
{
    // Ver el docblock de AddEstadoCuentaATipoMarangatuConsultas: Forge en
    // vez de ALTER...MODIFY crudo (sintaxis MySQL, rompía la suite en SQLite).
    public function up()
    {
        $this->forge->modifyColumn('marangatu_consultas', [
            'tipo' => [
                'name' => 'tipo',
                'type' => 'ENUM',
                'constraint' => ['cuenta_corriente', 'comprobantes_registrados', 'estado_cuenta', 'timbrados', 'consulta_completa'],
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
                'constraint' => ['cuenta_corriente', 'comprobantes_registrados', 'estado_cuenta', 'timbrados'],
                'null' => false,
            ],
        ]);
    }
}
