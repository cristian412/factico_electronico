<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Datos de la Factura Electrónica (e-Kuatia'i) emitida por un cobro, vía el
 * servicio externo ekuatia-emisor (ver App\Libraries\Integraciones\EkuatiaEmisorClient).
 */
class AddFacturaElectronicaACobros extends Migration
{
    public function up()
    {
        $this->forge->addColumn('cobros', [
            'cdc' => [
                'type'       => 'VARCHAR',
                'constraint' => 60,
                'null'       => true,
                'after'      => 'usuario_id',
            ],
            'factura_emitida_en' => [
                'type'  => 'DATETIME',
                'null'  => true,
                'after' => 'cdc',
            ],
            'factura_error' => [
                'type'  => 'TEXT',
                'null'  => true,
                'after' => 'factura_emitida_en',
            ],
        ]);
    }

    public function down()
    {
        $this->forge->dropColumn('cobros', ['cdc', 'factura_emitida_en', 'factura_error']);
    }
}
