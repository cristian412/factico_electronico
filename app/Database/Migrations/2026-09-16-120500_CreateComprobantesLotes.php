<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * `comprobantes_lotes`: una fila por PDF subido en la pantalla Empresa →
 * Período Fiscal (1 página = 1 comprobante, ver App\Libraries\Pdf\DivisorPdf
 * y App\Libraries\Comprobantes\LoteImportador). `comprobantes_lote_paginas`
 * es el rastro por página — qué comprobante generó, o por qué falló —
 * para poder mostrar "12 páginas: 11 ok, 1 con error" sin perder cuál.
 */
class CreateComprobantesLotes extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'auto_increment' => true],
            'contador_id' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
            'empresa_id' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
            'tipo_registro' => ['type' => 'ENUM', 'constraint' => ['ventas', 'compras', 'ingresos', 'egresos']],
            'periodo' => ['type' => 'VARCHAR', 'constraint' => 7, 'comment' => 'AAAA-MM'],
            'archivo' => ['type' => 'VARCHAR', 'constraint' => 255, 'comment' => 'nombre del PDF guardado en writable/uploads/comprobantes_lotes/{contador_id}/'],
            'total_paginas' => ['type' => 'INT', 'constraint' => 5, 'default' => 0],
            'estado' => ['type' => 'ENUM', 'constraint' => ['procesando', 'completado'], 'default' => 'procesando'],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addPrimaryKey('id');
        $this->forge->addForeignKey('contador_id', 'contadores', 'id', '', 'CASCADE');
        $this->forge->addForeignKey('empresa_id', 'empresas', 'id', '', 'CASCADE');
        $this->forge->addKey('periodo');
        $this->forge->createTable('comprobantes_lotes', true);

        $this->forge->addField([
            'id' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'auto_increment' => true],
            'lote_id' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
            'numero_pagina' => ['type' => 'INT', 'constraint' => 5],
            // sin FK a comprobantes: mismo motivo ya documentado en
            // AddVerificacionAComprobantes (rebuild de tabla en SQLite).
            'comprobante_id' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'null' => true],
            'estado' => ['type' => 'ENUM', 'constraint' => ['pendiente', 'procesando', 'listo', 'error'], 'default' => 'pendiente'],
            'error_mensaje' => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addPrimaryKey('id');
        $this->forge->addForeignKey('lote_id', 'comprobantes_lotes', 'id', '', 'CASCADE');
        $this->forge->createTable('comprobantes_lote_paginas', true);
    }

    public function down()
    {
        $this->forge->dropTable('comprobantes_lote_paginas', true);
        $this->forge->dropTable('comprobantes_lotes', true);
    }
}
