<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Segundo color de marca por empresa. `color` (ver AddBrandingAEmpresas)
 * pasa a leerse como "color primario"; este es el secundario, opcional
 * — si la empresa no eligió uno, el degradé --accent/--accent-2 del
 * shell colapsa a un solo color (ver empresa_color_secundario() en
 * branding_helper.php), así ninguna empresa existente cambia de aspecto
 * hasta que alguien elija uno a propósito.
 */
class AddColorSecundarioAEmpresas extends Migration
{
    public function up()
    {
        $this->forge->addColumn('empresas', [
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
        $this->forge->dropColumn('empresas', 'color_secundario');
    }
}
