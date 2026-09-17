<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Retención de IVA y Renta — el hueco #1 de la auditoría contra
 * Starsoft: un cliente que le compra a la empresa (venta) o un
 * proveedor al que la empresa le compra (compra) puede ser agente de
 * retención y quedarse con parte del IVA/Renta al pagar. Quien lo
 * sufre anota esa plata como un crédito a su favor contra la SET (en
 * ventas); quien retiene la anota como una deuda a pagar a la SET (en
 * compras) — por eso hacen falta cuentas DISTINTAS según la dirección,
 * no una sola "cuenta de retención" genérica (ver AsientoGenerador).
 *
 * Los montos son de carga manual (como en Starsoft: la persona tipea
 * lo que dice el comprobante de retención, no se calcula solo) —
 * `retencion_iva`/`retencion_renta` en comprobantes.
 *
 * Sin FK en las 4 cuentas nuevas de configuracion_contable, mismo
 * motivo ya documentado en AddDefaultsFormaPagoYCuentasAEmpresas:
 * agregar una FK a una tabla existente dispara en SQLite (tests) un
 * rebuild completo que rompe las FKs de otras tablas apuntando a la
 * tabla tocada — la validación `perteneceA` en la app ya cubre esto.
 */
class AddRetencionesAComprobantes extends Migration
{
    public function up()
    {
        $this->forge->addColumn('comprobantes', [
            'retencion_iva'   => ['type' => 'INT', 'constraint' => 14, 'default' => 0, 'after' => 'exento'],
            'retencion_renta' => ['type' => 'INT', 'constraint' => 14, 'default' => 0, 'after' => 'retencion_iva'],
        ]);

        $this->forge->addColumn('configuracion_contable', [
            'cuenta_retencion_iva_ventas_id'    => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'null' => true],
            'cuenta_retencion_renta_ventas_id'  => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'null' => true],
            'cuenta_retencion_iva_compras_id'   => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'null' => true],
            'cuenta_retencion_renta_compras_id' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'null' => true],
        ]);
    }

    public function down()
    {
        $this->forge->dropColumn('comprobantes', ['retencion_iva', 'retencion_renta']);
        $this->forge->dropColumn('configuracion_contable', [
            'cuenta_retencion_iva_ventas_id',
            'cuenta_retencion_renta_ventas_id',
            'cuenta_retencion_iva_compras_id',
            'cuenta_retencion_renta_compras_id',
        ]);
    }
}
