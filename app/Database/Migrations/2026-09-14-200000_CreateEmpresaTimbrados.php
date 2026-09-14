<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Timbrados/talonarios configurados por empresa para VENTAS — Cristian
 * pidió explícitamente que, al cargar una venta, timbrado + establecimiento
 * + punto de expedición + el siguiente número en orden salgan solos de
 * acá, en vez de tipearse cada vez (algo que sí sigue siendo manual en
 * compras, donde la contraparte es quien emite el comprobante).
 *
 * `proximo_numero` es el correlativo que se consume en
 * CargaComprobantesController::crear() — nunca se confía en lo que
 * mandó el formulario para una venta con timbrado configurado, se
 * resuelve siempre server-side (mismo criterio que `total`/`periodo`
 * en el modelo Comprobante). Un timbrado por (empresa, tipo de
 * comprobante) — si mañana hace falta más de un talonario activo a la
 * vez para el mismo tipo, esto necesita revisarse.
 */
class CreateEmpresaTimbrados extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id' => [
                'type'           => 'INT',
                'constraint'     => 10,
                'unsigned'       => true,
                'auto_increment' => true,
            ],
            'contador_id' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
            'empresa_id'  => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
            'tipo_comprobante_id' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
            'timbrado'            => ['type' => 'VARCHAR', 'constraint' => 8],
            'establecimiento'     => ['type' => 'VARCHAR', 'constraint' => 3],
            'punto_expedicion'    => ['type' => 'VARCHAR', 'constraint' => 3],
            'numero_desde'        => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
            'numero_hasta'        => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
            'proximo_numero'      => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
            'fecha_inicio_vigencia' => ['type' => 'DATE', 'null' => true],
            'fecha_fin_vigencia'    => ['type' => 'DATE', 'null' => true],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addPrimaryKey('id');
        $this->forge->addForeignKey('contador_id', 'contadores', 'id', '', 'CASCADE');
        $this->forge->addForeignKey('empresa_id', 'empresas', 'id', '', 'CASCADE');
        $this->forge->addForeignKey('tipo_comprobante_id', 'tipos_comprobante', 'id', '', 'CASCADE');
        $this->forge->addUniqueKey(['empresa_id', 'tipo_comprobante_id']);
        $this->forge->createTable('empresa_timbrados', true);
    }

    public function down()
    {
        $this->forge->dropTable('empresa_timbrados', true);
    }
}
