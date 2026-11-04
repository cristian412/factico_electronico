<?php

namespace App\Models;

use CodeIgniter\Model;

/**
 * Caché propio de RUC → razón social — ver el docblock de la migración
 * CreateRucConocidos. Global (no tenant-scoped): no extiende TenantModel
 * a propósito, un RUC vale lo mismo para cualquier estudio.
 */
class RucConocido extends Model
{
    protected $table         = 'ruc_conocidos';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $allowedFields = ['identificador', 'razon_social', 'fuente'];

    protected $useTimestamps = true;
    protected $dateFormat    = 'datetime';
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';

    public function buscarPorIdentificador(string $identificador): ?array
    {
        return $this->where('identificador', $identificador)->first();
    }

    /** Guarda (o pisa la razón social de) un RUC recién confirmado por la SET. */
    public function guardar(string $identificador, string $razonSocial, string $fuente = 'set'): void
    {
        $existente = $this->where('identificador', $identificador)->first();

        $datos = ['identificador' => $identificador, 'razon_social' => $razonSocial, 'fuente' => $fuente];

        if ($existente) {
            $this->update($existente['id'], $datos);
        } else {
            $this->insert($datos);
        }
    }
}
