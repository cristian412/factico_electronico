<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

/**
 * Tipos de comprobante fiscal según la SET paraguaya (viene de
 * cod_tipo_comprobante en el esquema legacy).
 */
class TiposComprobanteSeeder extends Seeder
{
    public function run()
    {
        $nombres = [
            'AUTOFACTURA',
            'BOLETA DE TRANSPORTE PÚBLICO DE PASAJEROS',
            'BOLETA DE VENTA',
            'BOLETA RESIMPLE',
            'BOLETOS DE LOTERÍAS, JUEGOS DE AZAR',
            'BOLETO O TICKET DE TRANSPORTE AÉREO',
            'DESPACHO DE IMPORTACIÓN',
            'ENTRADA A ESPECTÁCULOS PÚBLICOS',
            'FACTURA',
            'NOTA DE CRÉDITO',
            'NOTA DE DÉBITO',
            'TICKET MÁQUINA REGISTRADORA',
            'COMPROBANTE DE EGRESOS POR COMPRAS A CRÉDITO',
            'COMPROBANTE DEL EXTERIOR LEGALIZADO',
            'COMPROBANTE DE INGRESO POR VENTAS A CRÉDITO',
        ];

        foreach ($nombres as $nombre) {
            $existe = $this->db->table('tipos_comprobante')->where('nombre', $nombre)->get()->getRow();
            if (! $existe) {
                $this->db->table('tipos_comprobante')->insert([
                    'nombre'     => $nombre,
                    'created_at' => date('Y-m-d H:i:s'),
                    'updated_at' => date('Y-m-d H:i:s'),
                ]);
            }
        }
    }
}
