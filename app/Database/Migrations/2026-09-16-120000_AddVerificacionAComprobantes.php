<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Soporte para la pantalla Empresa → Período Fiscal: carga masiva de
 * comprobantes desde un PDF (uno por página) procesados con IA, con
 * una cola de verificación humana antes de contar para IVA.
 *
 * `origen` distingue de dónde salió el comprobante (carga manual de
 * siempre, lote de PDF nuevo, importación de Marangatú) porque cada
 * uno tiene una regla distinta de verificación — ver
 * `estado_verificacion` default 'aprobado': la carga manual y
 * Marangatú YA son datos revisados/oficiales (el usuario tipeó cada
 * campo, o es un registro directo de la SET), así que no tiene
 * sentido hacerlos pasar por la cola. Solo el importador de lote de
 * PDF inserta explícitamente 'pendiente' — es el único camino donde
 * la IA extrae datos sin que un humano los haya confirmado todavía.
 *
 * `estado` (el ENUM existente: cargado/ilegible/ruc_incorrecto/.../
 * anulado) NO se toca — es ortogonal, sigue siendo el flag manual
 * de siempre.
 *
 * Sin FK dura en `lote_id` (mismo motivo ya documentado en
 * AddRetencionesAComprobantes/AddConceptoAnulacionInversionAComprobantes:
 * una FK acá dispara en SQLite un rebuild de tabla que rompe FKs de
 * otras tablas apuntando a comprobantes).
 */
class AddVerificacionAComprobantes extends Migration
{
    public function up()
    {
        $this->forge->addColumn('comprobantes', [
            'origen' => [
                'type'       => 'ENUM',
                'constraint' => ['manual', 'pdf_lote', 'marangatu'],
                'null'       => false,
                'default'    => 'manual',
                'after'      => 'estado',
            ],
            'estado_verificacion' => [
                'type'       => 'ENUM',
                'constraint' => ['pendiente', 'aprobado', 'rechazado'],
                'null'       => false,
                'default'    => 'aprobado',
                'after'      => 'origen',
            ],
            'calidad_lectura' => [
                'type'       => 'ENUM',
                'constraint' => ['buena', 'mediocre', 'mala'],
                'null'       => true,
                'after'      => 'estado_verificacion',
            ],
            'motivo_rechazo' => [
                'type'       => 'ENUM',
                'constraint' => ['mal_escaneado', 'ilegible', 'otro_cliente', 'otra_empresa', 'es_kude', 'comprobante_defectuoso', 'otro'],
                'null'       => true,
                'after'      => 'calidad_lectura',
            ],
            'motivo_rechazo_detalle' => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true, 'after' => 'motivo_rechazo'],
            'lote_id' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'null' => true, 'after' => 'motivo_rechazo_detalle'],
            'cdc' => ['type' => 'VARCHAR', 'constraint' => 50, 'null' => true, 'after' => 'lote_id'],
        ]);
    }

    public function down()
    {
        $this->forge->dropColumn('comprobantes', [
            'origen', 'estado_verificacion', 'calidad_lectura', 'motivo_rechazo', 'motivo_rechazo_detalle', 'lote_id', 'cdc',
        ]);
    }
}
