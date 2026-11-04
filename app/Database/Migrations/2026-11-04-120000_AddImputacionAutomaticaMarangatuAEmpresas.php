<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Bot mensual de "Imputar Comprobantes Virtuales/Electrónicos" (ver
 * ProcesarComprobantesVirtualesMarangatu): opt-in explícito por empresa
 * — el cron SOLO procesa las que tengan `marangatu_imputacion_automatica`
 * activo, nunca todas las que simplemente tengan clave de Marangatú
 * cargada. `marangatu_obligacion_imputacion` es el impuesto destino que
 * se togglea en el paso "Obligaciones Asociadas" de Marangatú (IVA
 * GENERAL / IRP-RSP / IRE / No Imputar) — depende del régimen real de
 * cada empresa, no se puede inferir con certeza de iva_afecto/irp_afecto/
 * regimen_renta, así que es un campo propio en vez de derivarlo.
 */
class AddImputacionAutomaticaMarangatuAEmpresas extends Migration
{
    public function up()
    {
        $this->forge->addColumn('empresas', [
            'marangatu_imputacion_automatica' => [
                'type'       => 'TINYINT',
                'constraint' => 1,
                'default'    => 0,
                'null'       => false,
                'after'      => 'marangatu_pass',
            ],
            'marangatu_obligacion_imputacion' => [
                'type'       => 'ENUM',
                'constraint' => ['iva_general', 'irp_rsp', 'ire', 'no_imputar'],
                'null'       => true,
                'after'      => 'marangatu_imputacion_automatica',
            ],
        ]);
    }

    public function down()
    {
        $this->forge->dropColumn('empresas', ['marangatu_imputacion_automatica', 'marangatu_obligacion_imputacion']);
    }
}
