<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Suma 'presentar_talon' al ENUM `tipo` de marangatu_consultas (lo usa
 * MarangatuClient::registrarPresentacionTalonUnaVez(), el talón Form. 241
 * del registro mensual de comprobantes).
 */
class AddPresentarTalonATipoMarangatuConsultas extends Migration
{
    private const TIPOS_ANTES = [
        'cuenta_corriente', 'comprobantes_registrados', 'estado_cuenta', 'timbrados', 'consulta_completa',
        'imputacion_compras', 'imputacion_ventas', 'excel_comprobantes_registrados', 'presentar_dj_iva',
    ];

    public function up()
    {
        $this->forge->modifyColumn('marangatu_consultas', [
            'tipo' => [
                'name'       => 'tipo',
                'type'       => 'ENUM',
                'constraint' => [...self::TIPOS_ANTES, 'presentar_talon'],
                'null'       => false,
            ],
        ]);
    }

    public function down()
    {
        // Con el ENUM viejo esas filas no tienen tipo válido (en SQLite el
        // CHECK hace fallar la reconstrucción de la tabla).
        if ($this->db->DBDriver === 'SQLite3') {
            $this->db->table('marangatu_consultas')->where('tipo', 'presentar_talon')->delete();
        } else {
            $this->db->table('marangatu_consultas')->where('tipo', 'presentar_talon')->update(['tipo' => '']);
        }

        $this->forge->modifyColumn('marangatu_consultas', [
            'tipo' => [
                'name'       => 'tipo',
                'type'       => 'ENUM',
                'constraint' => self::TIPOS_ANTES,
                'null'       => false,
            ],
        ]);
    }
}
