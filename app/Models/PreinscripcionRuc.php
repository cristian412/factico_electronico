<?php

namespace App\Models;

class PreinscripcionRuc extends TenantModel
{
    protected $table            = 'preinscripciones_ruc';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = true;
    protected $deletedField     = 'deleted_at';
    protected $allowedFields    = [
        'contador_id',
        'estado',
        'tipo_inscripcion',
        'tipo_documento',
        'numero_documento',
        'nombres',
        'apellidos',
        'correo_principal',
        'datos_json',
        'cedula_archivo',
        'selfie_archivo',
        'observacion',
    ];

    protected $useTimestamps = true;
    protected $dateFormat    = 'datetime';
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';

    public const ESTADOS = [
        'pendiente'           => 'Pendiente',
        'en_revision'         => 'En revisión',
        'enviado_a_marangatu' => 'Enviado a Marangatú',
        'rechazado'           => 'Rechazado',
    ];
}
