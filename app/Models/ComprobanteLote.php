<?php

namespace App\Models;

/** Un PDF subido en la pantalla Empresa → Período Fiscal — ver App\Libraries\Comprobantes\LoteImportador. */
class ComprobanteLote extends TenantModel
{
    protected $table            = 'comprobantes_lotes';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $allowedFields    = [
        'contador_id',
        'empresa_id',
        'tipo_registro',
        'periodo',
        'archivo',
        'total_paginas',
        'estado',
    ];

    protected $useTimestamps = true;
    protected $dateFormat    = 'datetime';
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';
}
