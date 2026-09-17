<?php

namespace App\Models;

use App\Libraries\TenantContext;

class CuentaContable extends TenantModel
{
    protected $table            = 'cuentas_contables';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = true;
    protected $deletedField     = 'deleted_at';
    protected $allowedFields    = [
        'contador_id',
        'empresa_id',
        'codigo',
        'nombre',
        'nivel',
        'naturaleza',
        'asignable',
        'moneda_extranjera',
        'usa_centro_costo',
        'cuenta_set',
    ];

    protected $useTimestamps = true;
    protected $dateFormat    = 'datetime';
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';

    protected $beforeInsert = ['setTenantOnInsert', 'calcularNivel'];
    protected $beforeUpdate = ['calcularNivel'];

    /**
     * El nivel no se tipea, se deriva del código: es la cantidad de
     * segmentos separados por punto (01.01.03.05.01 -> nivel 5; un
     * código sin puntos es siempre nivel 1, sea cual sea su largo —
     * el plan de cuentas por defecto usa "01", "02"... como códigos de
     * nivel 1, no dígitos crecientes como el esquema viejo).
     */
    public static function nivelDeCodigo(string $codigo): int
    {
        return substr_count($codigo, '.') + 1;
    }

    protected function calcularNivel(array $row): array
    {
        if (! empty($row['data']['codigo'])) {
            $row['data']['nivel'] = self::nivelDeCodigo((string) $row['data']['codigo']);
        }

        return $row;
    }

    public function paraEmpresa(int $empresaId): array
    {
        return $this->where('empresa_id', $empresaId)->orderBy('codigo')->findAll();
    }

    /** @return array<int, string> id => "código — nombre", solo las asignables (imputables) */
    public function paraSelect(int $empresaId): array
    {
        $filas    = $this->where('empresa_id', $empresaId)->where('asignable', 1)->orderBy('codigo')->findAll();
        $opciones = [];

        foreach ($filas as $fila) {
            $opciones[$fila['id']] = $fila['codigo'] . ' — ' . $fila['nombre'];
        }

        return $opciones;
    }

    public function tieneCuentas(int $empresaId): bool
    {
        return $this->where('empresa_id', $empresaId)->countAllResults() > 0;
    }

    /** Carga la plantilla base — no hace nada si la empresa ya tiene cuentas cargadas. */
    public function cargarPlantilla(int $empresaId): int
    {
        if ($this->tieneCuentas($empresaId)) {
            return 0;
        }

        $plantilla = require APPPATH . 'Database/Seeds/data/plan_cuentas_plantilla.php';
        $filas     = [];

        foreach ($plantilla as $cuenta) {
            $filas[] = [
                // explícito acá: insertBatch() no dispara beforeInsert por fila
                'contador_id' => TenantContext::get(),
                'empresa_id'  => $empresaId,
                'codigo'     => $cuenta['codigo'],
                'nombre'     => $cuenta['nombre'],
                'nivel'      => self::nivelDeCodigo($cuenta['codigo']),
                'naturaleza' => $cuenta['naturaleza'],
                'asignable'  => $cuenta['asignable'] ? 1 : 0,
            ];
        }

        $this->insertBatch($filas);

        return count($filas);
    }
}
