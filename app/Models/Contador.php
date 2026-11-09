<?php

namespace App\Models;

/**
 * El tenant. No se scopea a sí mismo (tenantColumn = null): un contador ve
 * su propia fila por su id, no filtrando por otra columna.
 */
class Contador extends TenantModel
{
    protected ?string $tenantColumn = null;

    protected $table            = 'contadores';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = true;
    protected $deletedField     = 'deleted_at';
    protected $allowedFields    = [
        'razon_social',
        'ruc',
        'dv',
        'email_contacto',
        'telefono',
        'plan_id',
        'limite_clientes_override',
        'estado',
        'codigo_vinculacion',
        'api_key_preinscripciones',
        'color',
        'color_secundario',
        'color_fondo_sidebar',
        'opacidad_fondo_sidebar',
        'imagen_fondo_sidebar',
    ];

    protected $useTimestamps = true;
    protected $dateFormat    = 'datetime';
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';

    /**
     * Límite de clientes fiscales vigente para este contador: el override
     * puntual si tiene uno cargado, si no el límite de su plan.
     */
    public function limiteClientes(array $contador): int
    {
        if (! empty($contador['limite_clientes_override'])) {
            return (int) $contador['limite_clientes_override'];
        }

        $plan = model(Plan::class)->find($contador['plan_id']);

        return (int) ($plan['limite_clientes'] ?? 0);
    }

    /** Código corto para vincular un chat de Telegram (/start CODIGO). */
    public function generarCodigoVinculacion(int $contadorId): string
    {
        $codigo = strtoupper(bin2hex(random_bytes(4))); // ej. "A1B2C3D4"
        $this->update($contadorId, ['codigo_vinculacion' => $codigo]);

        return $codigo;
    }

    /**
     * Clave que la app pública factico-ruc-intake manda en el header
     * X-Api-Key de POST preinscripciones-ruc/recibir para identificarse
     * como este contador. Se regenera entera (no hay "varias claves por
     * contador" como con los chats de Telegram): una sola app/estudio la usa.
     */
    public function generarApiKeyPreinscripciones(int $contadorId): string
    {
        $clave = bin2hex(random_bytes(24));
        $this->update($contadorId, ['api_key_preinscripciones' => $clave]);

        return $clave;
    }
}
