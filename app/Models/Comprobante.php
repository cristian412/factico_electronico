<?php

namespace App\Models;

class Comprobante extends TenantModel
{
    protected $table            = 'comprobantes';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = true;
    protected $deletedField     = 'deleted_at';
    protected $allowedFields    = [
        'contador_id',
        'empresa_id',
        'tipo_comprobante_id',
        'forma_pago_id',
        'tipo_registro',
        'identificador_tipo',
        'identificador',
        'razon_social',
        'concepto',
        'condicion_venta',
        'medio_generacion',
        'fecha_emision',
        'periodo',
        'timbrado',
        'numero_comprobante',
        'gravado_10',
        'gravado_5',
        'exento',
        'retencion_iva',
        'retencion_renta',
        'monto_inversion',
        'cuenta_inversion_id',
        'cuenta_grav_10_id',
        'cuenta_grav_5_id',
        'cuenta_exenta_id',
        'total',
        'afecta_iva',
        'afecta_ire',
        'afecta_irp',
        'moneda_extranjera',
        'no_imputa',
        'estado',
        'foto',
        'asiento_id',
        'origen',
        'estado_verificacion',
        'calidad_lectura',
        'motivo_rechazo',
        'motivo_rechazo_detalle',
        'lote_id',
        'cdc',
    ];

    protected $useTimestamps = true;
    protected $dateFormat    = 'datetime';
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';

    protected $beforeInsert = ['setTenantOnInsert', 'calcularTotal', 'derivarPeriodo'];
    protected $beforeUpdate = ['calcularTotal', 'derivarPeriodo'];

    /**
     * El total no se tipea: es la suma de los tres montos gravados.
     * También normaliza los tres a entero acá mismo (no solo para
     * sumar el total) — bug real: son NOT NULL DEFAULT 0 en la base,
     * pero un formulario que los deja en blanco manda '', y
     * ManejaCamposTrait ahora convierte los campos opcionales vacíos a
     * null (fix para selects de FK nullable, ver su docblock) — sin
     * esto, ese mismo null reventaba el insert acá ("Column 'gravado_5'
     * cannot be null"), porque la columna en sí no acepta null, solo
     * tiene un default que un valor explícito NULL no dispara.
     */
    protected function calcularTotal(array $row): array
    {
        $d = &$row['data'];

        foreach (['gravado_10', 'gravado_5', 'exento'] as $campo) {
            if (array_key_exists($campo, $d)) {
                $d[$campo] = (int) $d[$campo];
            }
        }

        if (array_key_exists('gravado_10', $d) || array_key_exists('gravado_5', $d) || array_key_exists('exento', $d)) {
            $d['total'] = (int) ($d['gravado_10'] ?? 0) + (int) ($d['gravado_5'] ?? 0) + (int) ($d['exento'] ?? 0);
        }

        return $row;
    }

    /** El período (AAAA-MM) se deriva de la fecha de emisión si no vino explícito. */
    protected function derivarPeriodo(array $row): array
    {
        if (! empty($row['data']['fecha_emision']) && empty($row['data']['periodo'])) {
            $row['data']['periodo'] = substr($row['data']['fecha_emision'], 0, 7);
        }

        return $row;
    }
}
