<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Soporte para verificación de email al registrarse (link enviado por
 * correo) y recuperación de contraseña ("olvidé mi contraseña"). Los
 * tokens se guardan hasheados (sha256) — igual que password_hash con la
 * contraseña, nunca se persiste el valor que viaja por el link.
 */
class AddVerificacionYRecuperacionAUsuarios extends Migration
{
    public function up()
    {
        $this->forge->addColumn('usuarios', [
            'email_verificado_at' => [
                'type'    => 'DATETIME',
                'null'    => true,
                'after'   => 'ultimo_login_at',
            ],
            'email_verificacion_token' => [
                'type'       => 'VARCHAR',
                'constraint' => 64,
                'null'       => true,
                'after'      => 'email_verificado_at',
            ],
            'email_verificacion_expira' => [
                'type'  => 'DATETIME',
                'null'  => true,
                'after' => 'email_verificacion_token',
            ],
            'password_reset_token' => [
                'type'       => 'VARCHAR',
                'constraint' => 64,
                'null'       => true,
                'after'      => 'email_verificacion_expira',
            ],
            'password_reset_expira' => [
                'type'  => 'DATETIME',
                'null'  => true,
                'after' => 'password_reset_token',
            ],
        ]);
    }

    public function down()
    {
        $this->forge->dropColumn('usuarios', [
            'email_verificado_at',
            'email_verificacion_token',
            'email_verificacion_expira',
            'password_reset_token',
            'password_reset_expira',
        ]);
    }
}
