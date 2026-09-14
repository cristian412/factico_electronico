<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Valores por defecto de "Afecta IVA/IRE/IRP", "Moneda extranjera" y
 * "No imputa" para la pantalla de carga de comprobantes — Cristian pidió
 * que estos 5 checkboxes salgan predefinidos de la configuración de la
 * empresa en vez de tocarse a mano en cada comprobante. Mismos defaults
 * que ya tenía Comprobante en su propia migración (afecta_iva=1, el
 * resto=0), para que una empresa sin configurar explícitamente se
 * comporte igual que antes.
 */
class AddDefaultsComprobanteAEmpresas extends Migration
{
    public function up()
    {
        $this->forge->addColumn('empresas', [
            'default_afecta_iva' => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1, 'after' => 'irp_rsp_afecto'],
            'default_afecta_ire' => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0, 'after' => 'default_afecta_iva'],
            'default_afecta_irp' => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0, 'after' => 'default_afecta_ire'],
            'default_moneda_extranjera' => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0, 'after' => 'default_afecta_irp'],
            'default_no_imputa' => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0, 'after' => 'default_moneda_extranjera'],
        ]);
    }

    public function down()
    {
        $this->forge->dropColumn('empresas', ['default_afecta_iva', 'default_afecta_ire', 'default_afecta_irp', 'default_moneda_extranjera', 'default_no_imputa']);
    }
}
