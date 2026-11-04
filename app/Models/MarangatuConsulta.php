<?php

namespace App\Models;

/** Auditoria de cada llamada a la API de Marangatú — ver docblock de la migración CreateMarangatuConsultas. */
class MarangatuConsulta extends TenantModel
{
    protected $table            = 'marangatu_consultas';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $allowedFields    = [
        'contador_id',
        'empresa_id',
        'tipo',
        'parametros',
        'exitoso',
        'respuesta',
        'duracion_ms',
    ];

    protected $useTimestamps = true;
    protected $dateFormat    = 'datetime';
    protected $createdField  = 'created_at';
    protected $updatedField  = ''; // sin updated_at: estas filas no se editan
}
