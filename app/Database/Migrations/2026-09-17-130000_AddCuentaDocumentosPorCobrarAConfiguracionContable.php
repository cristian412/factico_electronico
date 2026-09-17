<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Espejo de AddCuentaDocumentosPorPagarAConfiguracionContable pero del
 * lado de Ventas: una venta a crédito puede quedar como cuenta
 * corriente con el cliente (Factura Crédito → Clientes) o como un
 * pagaré recibido (Documentos por cobrar) — dos activos distintos.
 *
 * Sin FK, mismo motivo ya documentado en AddRetencionesAComprobantes.
 */
class AddCuentaDocumentosPorCobrarAConfiguracionContable extends Migration
{
    public function up()
    {
        $this->forge->addColumn('configuracion_contable', [
            'cuenta_documentos_por_cobrar_id' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'null' => true],
        ]);
    }

    public function down()
    {
        $this->forge->dropColumn('configuracion_contable', ['cuenta_documentos_por_cobrar_id']);
    }
}
