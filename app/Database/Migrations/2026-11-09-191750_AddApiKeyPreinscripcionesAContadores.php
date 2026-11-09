<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Clave que identifica al contador (tenant) en POST
 * preinscripciones-ruc/recibir — la llama la app pública de captación de
 * datos para el alta de RUC (factico-ruc-intake, en Vercel), que no
 * tiene sesión de usuario. Mismo criterio que codigo_vinculacion de
 * Telegram: sin UNIQUE a nivel de columna por portabilidad MySQL/SQLite;
 * Contador::generarApiKeyPreinscripciones() se encarga de la entropía.
 */
class AddApiKeyPreinscripcionesAContadores extends Migration
{
    public function up()
    {
        $this->forge->addColumn('contadores', [
            'api_key_preinscripciones' => [
                'type'       => 'VARCHAR',
                'constraint' => 64,
                'null'       => true,
                'after'      => 'codigo_vinculacion',
            ],
        ]);
    }

    public function down()
    {
        $this->forge->dropColumn('contadores', 'api_key_preinscripciones');
    }
}
