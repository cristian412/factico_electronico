<?php

namespace App\Models;

use CodeIgniter\Model;

/**
 * Rastro por página de un ComprobanteLote — qué comprobante generó, o
 * por qué falló. Se llega siempre a través de un lote ya resuelto (igual
 * que asiento_detalles vía Asiento), así que no es TenantModel.
 */
class ComprobanteLotePagina extends Model
{
    protected $table            = 'comprobantes_lote_paginas';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $allowedFields    = [
        'lote_id',
        'numero_pagina',
        'comprobante_id',
        'estado',
        'error_mensaje',
    ];

    protected $useTimestamps = true;
    protected $dateFormat    = 'datetime';
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';
}
