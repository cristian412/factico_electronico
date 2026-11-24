<?php

namespace App\Models;

class Cobro extends TenantModel
{
    protected $table            = 'cobros';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = true;
    protected $deletedField     = 'deleted_at';
    protected $allowedFields    = [
        'contador_id',
        'empresa_id',
        'monto',
        'fecha_pago',
        'forma_pago_id',
        'usuario_id',
        'cdc',
        'factura_emitida_en',
        'factura_error',
        'factura_hash',
    ];

    protected $useTimestamps = true;
    protected $dateFormat    = 'datetime';
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';

    protected $beforeInsert = ['setTenantOnInsert', 'generarFacturaHash'];

    /** El link público (/cobros/compartido/{hash}) usa esto en vez del id -- mismo patrón que Documento::hash. */
    protected function generarFacturaHash(array $row): array
    {
        if (empty($row['data']['factura_hash'])) {
            $row['data']['factura_hash'] = bin2hex(random_bytes(16));
        }

        return $row;
    }
}
