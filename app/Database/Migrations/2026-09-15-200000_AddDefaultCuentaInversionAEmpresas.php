<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Extiende los defaults de la pantalla de carga (ver
 * AddDefaultsFormaPagoYCuentasAEmpresas) con la cuenta de inversión
 * (activo fijo) — pedido explícito: que también tenga un valor por
 * defecto configurable por empresa en vez de elegirse a mano en cada
 * comprobante.
 *
 * Sin FK a propósito, mismo motivo que las columnas `default_cuenta_*`
 * de AddDefaultsFormaPagoYCuentasAEmpresas.
 */
class AddDefaultCuentaInversionAEmpresas extends Migration
{
    public function up()
    {
        $this->forge->addColumn('empresas', [
            'default_cuenta_inversion_id' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'null' => true, 'after' => 'default_cuenta_exenta_id'],
        ]);
    }

    public function down()
    {
        $this->forge->dropColumn('empresas', ['default_cuenta_inversion_id']);
    }
}
