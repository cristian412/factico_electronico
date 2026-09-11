<?php

namespace App\Models;

use CodeIgniter\Model;

/**
 * Catálogo de planes de suscripción. No es de un tenant particular, es
 * compartido por todos.
 */
class Plan extends Model
{
    protected $table            = 'planes';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $allowedFields    = [
        'slug',
        'nombre',
        'limite_clientes',
        'precio_mensual_gs',
        'activo',
    ];

    protected $useTimestamps = true;
    protected $dateFormat    = 'datetime';
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';
}
