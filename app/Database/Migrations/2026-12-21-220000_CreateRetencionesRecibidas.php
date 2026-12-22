<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Retenciones que le hicieron a la empresa (Marangatú > "Ver retenciones
 * recibidas"). Van aparte de comprobantes.retencion_iva porque cuentan en
 * el mes de la RETENCIÓN, no en el de la venta, y la venta puede ser de
 * otro período o no estar cargada en FACTICO (caso real, 2026-12-21).
 */
class CreateRetencionesRecibidas extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id'                => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'auto_increment' => true],
            'contador_id'       => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
            'empresa_id'        => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
            'periodo'           => ['type' => 'CHAR', 'constraint' => 7], // AAAA-MM, por fecha de emisión de la retención
            'fecha_emision'     => ['type' => 'DATE'],
            'agente_ruc'        => ['type' => 'VARCHAR', 'constraint' => 20],
            'agente_nombre'     => ['type' => 'VARCHAR', 'constraint' => 200, 'null' => true],
            'timbrado'          => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => ''],
            'numero'            => ['type' => 'VARCHAR', 'constraint' => 30],
            'comprobante_venta' => ['type' => 'VARCHAR', 'constraint' => 30, 'null' => true],
            'iva'               => ['type' => 'BIGINT', 'default' => 0],
            'renta'             => ['type' => 'BIGINT', 'default' => 0],
            'created_at'        => ['type' => 'DATETIME', 'null' => true],
            'updated_at'        => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addPrimaryKey('id');
        // Sin claves foráneas: en producción contadores/empresas son MyISAM y
        // MariaDB rechaza la tabla (errno 150). Las demás tablas las declaran,
        // pero ahí nunca existieron de verdad.
        $this->forge->addUniqueKey(['empresa_id', 'agente_ruc', 'timbrado', 'numero'], 'retenciones_recibidas_unica');
        $this->forge->addKey(['empresa_id', 'periodo'], false, false, 'retenciones_recibidas_periodo');
        $this->forge->createTable('retenciones_recibidas', true);
    }

    public function down()
    {
        $this->forge->dropTable('retenciones_recibidas', true);
    }
}
