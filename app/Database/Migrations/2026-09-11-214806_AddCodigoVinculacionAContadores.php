<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Código corto que el dueño del estudio genera desde el dashboard y
 * manda una vez por Telegram (/start CODIGO) para vincular un chat al
 * contador. Reusable: varios chats (staff distinto) pueden vincularse
 * con el mismo código.
 */
class AddCodigoVinculacionAContadores extends Migration
{
    public function up()
    {
        // Sin UNIQUE a nivel de columna a propósito: ALTER TABLE ADD UNIQUE
        // KEY no es portable entre MySQL y SQLite (los tests corren sobre
        // SQLite). La entropía del código generado alcanza para que una
        // colisión sea prácticamente imposible; Contador::generarCodigoVinculacion()
        // es lo que se encarga de generarlo.
        $this->forge->addColumn('contadores', [
            'codigo_vinculacion' => [
                'type'       => 'VARCHAR',
                'constraint' => 12,
                'null'       => true,
                'after'      => 'estado',
            ],
        ]);
    }

    public function down()
    {
        $this->forge->dropColumn('contadores', 'codigo_vinculacion');
    }
}
