<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * `marangatu_consultas`: una fila por cada llamada a la API de
 * integración con Marangatú (https://factico.com.py/marangatu/api/...,
 * ver login-service + MarangatuClient en el repo marangatu), sea
 * exitosa o no. Guarda la respuesta cruda (JSON tal cual la devolvió
 * Marangatú) para dejar auditoria de qué se descargó y cuándo —
 * todavía NO vuelca esos datos a `comprobantes` automaticamente (eso
 * queda para una vez que se confirme el mapeo de columnas del JSON de
 * "Comprobantes Registrados" contra un ejemplo real con filas, ver
 * MarangatuClient::consultarComprobantesRegistrados).
 */
class CreateMarangatuConsultas extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'auto_increment' => true],
            'contador_id' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
            'empresa_id' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
            'tipo' => ['type' => 'ENUM', 'constraint' => ['cuenta_corriente', 'comprobantes_registrados']],
            'parametros' => ['type' => 'TEXT', 'null' => true, 'comment' => 'JSON: tipo_registro/fecha_desde/fecha_hasta cuando aplica'],
            'exitoso' => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
            'respuesta' => ['type' => 'LONGTEXT', 'null' => true, 'comment' => 'JSON crudo devuelto por la API (o el mensaje de error)'],
            'duracion_ms' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'null' => true],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addPrimaryKey('id');
        $this->forge->addForeignKey('contador_id', 'contadores', 'id', '', 'CASCADE');
        $this->forge->addForeignKey('empresa_id', 'empresas', 'id', '', 'CASCADE');
        $this->forge->addKey(['empresa_id', 'tipo']);
        $this->forge->createTable('marangatu_consultas', true);
    }

    public function down()
    {
        $this->forge->dropTable('marangatu_consultas', true);
    }
}
