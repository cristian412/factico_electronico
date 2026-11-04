<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Régimen de renta (IRE) de la empresa ante la SET — General, SIMPLE o
 * RESIMPLE, mutuamente excluyentes, a diferencia de iva_afecto/
 * irp_afecto que son booleanos independientes. Se agrega para mostrar
 * las obligaciones de cada empresa como badges en el listado.
 */
class AddRegimenRentaAEmpresas extends Migration
{
    public function up()
    {
        $this->forge->addColumn('empresas', [
            'regimen_renta' => [
                'type'       => 'ENUM',
                'constraint' => ['ninguno', 'ire_general', 'ire_simple', 'ire_resimple'],
                'default'    => 'ninguno',
                'null'       => false,
                'after'      => 'irp_rsp_afecto',
            ],
        ]);
    }

    public function down()
    {
        $this->forge->dropColumn('empresas', 'regimen_renta');
    }
}
