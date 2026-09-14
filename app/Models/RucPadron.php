<?php

namespace App\Models;

use CodeIgniter\Model;

/**
 * Padrón real de RUC paraguayo, importado por fuera de las migraciones
 * (`ruc.sql`, un dump de ~150MB — no se versiona ni se carga con spark,
 * ver .gitignore) en la base `factico_legacy`. Es de solo lectura desde
 * la app: el usuario de DB de `default` tiene apenas SELECT ahí a
 * propósito (ver App\Config\Database::$legacy). No es un TenantModel —
 * es un catálogo global, no hay contador_id acá.
 */
class RucPadron extends Model
{
    protected $DBGroup          = 'legacy';
    protected $table            = 'ruc';
    protected $primaryKey       = 'id_ruc';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $allowedFields    = []; // solo lectura, nunca se inserta/actualiza desde acá

    /**
     * Busca por el número de RUC (sin el dígito verificador). Acepta
     * el identificador tal como se tipea en el form (con o sin "-dv");
     * si viene con guion, solo usa la parte antes del guion.
     */
    public function buscarPorRuc(string $identificador): ?array
    {
        $ruc = explode('-', trim($identificador), 2)[0];

        if ($ruc === '') {
            return null;
        }

        return $this->where('ruc', $ruc)->first();
    }
}
