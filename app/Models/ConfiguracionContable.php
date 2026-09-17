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
        'empresa_id',
        'cuenta_caja_id',
        'cuenta_bancos_id',
        'cuenta_proveedores_id',
        'cuenta_documentos_por_pagar_id',
        'cuenta_clientes_id',
        'cuenta_documentos_por_cobrar_id',
        'cuenta_iva_credito_10_id',
        'cuenta_iva_credito_5_id',
        'cuenta_iva_debito_10_id',
        'cuenta_iva_debito_5_id',
        'cuenta_retencion_iva_ventas_id',
        'cuenta_retencion_renta_ventas_id',
        'cuenta_retencion_iva_compras_id',
        'cuenta_retencion_renta_compras_id',
    ];

    protected $useTimestamps = true;
    protected $dateFormat    = 'datetime';
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';

    protected $beforeInsert = ['setTenantOnInsert'];

    public function paraEmpresa(int $empresaId): array
    {
        return $this->where('empresa_id', $empresaId)->first() ?? [];
    }

    /** Crea o actualiza la fila única de la empresa — nunca hay que pensar en "insert vs update" desde el controller. */
    public function guardarParaEmpresa(int $empresaId, array $datos): void
    {
        $existente = $this->where('empresa_id', $empresaId)->first();

        if ($existente) {
            $this->update($existente['id'], $datos);
        } else {
            $datos['empresa_id'] = $empresaId;
            $this->insert($datos);
        }
    }
}
