<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Foto del comprobante escaneado, para la pantalla de carga
 * (imagen a la izquierda + formulario a la derecha). Se guarda solo el
 * nombre de archivo; vive en writable/uploads/comprobantes/{contador_id}/,
 * fuera de webroot, y se sirve por ComprobantesController::foto() con el
 * scoping de tenant de siempre.
 */
class AddFotoAComprobantes extends Migration
{
    public function up()
    {
        $this->forge->addColumn('comprobantes', [
            'foto' => [
                'type'       => 'VARCHAR',
                'constraint' => 255,
                'null'       => true,
                'after'      => 'estado',
            ],
        ]);
    }

    public function down()
    {
        $this->forge->dropColumn('comprobantes', 'foto');
    }
}
