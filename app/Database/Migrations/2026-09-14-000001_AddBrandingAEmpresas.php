<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Identidad visual por empresa (pase de diseño "nivel pro"): un color
 * curado de una paleta fija (no cualquier hex — ver EmpresasController)
 * y un logo opcional. Ambos alimentan --accent en el shell nuevo para
 * que entrar a una empresa "se sienta" esa empresa en todo el sistema.
 *
 * `color` guarda el hex tal cual (ej. "#2c5f8a"); si viene vacío el
 * shell cae al color de marca por defecto de FACTICO. `logo_path`
 * guarda solo el nombre de archivo — el archivo real vive fuera del
 * webroot, mismo patrón que documentos.archivo (ver DocumentosController).
 */
class AddBrandingAEmpresas extends Migration
{
    public function up()
    {
        $this->forge->addColumn('empresas', [
            'color' => [
                'type'       => 'VARCHAR',
                'constraint' => 7,
                'null'       => true,
                'after'      => 'estado',
            ],
            'logo_path' => [
                'type'       => 'VARCHAR',
                'constraint' => 100,
                'null'       => true,
                'after'      => 'color',
            ],
        ]);
    }

    public function down()
    {
        $this->forge->dropColumn('empresas', ['color', 'logo_path']);
    }
}
