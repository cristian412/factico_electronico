<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Rediseño del card "Compras" (configuración contable) al formato de
 * Starsoft: una compra a crédito puede quedar como cuenta corriente
 * con el proveedor (Factura Crédito) o como un pagaré firmado
 * (Documentos por pagar) — dos pasivos distintos, no uno solo.
 *
 * Sin FK, mismo motivo ya documentado en AddRetencionesAComprobantes:
 * agregar una FK a esta tabla dispara en SQLite (tests) un rebuild
 * completo que rompe las FKs de otras tablas apuntando a ella — la
 * validación `perteneceA` en la app ya cubre esto.
 */
class AddCuentaDocumentosPorPagarAConfiguracionContable extends Migration
{
    public function up()
    {
        $this->forge->addColumn('configuracion_contable', [
            'cuenta_documentos_por_pagar_id' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'null' => true],
        ]);
    }

    public function down()
    {
        $this->forge->dropColumn('configuracion_contable', ['cuenta_documentos_por_pagar_id']);
    }
}
