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
    // Ver el docblock de AddEstadoCuentaATipoMarangatuConsultas: Forge en
    // vez de ALTER...MODIFY crudo (sintaxis MySQL, rompía la suite en SQLite).
    public function up()
    {
        $this->forge->modifyColumn('marangatu_consultas', [
            'tipo' => [
                'name' => 'tipo',
                'type' => 'ENUM',
                'constraint' => [
                    'cuenta_corriente', 'comprobantes_registrados', 'estado_cuenta', 'timbrados', 'consulta_completa',
                    'imputacion_compras', 'imputacion_ventas', 'excel_comprobantes_registrados',
                ],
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
                'constraint' => ['cuenta_corriente', 'comprobantes_registrados', 'estado_cuenta', 'timbrados', 'consulta_completa'],
                'null' => false,
            ],
        ]);
    }
}
