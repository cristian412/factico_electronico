<?php

namespace App\Models;

/** DJ presentadas ante Marangatú — ver migración CreateDeclaracionesJuradas. */
class DeclaracionJurada extends TenantModel
{
    protected $table            = 'declaraciones_juradas';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $allowedFields    = [
        'contador_id',
        'empresa_id',
        'periodo',
        'impuesto',
        'formulario',
        'numero_orden',
        'control',
        'fecha_presentacion',
        'presentado_por',
        'casillas',
    ];

    protected $useTimestamps = true;
    protected $dateFormat    = 'datetime';
    protected $createdField  = 'created_at';
    protected $updatedField  = '';
    protected array $casts   = ['casillas' => 'json-array'];
}
