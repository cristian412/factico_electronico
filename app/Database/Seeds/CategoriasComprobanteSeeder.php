<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

/**
 * ~150 categorías reales, rescatadas de com_categoria/com_categoria_tipo
 * del esquema legacy (datos que Cristian ya había cargado a mano).
 */
class CategoriasComprobanteSeeder extends Seeder
{
    public function run()
    {
        $categorias = require __DIR__ . '/data/categorias_comprobante.php';

        foreach ($categorias as $categoria) {
            $existe = $this->db->table('categorias_comprobante')
                ->where('grupo', $categoria['grupo'])
                ->where('nombre', $categoria['nombre'])
                ->get()->getRow();

            if (! $existe) {
                $this->db->table('categorias_comprobante')->insert([
                    'grupo'      => $categoria['grupo'],
                    'nombre'     => $categoria['nombre'],
                    'created_at' => date('Y-m-d H:i:s'),
                    'updated_at' => date('Y-m-d H:i:s'),
                ]);
            }
        }
    }
}
