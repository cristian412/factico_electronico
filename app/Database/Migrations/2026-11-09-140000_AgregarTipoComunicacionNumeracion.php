<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/** Pedido de Cristian (2026-11-09): otro tipo de documento más para la tarjeta de Documentos del período. */
class AgregarTipoComunicacionNumeracion extends Migration
{
    private const NOMBRE = 'Comunicación de Numeración utilizada y baja de documentos';

    public function up()
    {
        $existe = $this->db->table('tipos_documento')->where('nombre', self::NOMBRE)->get()->getRow();

        if (! $existe) {
            $this->db->table('tipos_documento')->insert([
                'nombre'     => self::NOMBRE,
                'created_at' => date('Y-m-d H:i:s'),
                'updated_at' => date('Y-m-d H:i:s'),
            ]);
        }
    }

    public function down()
    {
        $this->db->table('tipos_documento')->where('nombre', self::NOMBRE)->delete();
    }
}
