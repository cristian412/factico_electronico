<?php

namespace App\Models;

class ImputacionContable extends TenantModel
{
    protected $table            = 'imputaciones_contables';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $allowedFields    = [
        'contador_id',
        'cliente_id',
        'tipo_registro',
        'categoria_id',
        'cuenta_id',
    ];

    protected $useTimestamps = true;
    protected $dateFormat    = 'datetime';
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';

    protected $beforeInsert = ['setTenantOnInsert'];

    public function paraCliente(int $clienteId): array
    {
        return $this->where('cliente_id', $clienteId)->orderBy('tipo_registro')->findAll();
    }

    /**
     * Resuelve a qué cuenta imputar un comprobante: busca la
     * imputación de esa categoría puntual y, si no hay, la que quedó
     * marcada como default (categoria_id null) para el tipo_registro.
     */
    public function resolverCuenta(int $clienteId, string $tipoRegistro, ?int $categoriaId): ?int
    {
        if ($categoriaId !== null) {
            $especifica = $this->where('cliente_id', $clienteId)
                ->where('tipo_registro', $tipoRegistro)
                ->where('categoria_id', $categoriaId)
                ->first();

            if ($especifica) {
                return (int) $especifica['cuenta_id'];
            }
        }

        $porDefecto = $this->where('cliente_id', $clienteId)
            ->where('tipo_registro', $tipoRegistro)
            ->where('categoria_id', null)
            ->first();

        return $porDefecto ? (int) $porDefecto['cuenta_id'] : null;
    }
}
