<?php

namespace App\Models;

/**
 * Empresa (contribuyente) de un contador — antes se llamaba "Cliente",
 * renombrada para liberar ese nombre: en el mapa de módulos,
 * "Cliente"/"Proveedor" va a significar los terceros con los que ESTA
 * empresa comercia, un concepto totalmente distinto. Ver la migración
 * RenombrarClientesAEmpresas.
 *
 * Las columnas de `$credenciales` se cifran al guardar y se descifran
 * al leer — nunca viajan en texto plano hacia o desde la base
 * (decisión §2.03).
 */
class Empresa extends TenantModel
{
    protected $table            = 'empresas';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = true;
    protected $deletedField     = 'deleted_at';
    protected $allowedFields    = [
        'contador_id',
        'razon_social',
        'ruc',
        'dv',
        'telefono',
        'correo',
        'iva_afecto',
        'iva_vto',
        'irp_afecto',
        'irp_rsp_afecto',
        'estado',
        'marangatu_pass',
        'ips_rei_pass',
        'siara_pass',
        'hechauka_pass',
        'mt_reop_pass',
        'seprelad_pass',
    ];

    protected $useTimestamps = true;
    protected $dateFormat    = 'datetime';
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';

    protected $beforeInsert = ['setTenantOnInsert', 'cifrarCredenciales'];
    protected $beforeUpdate = ['cifrarCredenciales'];
    protected $afterFind    = ['descifrarCredenciales'];

    /** Portales fiscales cuyas contraseñas se guardan cifradas. */
    private array $credenciales = [
        'marangatu_pass',
        'ips_rei_pass',
        'siara_pass',
        'hechauka_pass',
        'mt_reop_pass',
        'seprelad_pass',
    ];

    protected function cifrarCredenciales(array $row): array
    {
        $encrypter = service('encrypter');

        foreach ($this->credenciales as $campo) {
            if (! empty($row['data'][$campo])) {
                $row['data'][$campo] = base64_encode($encrypter->encrypt($row['data'][$campo]));
            }
        }

        return $row;
    }

    protected function descifrarCredenciales(array $row): array
    {
        if (empty($row['data'])) {
            return $row;
        }

        if (array_is_list($row['data'])) {
            foreach ($row['data'] as $i => $fila) {
                $row['data'][$i] = $this->descifrarFila($fila);
            }
        } else {
            $row['data'] = $this->descifrarFila($row['data']);
        }

        return $row;
    }

    private function descifrarFila(array $fila): array
    {
        $encrypter = service('encrypter');

        foreach ($this->credenciales as $campo) {
            if (empty($fila[$campo])) {
                continue;
            }

            try {
                $fila[$campo] = $encrypter->decrypt(base64_decode($fila[$campo]));
            } catch (\Throwable) {
                // clave de cifrado cambiada o dato corrupto: no reventar la pantalla por esto
                $fila[$campo] = null;
            }
        }

        return $fila;
    }
}
