<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Cristian pidió poder elegir, por comprobante, a qué cuenta del plan
 * de cuentas imputar cada balde de monto (gravado 10%, gravado 5%,
 * exento) — ej. la misma factura de compra puede repartirse entre
 * "Mercaderías" y "Bienes de Uso". Son 3 columnas nullable (no todo
 * comprobante necesita una elección manual — sin esto, sigue
 * resolviéndose por categoría como siempre, ver AsientoGenerador).
 */
class AddCuentasImputacionAComprobantes extends Migration
{
    public function up()
    {
        $this->forge->addColumn('comprobantes', [
            'cuenta_grav_10_id' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'null' => true, 'after' => 'exento'],
            'cuenta_grav_5_id'  => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'null' => true, 'after' => 'cuenta_grav_10_id'],
            'cuenta_exenta_id'  => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'null' => true, 'after' => 'cuenta_grav_5_id'],
        ]);

        // SQLite (tests): agregar una FK a una tabla existente fuerza un
        // rebuild completo (rename-a-temp -> create -> copy -> drop-temp,
        // ver Table::_alterTable) que acá rompe con "table not found" —
        // mismo tipo de problema ya documentado en
        // RenombrarClientesAEmpresas. El scoping real (tenant + `perteneceA`
        // en el controller) no depende de la FK, así que en SQLite se
        // omite sin perder nada — en MySQL real sí se crea.
        if ($this->db->DBDriver !== 'SQLite3') {
            $this->forge->addForeignKey('cuenta_grav_10_id', 'cuentas_contables', 'id', '', 'SET NULL');
            $this->forge->addForeignKey('cuenta_grav_5_id', 'cuentas_contables', 'id', '', 'SET NULL');
            $this->forge->addForeignKey('cuenta_exenta_id', 'cuentas_contables', 'id', '', 'SET NULL');
            $this->forge->processIndexes('comprobantes');
        }
    }

    public function down()
    {
        // SQLite (tests) no soporta DROP FOREIGN KEY suelto — ver el
        // patrón ya usado en RenombrarClientesAEmpresas para el mismo caso.
        if ($this->db->DBDriver !== 'SQLite3') {
            $this->forge->dropForeignKey('comprobantes', 'comprobantes_cuenta_grav_10_id_foreign');
            $this->forge->dropForeignKey('comprobantes', 'comprobantes_cuenta_grav_5_id_foreign');
            $this->forge->dropForeignKey('comprobantes', 'comprobantes_cuenta_exenta_id_foreign');
        }
        $this->forge->dropColumn('comprobantes', ['cuenta_grav_10_id', 'cuenta_grav_5_id', 'cuenta_exenta_id']);
    }
}
