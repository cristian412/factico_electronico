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
        'regimen_renta',
        'default_afecta_iva',
        'default_afecta_ire',
        'default_afecta_irp',
        'default_moneda_extranjera',
        'default_no_imputa',
        'default_forma_pago_id',
        'default_cuenta_grav_10_id',
        'default_cuenta_grav_5_id',
        'default_cuenta_exenta_id',
        'default_cuenta_inversion_id',
        'sistema_carga',
        'estado',
        'color',
        'color_secundario',
        'logo_path',
        'color_fondo_sidebar',
        'opacidad_fondo_sidebar',
        'imagen_fondo_sidebar',
        'marangatu_pass',
        'marangatu_imputacion_automatica',
        'marangatu_obligacion_imputacion',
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

    /**
     * Próxima fecha de vencimiento de IVA a partir del día del mes
     * guardado en `iva_vto` (calendario perpetuo de la SET/DNIT según
     * terminación de RUC, ya autocompletado en el form), contando desde
     * hoy — usado por el dashboard del estudio para "próximos
     * vencimientos". Si el día no existe en el mes que toca (ej. 31 en
     * febrero), cae al último día de ese mes en vez de reventar.
     */
    public static function proximoVencimientoIva(array $fila): ?\DateTimeImmutable
    {
        if (empty($fila['iva_afecto']) || empty($fila['iva_vto'])) {
            return null;
        }

        $dia = (int) $fila['iva_vto'];
        $hoy = new \DateTimeImmutable('today');

        $candidato = self::proximoDiaHabil(self::fechaConDiaClamped($hoy->format('Y'), $hoy->format('n'), $dia));
        if ($candidato < $hoy) {
            $siguienteMes = $hoy->modify('first day of next month');
            $candidato    = self::proximoDiaHabil(self::fechaConDiaClamped($siguienteMes->format('Y'), $siguienteMes->format('n'), $dia));
        }

        return $candidato;
    }

    private static function fechaConDiaClamped(string $anio, string $mes, int $dia): \DateTimeImmutable
    {
        $ultimoDiaDelMes = (int) (new \DateTimeImmutable("{$anio}-{$mes}-01"))->format('t');

        return new \DateTimeImmutable(sprintf('%04d-%02d-%02d', $anio, $mes, min($dia, $ultimoDiaDelMes)));
    }

    /** Caché en memoria del catálogo de feriados — evita una consulta por cada empresa al listar "próximos vencimientos". */
    private static ?array $feriadosCache = null;

    /**
     * Si el vencimiento cae sábado, domingo o feriado nacional, se
     * traslada al primer día hábil siguiente (Res. SET/DNIT 01/2007 y
     * 38/2020) — corre día por día por si un feriado cae justo antes de
     * un fin de semana (o viceversa). Depende del catálogo `feriados`
     * (ver FeriadosSeeder); un feriado no cargado ahí simplemente no se
     * contempla, no revienta nada.
     */
    private static function proximoDiaHabil(\DateTimeImmutable $fecha): \DateTimeImmutable
    {
        if (self::$feriadosCache === null) {
            self::$feriadosCache = model(Feriado::class)->fechasCargadas();
        }

        while ((int) $fecha->format('N') >= 6 || isset(self::$feriadosCache[$fecha->format('Y-m-d')])) {
            $fecha = $fecha->modify('+1 day');
        }

        return $fecha;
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
