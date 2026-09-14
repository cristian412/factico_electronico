<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Extiende los defaults de la pantalla de carga (ver
 * AddDefaultsComprobanteAEmpresas) con forma de pago y las 3 cuentas de
 * imputación por balde — Cristian pidió que también salgan de la
 * configuración de la empresa en vez de elegirse a mano en cada
 * comprobante.
 *
 * Sin FK a propósito (igual que las columnas de AddDefaultsComprobanteAEmpresas):
 * agregar una FK acá dispara en SQLite (tests) un rebuild completo de
 * la tabla que rompe las FKs de OTRAS tablas que apuntan a `empresas`
 * (comprobantes, cuentas_contables, etc. — mismo problema ya documentado
 * en RenombrarClientesAEmpresas y en AddCuentasImputacionAComprobantes).
 * `default_cuenta_*` además apunta al plan de cuentas DE ESA MISMA
 * empresa, así que una FK real acá no aportaría nada que la validación
 * `perteneceA` (ya usada en todo el sistema) no cubra en la app.
 */
class AddDefaultsFormaPagoYCuentasAEmpresas extends Migration
{
    public function up()
    {
        $this->forge->addColumn('empresas', [
            'default_forma_pago_id'    => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'null' => true, 'after' => 'default_no_imputa'],
            'default_cuenta_grav_10_id' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'null' => true, 'after' => 'default_forma_pago_id'],
            'default_cuenta_grav_5_id'  => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'null' => true, 'after' => 'default_cuenta_grav_10_id'],
            'default_cuenta_exenta_id'  => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'null' => true, 'after' => 'default_cuenta_grav_5_id'],
        ]);
    }

    public function down()
    {
        $this->forge->dropColumn('empresas', ['default_forma_pago_id', 'default_cuenta_grav_10_id', 'default_cuenta_grav_5_id', 'default_cuenta_exenta_id']);
    }
}
