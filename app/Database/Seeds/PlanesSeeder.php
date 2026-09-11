<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

class PlanesSeeder extends Seeder
{
    public function run()
    {
        $planes = [
            [
                'slug'              => 'starter',
                'nombre'            => 'Starter',
                'limite_clientes'   => 10,
                'precio_mensual_gs' => null,
                'activo'            => 1,
                'created_at'        => date('Y-m-d H:i:s'),
                'updated_at'        => date('Y-m-d H:i:s'),
            ],
            [
                'slug'              => 'pro',
                'nombre'            => 'Pro',
                'limite_clientes'   => 50,
                'precio_mensual_gs' => null,
                'activo'            => 1,
                'created_at'        => date('Y-m-d H:i:s'),
                'updated_at'        => date('Y-m-d H:i:s'),
            ],
        ];

        // upsert por slug: evita duplicar si el seeder corre más de una vez
        foreach ($planes as $plan) {
            $existente = $this->db->table('planes')->where('slug', $plan['slug'])->get()->getRow();
            if ($existente) {
                $this->db->table('planes')->where('slug', $plan['slug'])->update($plan);
            } else {
                $this->db->table('planes')->insert($plan);
            }
        }
    }
}
