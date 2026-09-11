<?php

namespace App\Models;

use CodeIgniter\Model;

/** Catálogo global (no tenant-scoped): tipos de comprobante fiscal. */
class TipoComprobante extends Model
{
    protected $table         = 'tipos_comprobante';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $allowedFields = ['nombre'];
    protected $useTimestamps = true;
    protected $dateFormat    = 'datetime';
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';

    /** @return array<int, string> id => nombre, para un <select> */
    public function paraSelect(): array
    {
        return array_column($this->orderBy('nombre')->findAll(), 'nombre', 'id');
    }
}
