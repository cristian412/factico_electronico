<?php

namespace App\Models;

use CodeIgniter\Model;

/** Catálogo global (no tenant-scoped): categorías de gasto/ingreso. */
class CategoriaComprobante extends Model
{
    protected $table         = 'categorias_comprobante';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $allowedFields = ['grupo', 'nombre'];
    protected $useTimestamps = true;
    protected $dateFormat    = 'datetime';
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';

    /** @return array<int, string> id => "Grupo — nombre", para un <select> */
    public function paraSelect(): array
    {
        $filas    = $this->orderBy('grupo')->orderBy('nombre')->findAll();
        $opciones = [];

        foreach ($filas as $fila) {
            $opciones[$fila['id']] = $fila['grupo'] . ' — ' . $fila['nombre'];
        }

        return $opciones;
    }
}
