<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Catálogo de feriados nacionales de Paraguay — global (no
 * tenant-scoped), un feriado vale lo mismo para cualquier estudio. Lo
 * usa `Empresa::proximoVencimientoIva()` para correr el vencimiento de
 * IVA al siguiente día hábil cuando corresponde (Res. SET/DNIT 01/2007
 * y 38/2020), además de los fines de semana.
 *
 * `fecha` guarda el día en que efectivamente no se trabaja — para los
 * feriados "trasladables" (Día de los Héroes, Jura de la Constitución,
 * Batalla de Boquerón) eso es la fecha YA trasladada por decreto del
 * Poder Ejecutivo, no la fecha original de la ley. Ver FeriadosSeeder
 * para las fuentes de cada feriado 2026.
 */
class CreateFeriados extends Migration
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
            'fecha' => [
                'type' => 'DATE',
            ],
            'descripcion' => [
                'type'       => 'VARCHAR',
                'constraint' => 150,
            ],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addPrimaryKey('id');
        $this->forge->addUniqueKey('fecha');
        $this->forge->createTable('feriados', true);
    }

    public function down()
    {
        $this->forge->dropTable('feriados', true);
    }
}
