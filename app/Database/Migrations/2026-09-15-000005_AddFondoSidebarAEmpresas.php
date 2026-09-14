<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Mismas 3 columnas que AddFondoAvanzadoSidebarAContadores, ahora por
 * empresa: cuando estás "dentro" de una empresa, su propio fondo de
 * sidebar manda; si no eligió uno, cae al del estudio (ver el fallback
 * en 3 niveles en layout/shell.php), y si tampoco el estudio eligió uno,
 * al default de siempre.
 */
class AddFondoSidebarAEmpresas extends Migration
{
    public function up()
    {
        $this->forge->addColumn('empresas', [
            'color_fondo_sidebar' => [
                'type'       => 'VARCHAR',
                'constraint' => 7,
                'null'       => true,
                'after'      => 'logo_path',
            ],
            'opacidad_fondo_sidebar' => [
                'type'       => 'INT',
                'constraint' => 3,
                'null'       => true,
                'after'      => 'color_fondo_sidebar',
            ],
            'imagen_fondo_sidebar' => [
                'type'       => 'VARCHAR',
                'constraint' => 100,
                'null'       => true,
                'after'      => 'opacidad_fondo_sidebar',
            ],
        ]);
    }

    public function down()
    {
        $this->forge->dropColumn('empresas', ['color_fondo_sidebar', 'opacidad_fondo_sidebar', 'imagen_fondo_sidebar']);
    }
}
