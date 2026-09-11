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
        'cliente_id',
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

    /** El nivel es el largo del código — no se tipea, se deriva. */
    protected function calcularNivel(array $row): array
    {
        if (! empty($row['data']['codigo'])) {
            $row['data']['nivel'] = strlen((string) $row['data']['codigo']);
        }

        return $row;
    }

    public function paraCliente(int $clienteId): array
    {
        return $this->where('cliente_id', $clienteId)->orderBy('codigo')->findAll();
    }

    /** @return array<int, string> id => "código — nombre", solo las asignables (imputables) */
    public function paraSelect(int $clienteId): array
    {
        $filas    = $this->where('cliente_id', $clienteId)->where('asignable', 1)->orderBy('codigo')->findAll();
        $opciones = [];

        foreach ($filas as $fila) {
            $opciones[$fila['id']] = $fila['codigo'] . ' — ' . $fila['nombre'];
        }

        return $opciones;
    }

    public function tieneCuentas(int $clienteId): bool
    {
        return $this->where('cliente_id', $clienteId)->countAllResults() > 0;
    }

    /** Carga la plantilla base — no hace nada si el cliente ya tiene cuentas cargadas. */
    public function cargarPlantilla(int $clienteId): int
    {
        if ($this->tieneCuentas($clienteId)) {
            return 0;
        }

        $plantilla = require APPPATH . 'Database/Seeds/data/plan_cuentas_plantilla.php';
        $filas     = [];

        foreach ($plantilla as $cuenta) {
            $filas[] = [
                // explícito acá: insertBatch() no dispara beforeInsert por fila
                'contador_id' => TenantContext::get(),
                'cliente_id'  => $clienteId,
                'codigo'     => $cuenta['codigo'],
                'nombre'     => $cuenta['nombre'],
                'nivel'      => strlen($cuenta['codigo']),
                'naturaleza' => $cuenta['naturaleza'],
                'asignable'  => $cuenta['asignable'] ? 1 : 0,
            ];
        }

        $this->insertBatch($filas);

        return count($filas);
    }
}
