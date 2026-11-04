<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Cache local de timbrados ACTIVOS por empresa, refrescado por el comando
 * `marangatu:actualizar-timbrados` (pensado para cron) — ver ese comando
 * y Dashboard::timbradosPorVencer(). Se guarda `fecha_fin_vigencia` (no
 * los días que faltan) para que el cálculo de "cuántos días faltan" siga
 * siendo correcto aunque el cron no corra ese día exacto.
 */
class CreateTimbradosMarangatu extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'auto_increment' => true],
            'contador_id' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
            'empresa_id' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
            'timbrado' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
            'ruc' => ['type' => 'VARCHAR', 'constraint' => 20, 'null' => true],
            'numero_autorizacion' => ['type' => 'VARCHAR', 'constraint' => 30, 'null' => true],
            'fecha_inicio_vigencia' => ['type' => 'DATE', 'null' => true],
            'fecha_fin_vigencia' => ['type' => 'DATE'],
            'estado' => ['type' => 'VARCHAR', 'constraint' => 30],
            'actualizado_at' => ['type' => 'DATETIME'],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addPrimaryKey('id');
        $this->forge->addForeignKey('contador_id', 'contadores', 'id', '', 'CASCADE');
        $this->forge->addForeignKey('empresa_id', 'empresas', 'id', '', 'CASCADE');
        $this->forge->addUniqueKey(['empresa_id', 'timbrado']);
        $this->forge->addKey('fecha_fin_vigencia');
        $this->forge->createTable('timbrados_marangatu', true);
    }

    public function down()
    {
        $this->forge->dropTable('timbrados_marangatu', true);
    }
}
