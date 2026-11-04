<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Caché propio de RUC → razón social, alimentado en vivo por
 * ConsultaContraparte cuando el servicio de la SET (consultaRuc)
 * encuentra uno que no estaba ni en el historial propio ni acá — así la
 * próxima vez que se tipee ese mismo RUC (de cualquier estudio, es
 * información pública objetiva) se resuelve local, sin pegarle de nuevo
 * a la SET. No reemplaza al padrón completo (factico_legacy.ruc, que
 * sigue sin importarse) sino que lo va construyendo orgánicamente con
 * el uso real, sin depender de importar el dump de 150MB. Global (no
 * tenant-scoped): el RUC de un contribuyente es el mismo para cualquier
 * estudio que lo consulte.
 */
class CreateRucConocidos extends Migration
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
            'identificador' => [
                'type'       => 'VARCHAR',
                'constraint' => 20,
                'comment'    => 'RUC completo con dígito verificador, formato numero-dv',
            ],
            'razon_social' => [
                'type'       => 'VARCHAR',
                'constraint' => 150,
            ],
            'fuente' => [
                'type'       => 'VARCHAR',
                'constraint' => 20,
                'default'    => 'set',
                'comment'    => 'De dónde salió este dato — hoy siempre "set" (consultaRuc)',
            ],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addPrimaryKey('id');
        $this->forge->addUniqueKey('identificador');
        $this->forge->createTable('ruc_conocidos', true);
    }

    public function down()
    {
        $this->forge->dropTable('ruc_conocidos', true);
    }
}
