<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Identidad visual del estudio mismo (no de una empresa): el color que
 * ve el contador en el sidebar/header cuando está en una página de
 * "Estudio" (Dashboard, Empresas, Integraciones) sin ninguna empresa
 * activa. Mismas columnas y misma convención que AddBrandingAEmpresas /
 * AddColorSecundarioAEmpresas — ver contador_color()/contador_color_secundario()
 * en branding_helper.php.
 */
class AddBrandingAContadores extends Migration
{
    public function up()
    {
        $this->forge->addColumn('contadores', [
            'color' => [
                'type'       => 'VARCHAR',
                'constraint' => 7,
                'null'       => true,
                'after'      => 'estado',
            ],
            'color_secundario' => [
                'type'       => 'VARCHAR',
                'constraint' => 7,
                'null'       => true,
                'after'      => 'color',
            ],
        ]);
    }

    public function down()
    {
        $this->forge->dropColumn('contadores', ['color', 'color_secundario']);
    }
}
