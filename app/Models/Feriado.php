<?php

namespace App\Models;

use CodeIgniter\Model;

/**
 * Catálogo de feriados nacionales — ver el docblock de la migración
 * CreateFeriados. Global (no tenant-scoped): no extiende TenantModel a
 * propósito, un feriado vale lo mismo para cualquier estudio.
 */
class Feriado extends Model
{
    protected $table         = 'feriados';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $allowedFields = ['fecha', 'descripcion'];

    protected $useTimestamps = true;
    protected $dateFormat    = 'datetime';
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';

    /** @return array<string, true> fechas 'YYYY-MM-DD' como claves, para chequeo O(1) */
    public function fechasCargadas(): array
    {
        return array_fill_keys(array_column($this->select('fecha')->findAll(), 'fecha'), true);
    }
}
