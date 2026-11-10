<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Pedido de Cristian: el contribuyente ahora tiene cuenta propia (ver
 * CreateContribuyentes) y un panel donde sigue el trámite paso a paso, con
 * más granularidad que los 4 estados que había. También carga ahí, cifrada,
 * su contraseña de Marangatú para que el contador pueda gestionar la
 * inscripción en su nombre — nunca se guarda en claro ni se usa
 * automáticamente, solo la ve el contador manualmente (ver
 * ContribuyentesController::guardarClaveMarangatu /
 * PreinscripcionesRucController::verClaveMarangatu).
 *
 * `contribuyente_id` va SIN foreign key a propósito: un ALTER TABLE que
 * agrega columnas + FK a una tabla existente no es portable entre MySQL y
 * SQLite (los tests corren sobre SQLite) — mismo motivo que
 * codigo_vinculacion/api_key_preinscripciones en Contador. La integridad la
 * garantiza el código (ContribuyentesController/PreinscripcionesRucController
 * siempre validan el id antes de guardarlo), no la base.
 *
 * No hay datos reales todavía (proyecto en piloto), así que se reemplaza
 * el enum entero en vez de migrar valores viejos a nuevos.
 */
class ExpandirPreinscripcionesRuc extends Migration
{
    public function up()
    {
        $this->forge->modifyColumn('preinscripciones_ruc', [
            'estado' => [
                'name'       => 'estado',
                'type'       => 'ENUM',
                'constraint' => [
                    'iniciado',
                    'analizado_contador',
                    'presentado_dnit',
                    'en_analisis_dnit',
                    'aprobado_dnit',
                    'presentacion_personal',
                    'finalizado',
                    'rechazado',
                ],
                'default' => 'iniciado',
            ],
        ]);

        $this->forge->addColumn('preinscripciones_ruc', [
            'contribuyente_id' => [
                'type'       => 'INT',
                'constraint' => 10,
                'unsigned'   => true,
                'null'       => true,
                'after'      => 'contador_id',
            ],
            'clave_marangatu_cifrada' => [
                'type'    => 'TEXT',
                'null'    => true,
                'comment' => 'cifrada con el servicio Encryption de CI4 (encryption.key), nunca en claro',
            ],
        ]);
    }

    public function down()
    {
        $this->forge->dropColumn('preinscripciones_ruc', ['contribuyente_id', 'clave_marangatu_cifrada']);
        $this->forge->modifyColumn('preinscripciones_ruc', [
            'estado' => [
                'name'       => 'estado',
                'type'       => 'ENUM',
                'constraint' => ['pendiente', 'en_revision', 'enviado_a_marangatu', 'rechazado'],
                'default'    => 'pendiente',
            ],
        ]);
    }
}
