<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

class TiposDocumentoSeeder extends Seeder
{
    public function run()
    {
        $nombres = [
            'Sin definir',
            'Declaración Jurada',
            'Declaración Jurada Rectificativa',
            'CCT',
            'Constancia Declaración RG 90',
            'Constancia de Actualización de Datos',
            'Recibo de pago de Impuestos o Multas',
            'Comunicación de Numeración utilizada y baja de documentos',
        ];

        foreach ($nombres as $nombre) {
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
}
