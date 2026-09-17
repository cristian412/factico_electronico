<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Los otros dos puntos priorizados en la auditoría contra Starsoft:
 *
 * - `concepto`: texto libre por comprobante — hoy asiento_detalles tenía
 *   su propia columna concepto, pero se llenaba con un texto genérico
 *   ("Comprobante N — Razón social") que nadie podía editar. Si se
 *   carga, AsientoGenerador lo usa en vez del genérico.
 *
 * - `anulado` como estado real (no un valor de calidad de dato como los
 *   que ya había — ilegible, RUC incorrecto...): revierte el asiento
 *   generado (soft-delete, ya soportado por el modelo Asiento y ya
 *   filtrado en los 4 reportes de LibrosContablesController) sin poder
 *   volver a generarse solo. Ver CargaComprobantesController::anular().
 *
 * - `monto_inversion` + `cuenta_inversion_id`: el "[F8] Gast/Inv" de
 *   Starsoft — partir una compra entre gasto e inversión (bien de uso)
 *   dentro del mismo comprobante. Es de carga manual, no una cuenta
 *   por defecto de la empresa: qué cuenta de activo fijo corresponde
 *   (Rodados, Muebles y Útiles, Equipos...) varía comprobante a
 *   comprobante, no es un default fijo como caja/proveedores.
 */
class AddConceptoAnulacionInversionAComprobantes extends Migration
{
    public function up()
    {
        $this->forge->addColumn('comprobantes', [
            'concepto' => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true, 'after' => 'razon_social'],
            'monto_inversion' => ['type' => 'INT', 'constraint' => 14, 'default' => 0, 'after' => 'retencion_renta'],
            // sin FK, mismo motivo ya documentado en AddDefaultsFormaPagoYCuentasAEmpresas
            // y AddRetencionesAComprobantes: agregar una FK a una tabla
            // existente dispara en SQLite (tests) un rebuild completo que
            // rompe las FKs de otras tablas apuntando a comprobantes.
            'cuenta_inversion_id' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'null' => true, 'after' => 'monto_inversion'],
        ]);

        $this->forge->modifyColumn('comprobantes', [
            'estado' => [
                'name'       => 'estado',
                'type'       => 'ENUM',
                'constraint' => ['cargado', 'ilegible', 'ruc_incorrecto', 'incompleto', 'duplicado', 'otro_periodo', 'anulado'],
                'null'       => false,
                'default'    => 'cargado',
            ],
        ]);
    }

    public function down()
    {
        $this->forge->modifyColumn('comprobantes', [
            'estado' => [
                'name'       => 'estado',
                'type'       => 'ENUM',
                'constraint' => ['cargado', 'ilegible', 'ruc_incorrecto', 'incompleto', 'duplicado', 'otro_periodo'],
                'null'       => false,
                'default'    => 'cargado',
            ],
        ]);

        $this->forge->dropColumn('comprobantes', ['concepto', 'monto_inversion', 'cuenta_inversion_id']);
    }
}
