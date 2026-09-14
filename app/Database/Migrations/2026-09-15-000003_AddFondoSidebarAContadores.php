<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Color de fondo del panel lateral (sidebar) en sí — hasta acá "color
 * primario/secundario" solo pintaban acentos DENTRO del sidebar (ítem
 * activo, avatares); esto es el fondo del panel mismo, siempre oscuro
 * hasta ahora. El texto/bordes del sidebar se recalculan en CSS a partir
 * de este valor (--sidebar-fg, ver app.src.css) para que siga siendo
 * legible elija lo que elija.
 */
class AddFondoSidebarAContadores extends Migration
{
    public function up()
    {
        $this->forge->addColumn('contadores', [
            'color_fondo_sidebar' => [
                'type'       => 'VARCHAR',
                'constraint' => 7,
                'null'       => true,
                'after'      => 'color_secundario',
            ],
        ]);
    }

    public function down()
    {
        $this->forge->dropColumn('contadores', 'color_fondo_sidebar');
    }
}
