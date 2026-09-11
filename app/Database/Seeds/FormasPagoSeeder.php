<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

class FormasPagoSeeder extends Seeder
{
    public function run()
    {
        $nombres = ['Efectivo', 'Transferencia bancaria', 'Giro Tigo Money', 'Tarjeta de crédito', 'Tarjeta de débito', 'Cheque'];

        foreach ($nombres as $nombre) {
            $existe = $this->db->table('formas_pago')->where('nombre', $nombre)->get()->getRow();
            if (! $existe) {
                $this->db->table('formas_pago')->insert([
                    'nombre'     => $nombre,
                    'created_at' => date('Y-m-d H:i:s'),
                    'updated_at' => date('Y-m-d H:i:s'),
                ]);
            }
        }
    }
}
