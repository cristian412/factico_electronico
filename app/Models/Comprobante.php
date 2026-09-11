<?php

namespace App\Models;

class Comprobante extends TenantModel
{
    protected $table            = 'comprobantes';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = true;
    protected $deletedField     = 'deleted_at';
    protected $allowedFields    = [
        'contador_id',
        'cliente_id',
        'tipo_comprobante_id',
        'categoria_id',
        'forma_pago_id',
        'tipo_registro',
        'identificador_tipo',
        'identificador',
        'razon_social',
        'condicion_venta',
        'medio_generacion',
        'fecha_emision',
        'periodo',
        'timbrado',
        'numero_comprobante',
        'gravado_10',
        'gravado_5',
        'exento',
        'total',
        'afecta_iva',
        'afecta_ire',
        'afecta_irp',
        'moneda_extranjera',
        'no_imputa',
        'estado',
        'foto',
        'asiento_id',
    ];

    protected $useTimestamps = true;
    protected $dateFormat    = 'datetime';
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';

    protected $beforeInsert = ['setTenantOnInsert', 'calcularTotal', 'derivarPeriodo'];
    protected $beforeUpdate = ['calcularTotal', 'derivarPeriodo'];

    /** El total no se tipea: es la suma de los tres montos gravados. */
    protected function calcularTotal(array $row): array
    {
        $d = &$row['data'];

        if (array_key_exists('gravado_10', $d) || array_key_exists('gravado_5', $d) || array_key_exists('exento', $d)) {
            $d['total'] = (int) ($d['gravado_10'] ?? 0) + (int) ($d['gravado_5'] ?? 0) + (int) ($d['exento'] ?? 0);
        }

        return $row;
    }

    /** El período (AAAA-MM) se deriva de la fecha de emisión si no vino explícito. */
    protected function derivarPeriodo(array $row): array
    {
        if (! empty($row['data']['fecha_emision']) && empty($row['data']['periodo'])) {
            $row['data']['periodo'] = substr($row['data']['fecha_emision'], 0, 7);
        }

        return $row;
    }
}
