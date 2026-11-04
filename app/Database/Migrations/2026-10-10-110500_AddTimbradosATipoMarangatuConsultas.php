<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/** Suma 'timbrados' al ENUM `tipo` de marangatu_consultas — ver MarangatuClient::consultarTimbrados(). */
class AddTimbradosATipoMarangatuConsultas extends Migration
{
    public function up()
    {
        $this->db->query(
            "ALTER TABLE marangatu_consultas MODIFY COLUMN tipo "
            . "ENUM('cuenta_corriente', 'comprobantes_registrados', 'estado_cuenta', 'timbrados') NOT NULL"
        );
    }

    public function down()
    {
        $this->db->query(
            "ALTER TABLE marangatu_consultas MODIFY COLUMN tipo "
            . "ENUM('cuenta_corriente', 'comprobantes_registrados', 'estado_cuenta') NOT NULL"
        );
    }
}
