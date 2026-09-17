<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * El plan de cuentas real que carga esta migración como plantilla
 * (Estados Financieros estilo DNIT) usa códigos con puntos por nivel
 * (ej. "01.01.03.05.01", 14 caracteres) en vez de dígitos concatenados
 * — no entra en el VARCHAR(10) original.
 */
class WidenCuentasContablesCodigo extends Migration
{
    public function up()
    {
        $this->forge->modifyColumn('cuentas_contables', [
            'codigo' => [
                'name'       => 'codigo',
                'type'       => 'VARCHAR',
                'constraint' => 20,
                'comment'    => 'ej. 01.01.03.05.01 — el nivel se cuenta por segmentos separados por punto',
            ],
        ]);
    }

    public function down()
    {
        $this->forge->modifyColumn('cuentas_contables', [
            'codigo' => [
                'name'       => 'codigo',
                'type'       => 'VARCHAR',
                'constraint' => 10,
                'comment'    => 'ej. 11111 — el largo define el nivel (1 a 5)',
            ],
        ]);
    }
}
