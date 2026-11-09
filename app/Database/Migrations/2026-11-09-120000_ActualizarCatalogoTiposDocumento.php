<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Pedido de Cristian (2026-11-09): la tarjeta de "Declaración jurada
 * presentada" del período fiscal pasa a ser un módulo "Documentos" con
 * varios tipos posibles, no uno solo. Esto renombra los dos tipos que
 * ya existían (para no perder el vínculo con los documentos ya subidos,
 * que quedan atados por tipo_documento_id, no por nombre) y agrega los
 * tipos nuevos pedidos.
 */
class ActualizarCatalogoTiposDocumento extends Migration
{
    private const RENOMBRES = [
        'Declaración Jurada IVA' => 'Declaración Jurada',
        'Certificado de Cumplimiento Tributario (CCT)' => 'CCT',
    ];

    private const NUEVOS = [
        'Declaración Jurada Rectificativa',
        'Constancia Declaración RG 90',
        'Constancia de Actualización de Datos',
        'Recibo de pago de Impuestos o Multas',
    ];

    public function up()
    {
        foreach (self::RENOMBRES as $viejo => $nuevo) {
            $this->db->table('tipos_documento')->where('nombre', $viejo)->update(['nombre' => $nuevo]);
        }

        foreach (self::NUEVOS as $nombre) {
            $existe = $this->db->table('tipos_documento')->where('nombre', $nombre)->get()->getRow();
            if (! $existe) {
                $this->db->table('tipos_documento')->insert([
                    'nombre'     => $nombre,
                    'created_at' => date('Y-m-d H:i:s'),
                    'updated_at' => date('Y-m-d H:i:s'),
                ]);
            }
        }
    }

    public function down()
    {
        foreach (self::NUEVOS as $nombre) {
            $this->db->table('tipos_documento')->where('nombre', $nombre)->delete();
        }

        foreach (self::RENOMBRES as $viejo => $nuevo) {
            $this->db->table('tipos_documento')->where('nombre', $nuevo)->update(['nombre' => $viejo]);
        }
    }
}
