<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Solicitudes de inscripción al RUC recolectadas por la app pública
 * factico-ruc-intake (Next.js, Vercel) — ver
 * PreinscripcionesRucController::recibir(). `datos_json` guarda el
 * payload completo del wizard (Generales/Domicilio/Operaciones/
 * Relaciones/Establecimientos) tal cual lo arma esa app; cedula_archivo
 * y selfie_archivo son solo el nombre en disco, igual que
 * Documento::archivo (writable/uploads/preinscripciones-ruc/{contador_id}/{id}/).
 *
 * No hay FK a clientes/empresas: la persona todavía no es cliente del
 * estudio, recién lo es si el contador aprueba y da de alta el trámite.
 */
class CreatePreinscripcionesRuc extends Migration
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
            ],
            'estado' => [
                'type'       => 'ENUM',
                'constraint' => ['pendiente', 'en_revision', 'enviado_a_marangatu', 'rechazado'],
                'default'    => 'pendiente',
            ],
            'tipo_inscripcion' => [
                'type'       => 'VARCHAR',
                'constraint' => 20,
                'default'    => 'FISICO',
            ],
            'tipo_documento' => [
                'type'       => 'VARCHAR',
                'constraint' => 20,
            ],
            'numero_documento' => [
                'type'       => 'VARCHAR',
                'constraint' => 20,
            ],
            'nombres' => [
                'type'       => 'VARCHAR',
                'constraint' => 150,
                'null'       => true,
            ],
            'apellidos' => [
                'type'       => 'VARCHAR',
                'constraint' => 150,
                'null'       => true,
            ],
            'correo_principal' => [
                'type'       => 'VARCHAR',
                'constraint' => 150,
            ],
            'datos_json' => [
                'type' => 'TEXT',
            ],
            'cedula_archivo' => [
                'type'       => 'VARCHAR',
                'constraint' => 255,
                'null'       => true,
            ],
            'selfie_archivo' => [
                'type'       => 'VARCHAR',
                'constraint' => 255,
                'null'       => true,
            ],
            'observacion' => [
                'type' => 'TEXT',
                'null' => true,
            ],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
            'deleted_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addPrimaryKey('id');
        $this->forge->addForeignKey('contador_id', 'contadores', 'id', '', 'CASCADE');
        $this->forge->addKey('estado');
        $this->forge->addKey('numero_documento');
        $this->forge->createTable('preinscripciones_ruc', true);
    }

    public function down()
    {
        $this->forge->dropTable('preinscripciones_ruc', true);
    }
}
