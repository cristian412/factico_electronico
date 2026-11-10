<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Cuenta del contribuyente (la persona que quiere sacarse el RUC) en la app
 * pública factico-ruc-intake — no confundir con `usuarios` (staff del
 * estudio) ni con `contadores` (el tenant/estudio). Un contribuyente se
 * autentica con Google o con email+contraseña (NextAuth en el lado de
 * Vercel); cualquiera de los dos casos termina acá con una fila por email,
 * resuelta por ContribuyentesController. `password_hash` queda null para
 * cuentas que solo entraron con Google.
 */
class CreateContribuyentes extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id' => [
                'type'           => 'INT',
                'constraint'     => 10,
                'unsigned'       => true,
                'auto_increment' => true,
            ],
            'contador_id' => [
                'type'       => 'INT',
                'constraint' => 10,
                'unsigned'   => true,
                'comment'    => 'estudio cuyo link de inscripción usó para registrarse',
            ],
            'nombre' => [
                'type'       => 'VARCHAR',
                'constraint' => 150,
            ],
            'email' => [
                'type'       => 'VARCHAR',
                'constraint' => 150,
            ],
            'password_hash' => [
                'type'       => 'VARCHAR',
                'constraint' => 255,
                'null'       => true,
                'comment'    => 'null si solo entró con Google',
            ],
            'google_sub' => [
                'type'       => 'VARCHAR',
                'constraint' => 64,
                'null'       => true,
                'comment'    => 'id de cuenta de Google, si vinculó esa forma de entrar',
            ],
            'email_verificado_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
            'ultimo_login_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
            'deleted_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addPrimaryKey('id');
        $this->forge->addForeignKey('contador_id', 'contadores', 'id', '', 'CASCADE');
        // Sin UNIQUE a nivel de columna por el mismo motivo que
        // codigo_vinculacion/api_key_preinscripciones: portabilidad
        // MySQL/SQLite en los tests. ContribuyentesController valida
        // duplicados a mano antes de insertar.
        $this->forge->addKey('email');
        $this->forge->addKey('google_sub');
        $this->forge->createTable('contribuyentes', true);
    }

    public function down()
    {
        $this->forge->dropTable('contribuyentes', true);
    }
}
