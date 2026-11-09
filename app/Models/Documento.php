<?php

namespace App\Models;

class Documento extends TenantModel
{
    protected $table            = 'documentos';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = true;
    protected $deletedField     = 'deleted_at';
    protected $allowedFields    = [
        'contador_id',
        'empresa_id',
        'tipo_documento_id',
        'usuario_id',
        'periodo',
        'observacion',
        'archivo',
        'hash',
    ];

    protected $useTimestamps = true;
    protected $dateFormat    = 'datetime';
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';

    protected $beforeInsert = ['setTenantOnInsert', 'generarHash'];

    /** El link público (/documentos/compartido/{hash}) usa esto en vez del id, que es predecible. */
    protected function generarHash(array $row): array
    {
        if (empty($row['data']['hash'])) {
            $row['data']['hash'] = bin2hex(random_bytes(16));
        }

        return $row;
    }
}
