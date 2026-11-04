<?php

namespace App\Models;

/** Cache de timbrados activos por empresa — ver migración CreateTimbradosMarangatu. */
class TimbradoMarangatu extends TenantModel
{
    protected $table            = 'timbrados_marangatu';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $allowedFields    = [
        'contador_id',
        'empresa_id',
        'timbrado',
        'ruc',
        'numero_autorizacion',
        'fecha_inicio_vigencia',
        'fecha_fin_vigencia',
        'estado',
        'actualizado_at',
    ];

    protected $useTimestamps = true;
    protected $dateFormat    = 'datetime';
    protected $createdField  = 'created_at';
    protected $updatedField  = ''; // "actualizado_at" se setea a mano en cada refresh, no es el updated_at de CI4
}
