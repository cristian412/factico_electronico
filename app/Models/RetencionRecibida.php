<?php

namespace App\Models;

/** Retenciones que le hicieron a la empresa — ver migración CreateRetencionesRecibidas. */
class RetencionRecibida extends TenantModel
{
    protected $table            = 'retenciones_recibidas';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $allowedFields    = [
        'contador_id',
        'empresa_id',
        'periodo',
        'fecha_emision',
        'agente_ruc',
        'agente_nombre',
        'timbrado',
        'numero',
        'comprobante_venta',
        'iva',
        'renta',
    ];

    protected $useTimestamps = true;
    protected $dateFormat    = 'datetime';
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';

    /** @return array{cantidad: int, iva: int} */
    public function totalesDelPeriodo(int $empresaId, string $periodo): array
    {
        $filas = $this->where('empresa_id', $empresaId)->where('periodo', $periodo)->findAll();

        return ['cantidad' => count($filas), 'iva' => (int) array_sum(array_column($filas, 'iva'))];
    }
}
