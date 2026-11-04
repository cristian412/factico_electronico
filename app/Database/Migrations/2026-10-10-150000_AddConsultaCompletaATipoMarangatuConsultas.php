<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/** Suma 'consulta_completa' al ENUM `tipo` de marangatu_consultas — ver MarangatuClient::obtenerEstadoConsultaTodo(). */
class AddConsultaCompletaATipoMarangatuConsultas extends Migration
{
    public function up()
    {
        $this->db->query(
            "ALTER TABLE marangatu_consultas MODIFY COLUMN tipo "
            . "ENUM('cuenta_corriente', 'comprobantes_registrados', 'estado_cuenta', 'timbrados', 'consulta_completa') NOT NULL"
        );
    }

    public function down()
    {
        $this->db->query(
            "ALTER TABLE marangatu_consultas MODIFY COLUMN tipo "
            . "ENUM('cuenta_corriente', 'comprobantes_registrados', 'estado_cuenta', 'timbrados') NOT NULL"
        );
    }
}
