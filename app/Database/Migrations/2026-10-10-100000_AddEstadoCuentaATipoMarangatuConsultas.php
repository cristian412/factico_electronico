<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/** Suma 'estado_cuenta' al ENUM `tipo` de marangatu_consultas — ver MarangatuClient::consultarEstadoCuenta(). */
class AddEstadoCuentaATipoMarangatuConsultas extends Migration
{
    public function up()
    {
        $this->db->query(
            "ALTER TABLE marangatu_consultas MODIFY COLUMN tipo "
            . "ENUM('cuenta_corriente', 'comprobantes_registrados', 'estado_cuenta') NOT NULL"
        );
    }

    public function down()
    {
        $this->db->query(
            "ALTER TABLE marangatu_consultas MODIFY COLUMN tipo "
            . "ENUM('cuenta_corriente', 'comprobantes_registrados') NOT NULL"
        );
    }
}
