<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

class TiposDocumentoSeeder extends Seeder
{
    public function run()
    {
        $nombres = ['Sin definir', 'Declaración Jurada IVA', 'Certificado de Cumplimiento Tributario (CCT)'];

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
