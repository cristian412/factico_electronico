<?php

namespace App\Models;

class ConfiguracionContable extends TenantModel
{
    protected $table            = 'configuracion_contable';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $allowedFields    = [
        'contador_id',
        'cliente_id',
        'cuenta_caja_id',
        'cuenta_bancos_id',
        'cuenta_proveedores_id',
        'cuenta_clientes_id',
        'cuenta_iva_credito_10_id',
        'cuenta_iva_credito_5_id',
        'cuenta_iva_debito_10_id',
        'cuenta_iva_debito_5_id',
    ];

    protected $useTimestamps = true;
    protected $dateFormat    = 'datetime';
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';

    protected $beforeInsert = ['setTenantOnInsert'];

    public function paraCliente(int $clienteId): array
    {
        return $this->where('cliente_id', $clienteId)->first() ?? [];
    }

    /** Crea o actualiza la fila única del cliente — nunca hay que pensar en "insert vs update" desde el controller. */
    public function guardarParaCliente(int $clienteId, array $datos): void
    {
        $existente = $this->where('cliente_id', $clienteId)->first();

        if ($existente) {
            $this->update($existente['id'], $datos);
        } else {
            $datos['cliente_id'] = $clienteId;
            $this->insert($datos);
        }
    }
}
