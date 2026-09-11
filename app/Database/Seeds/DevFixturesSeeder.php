<?php

namespace App\Database\Seeds;

use App\Models\Contador;
use App\Models\Plan;
use App\Models\Usuario;
use CodeIgniter\Database\Seeder;

/**
 * Datos de prueba para desarrollo local: un estudio y su usuario dueño,
 * para tener un login funcionando mientras no existe todavía una pantalla
 * de alta de contadores. Nunca corre fuera de `development`.
 */
class DevFixturesSeeder extends Seeder
{
    public function run()
    {
        if (ENVIRONMENT !== 'development') {
            echo "Saltado: solo corre en development.\n";

            return;
        }

        $planes = model(Plan::class);
        $pro    = $planes->where('slug', 'pro')->first();

        if (! $pro) {
            echo "Falta el plan 'pro' — corré primero PlanesSeeder.\n";

            return;
        }

        $contadores = model(Contador::class);
        $contador   = $contadores->where('email_contacto', 'demo@factico.test')->first();

        if (! $contador) {
            $id = $contadores->insert([
                'razon_social'   => 'Estudio Demo',
                'email_contacto' => 'demo@factico.test',
                'plan_id'        => $pro['id'],
                'estado'         => 'activo',
            ]);
            $contador = $contadores->find($id);
            echo "Contador creado: #{$contador['id']} {$contador['razon_social']}\n";
        }

        $usuarios = model(Usuario::class);
        $usuario  = $usuarios->where('email', 'demo@factico.test')->first();

        if (! $usuario) {
            $usuarios->insert([
                'contador_id' => $contador['id'],
                'nombre'      => 'Cristian (demo)',
                'email'       => 'demo@factico.test',
                'password'    => 'factico-dev-2026',
                'rol'         => 'owner',
            ]);
            echo "Usuario creado: demo@factico.test / factico-dev-2026\n";
        } else {
            echo "Ya existía demo@factico.test, no se tocó.\n";
        }
    }
}
