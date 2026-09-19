<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Qué pantalla usa esta empresa para "Cargar comprobante" — la de
 * siempre (label arriba del input, un campo por bloque) o el formato
 * denso pedido por Cristian (label a la izquierda, todos los campos
 * visibles sin scroll, al estilo Starsoft). Es puramente visual (mismo
 * <form>, mismos campos, mismo JS de OCR/SET/Enter — ver
 * .carga-entrada--densa en app.src.css) así que un solo campo alcanza,
 * sin tabla aparte.
 */
class AddSistemaCargaAEmpresas extends Migration
{
    public function up()
    {
        $this->forge->addColumn('empresas', [
            'sistema_carga' => [
                'type'       => 'ENUM',
                'constraint' => ['manual', 'nuevo'],
                'default'    => 'manual',
                'null'       => false,
                'after'      => 'default_cuenta_inversion_id',
            ],
        ]);
    }

    public function down()
    {
        $this->forge->dropColumn('empresas', 'sistema_carga');
    }
}
