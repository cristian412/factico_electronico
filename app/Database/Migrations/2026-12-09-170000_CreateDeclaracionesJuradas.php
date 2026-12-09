<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Registro de Declaraciones Juradas (hoy: IVA General, form. 120)
 * presentadas ante Marangatú — sea a mano (hoy) o por el botón automático
 * que use MarangatuClient::guardarDeclaracionPresentada() a futuro. Sirve
 * para mostrar "DJ presentada: N° ... el ..." en el período fiscal y para
 * no duplicar una presentación ya hecha.
 */
class CreateDeclaracionesJuradas extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'auto_increment' => true],
            'contador_id' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
            'empresa_id' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
            'periodo' => ['type' => 'CHAR', 'constraint' => 7], // AAAA-MM
            'impuesto' => ['type' => 'VARCHAR', 'constraint' => 10], // ej "211" (IVA General)
            'formulario' => ['type' => 'VARCHAR', 'constraint' => 20], // ej "120 V4"
            'numero_orden' => ['type' => 'VARCHAR', 'constraint' => 30], // numeroDocumento de Marangatú
            'control' => ['type' => 'VARCHAR', 'constraint' => 20, 'null' => true], // hash corto del comprobante
            'fecha_presentacion' => ['type' => 'DATETIME'],
            'presentado_por' => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true],
            'casillas' => ['type' => 'JSON', 'null' => true],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addPrimaryKey('id');
        $this->forge->addForeignKey('contador_id', 'contadores', 'id', '', 'CASCADE');
        $this->forge->addForeignKey('empresa_id', 'empresas', 'id', '', 'CASCADE');
        $this->forge->addUniqueKey(['empresa_id', 'periodo', 'impuesto']);
        $this->forge->createTable('declaraciones_juradas', true);
    }

    public function down()
    {
        $this->forge->dropTable('declaraciones_juradas', true);
    }
}
