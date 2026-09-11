<?php

namespace App\Models;

use App\Libraries\TenantContext;
use CodeIgniter\Database\BaseBuilder;
use CodeIgniter\Model;

/**
 * Modelo base para todo lo que cuelga de un contador (tenant).
 *
 * Decisión de arquitectura §2.02 del plan: scoping automático a nivel de
 * modelo, para que ningún controller pueda "olvidarse" el WHERE y mezclar
 * datos entre estudios. Un modelo hijo que extienda esto:
 *
 *  - filtra automáticamente por `tenantColumn` en cualquier find/update/delete,
 *    mientras haya un tenant activo en TenantContext;
 *  - completa `tenantColumn` solo en los inserts donde no vino seteado.
 *
 * Si el scoping de una tabla llega por una FK indirecta (ej. una tabla que
 * cuelga de `clientes` y no tiene contador_id propio), el modelo hijo debe
 * resolverlo aparte y puede declarar `$tenantColumn = null`.
 */
abstract class TenantModel extends Model
{
    protected ?string $tenantColumn = 'contador_id';

    protected $beforeInsert = ['setTenantOnInsert'];

    public function builder(?string $table = null): BaseBuilder
    {
        $builder = parent::builder($table);

        $tenantId = TenantContext::get();

        if ($this->tenantColumn !== null && $tenantId !== null) {
            $builder->where($this->table . '.' . $this->tenantColumn, $tenantId);
        }

        return $builder;
    }

    protected function setTenantOnInsert(array $row): array
    {
        if ($this->tenantColumn === null) {
            return $row;
        }

        $tenantId = TenantContext::get();

        if ($tenantId !== null && empty($row['data'][$this->tenantColumn])) {
            $row['data'][$this->tenantColumn] = $tenantId;
        }

        return $row;
    }
}
