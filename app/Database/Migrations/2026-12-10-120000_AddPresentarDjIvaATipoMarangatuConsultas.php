<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Suma 'presentar_dj_iva' al ENUM `tipo` de marangatu_consultas (lo usa
 * MarangatuClient::registrarPresentacionDjUnaVez()). Sin esto MySQL guardaba
 * tipo='' y el control de "ya registrado" nunca encontraba el job, así que
 * un segundo polling podía volver a guardar la DJ y su PDF. Las filas que
 * ya quedaron con tipo='' (las que tienen job_id) se corrigen acá.
 */
class AddPresentarDjIvaATipoMarangatuConsultas extends Migration
{
    private const TIPOS_ANTES = [
        'cuenta_corriente', 'comprobantes_registrados', 'estado_cuenta', 'timbrados', 'consulta_completa',
        'imputacion_compras', 'imputacion_ventas', 'excel_comprobantes_registrados',
    ];

    public function up()
    {
        $this->forge->modifyColumn('marangatu_consultas', [
            'tipo' => [
                'name'       => 'tipo',
                'type'       => 'ENUM',
                'constraint' => [...self::TIPOS_ANTES, 'presentar_dj_iva'],
                'null'       => false,
            ],
        ]);

        $this->db->table('marangatu_consultas')
            ->where('tipo', '')
            ->like('parametros', '"job_id"')
            ->update(['tipo' => 'presentar_dj_iva']);
    }

    public function down()
    {
        // Con el ENUM viejo esas filas no tienen tipo válido (en SQLite el
        // CHECK hace fallar la reconstrucción de la tabla): se vuelven a ''
        // como estaban antes de esta migración donde se puede, y en SQLite
        // se borran.
        if ($this->db->DBDriver === 'SQLite3') {
            $this->db->table('marangatu_consultas')->where('tipo', 'presentar_dj_iva')->delete();
        } else {
            $this->db->table('marangatu_consultas')->where('tipo', 'presentar_dj_iva')->update(['tipo' => '']);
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
