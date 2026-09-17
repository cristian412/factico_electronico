<?php

namespace App\Models;

/**
 * A qué cuenta del plan de cuentas imputar cada libro (compras/ventas/
 * ingresos/egresos) de una empresa — una fila por empresa+tipo_registro,
 * mismo patrón 1-a-1 que ConfiguracionContable. Antes tenía una
 * categoría de por medio (categoria_id, ver la migración
 * EliminarCategoriasComprobante); se sacó porque esa categorización era
 * la taxonomía de gastos personales del FACTICO legacy, no algo que
 * encaje con la contabilidad de una empresa — ahora se resuelve
 * siempre directo contra el plan de cuentas.
 */
class ImputacionContable extends TenantModel
{
    protected $table            = 'imputaciones_contables';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $allowedFields    = [
        'contador_id',
        'empresa_id',
        'tipo_registro',
        'cuenta_id',
    ];

    protected $useTimestamps = true;
    protected $dateFormat    = 'datetime';
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';

    protected $beforeInsert = ['setTenantOnInsert'];

    public function paraEmpresa(int $empresaId): array
    {
        return $this->where('empresa_id', $empresaId)->orderBy('tipo_registro')->findAll();
    }

    /** La cuenta configurada para ese libro de esta empresa, o null si no hay nada configurado todavía. */
    public function resolverCuenta(int $empresaId, string $tipoRegistro): ?int
    {
        $fila = $this->where('empresa_id', $empresaId)
            ->where('tipo_registro', $tipoRegistro)
            ->first();

        return $fila ? (int) $fila['cuenta_id'] : null;
    }

    /** Crea o actualiza la fila única de empresa+tipo_registro — nunca hay que pensar en "insert vs update" desde el controller. */
    public function guardarParaEmpresa(int $empresaId, string $tipoRegistro, ?int $cuentaId): void
    {
        $existente = $this->where('empresa_id', $empresaId)->where('tipo_registro', $tipoRegistro)->first();

        if (! $cuentaId) {
            if ($existente) {
                $this->delete($existente['id']);
            }

            return;
        }

        if ($existente) {
            $this->update($existente['id'], ['cuenta_id' => $cuentaId]);
        } else {
            $this->insert(['empresa_id' => $empresaId, 'tipo_registro' => $tipoRegistro, 'cuenta_id' => $cuentaId]);
        }
    }
}
