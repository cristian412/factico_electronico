<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Suma 'imputacion_compras', 'imputacion_ventas' y
 * 'excel_comprobantes_registrados' al ENUM `tipo` de marangatu_consultas —
 * ver MarangatuClient::imputarComprobantes() y
 * ::descargarExcelComprobantesRegistrados(), usadas por
 * ProcesarComprobantesVirtualesMarangatu.
 */
class AddImputacionATipoMarangatuConsultas extends Migration
{
    public function up()
    {
        $this->db->query(
            "ALTER TABLE marangatu_consultas MODIFY COLUMN tipo "
            . "ENUM('cuenta_corriente', 'comprobantes_registrados', 'estado_cuenta', 'timbrados', 'consulta_completa', "
            . "'imputacion_compras', 'imputacion_ventas', 'excel_comprobantes_registrados') NOT NULL"
        );
    }

    public function down()
    {
        $this->db->query(
            "ALTER TABLE marangatu_consultas MODIFY COLUMN tipo "
            . "ENUM('cuenta_corriente', 'comprobantes_registrados', 'estado_cuenta', 'timbrados', 'consulta_completa') NOT NULL"
        );
    }
}
