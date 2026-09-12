<?php

namespace App\Models;

class Asiento extends TenantModel
{
    protected $table            = 'asientos';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = true;
    protected $deletedField     = 'deleted_at';
    protected $allowedFields    = [
        'contador_id',
        'empresa_id',
        'numero',
        'fecha',
        'concepto',
        'origen_tipo',
        'origen_id',
    ];

    protected $useTimestamps = true;
    protected $dateFormat    = 'datetime';
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';

    protected $beforeInsert = ['setTenantOnInsert'];

    public function paraEmpresa(int $empresaId): array
    {
        return $this->where('empresa_id', $empresaId)->orderBy('numero', 'DESC')->findAll();
    }

    public function siguienteNumero(int $empresaId): int
    {
        $ultimo = $this->where('empresa_id', $empresaId)->orderBy('numero', 'DESC')->first();

        return $ultimo ? ((int) $ultimo['numero'] + 1) : 1;
    }

    /** El asiento con sus líneas — lo que muestra el Libro Diario. */
    public function conDetalles(int $asientoId): ?array
    {
        $asiento = $this->find($asientoId);

        if (! $asiento) {
            return null;
        }

        $asiento['detalles'] = model(AsientoDetalle::class)->where('asiento_id', $asientoId)->orderBy('id')->findAll();

        return $asiento;
    }
}
