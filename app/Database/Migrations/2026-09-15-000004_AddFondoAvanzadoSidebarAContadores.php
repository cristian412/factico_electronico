<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Completa la personalización del fondo del sidebar: opacidad del color
 * (para poder hacerlo semitransparente, no solo sólido) e imagen de
 * fondo opcional (mismo patrón de archivo que el logo de empresa — ver
 * AddBrandingAEmpresas / EmpresasController::guardarLogoSiVino). Cuando
 * hay imagen, el color + opacidad actúan como velo encima para que el
 * texto del menú siga siendo legible sea cual sea la imagen.
 */
class AddFondoAvanzadoSidebarAContadores extends Migration
{
    public function up()
    {
        $this->forge->addColumn('contadores', [
            'opacidad_fondo_sidebar' => [
                'type'       => 'INT',
                'constraint' => 3,
                'null'       => true, // null = 100 (sólido), ver contador_opacidad_sidebar()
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
        $this->forge->dropColumn('contadores', ['opacidad_fondo_sidebar', 'imagen_fondo_sidebar']);
    }
}
