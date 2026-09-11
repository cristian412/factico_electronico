<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Archivo documental: PDFs por cliente y período (declaraciones de IVA,
 * certificados de cumplimiento tributario...). `archivo` guarda solo el
 * nombre en disco — el PDF vive en writable/uploads/documentos/{contador_id}/,
 * fuera de webroot, servido por DocumentosController::archivo() con el
 * scoping de tenant de siempre.
 */
class CreateDocumentos extends Migration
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
            'contador_id' => [
                'type'       => 'INT',
                'constraint' => 10,
                'unsigned'   => true,
            ],
            'cliente_id' => [
                'type'       => 'INT',
                'constraint' => 10,
                'unsigned'   => true,
            ],
            'tipo_documento_id' => [
                'type'       => 'INT',
                'constraint' => 10,
                'unsigned'   => true,
            ],
            'usuario_id' => [
                'type'       => 'INT',
                'constraint' => 10,
                'unsigned'   => true,
                'null'       => true,
                'comment'    => 'quién lo subió',
            ],
            'periodo' => [
                'type'       => 'VARCHAR',
                'constraint' => 7,
                'comment'    => 'AAAA-MM',
            ],
            'archivo' => [
                'type'       => 'VARCHAR',
                'constraint' => 255,
                'null'       => true,
            ],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
            'deleted_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addPrimaryKey('id');
        $this->forge->addForeignKey('contador_id', 'contadores', 'id', '', 'CASCADE');
        $this->forge->addForeignKey('cliente_id', 'clientes', 'id', '', 'CASCADE');
        $this->forge->addForeignKey('tipo_documento_id', 'tipos_documento', 'id', '', 'RESTRICT');
        $this->forge->addForeignKey('usuario_id', 'usuarios', 'id', '', 'SET NULL');
        $this->forge->addKey('periodo');
        $this->forge->createTable('documentos', true);
    }

    public function down()
    {
        $this->forge->dropTable('documentos', true);
    }
}
