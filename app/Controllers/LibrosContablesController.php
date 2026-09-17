<?php

namespace App\Controllers;

use App\Libraries\TenantContext;
use App\Models\Empresa;
use App\Models\CuentaContable;
use CodeIgniter\Exceptions\PageNotFoundException;

/**
 * Los cuatro reportes que pidió Cristian sobre los asientos ya
 * generados (M17): Diario, Mayor, Balance de Sumas y Saldos, Estado
 * de Resultados. Son de solo lectura, así que van con consultas
 * directas (join asiento_detalles + asientos + cuentas_contables)
 * en vez de forzarlas a través de los modelos — pero siempre filtradas
 * también por contador_id, no solo empresa_id, aunque la empresa ya
 * "pertenece" a un solo contador — es la misma defensa en profundidad
 * que TenantModel aplica en todos lados.
 */
class LibrosContablesController extends BaseController
{
    public function diario($empresaId)
    {
        $empresa    = $this->empresaOFalla($empresaId);
        $contadorId = TenantContext::get();

        $asientos = db_connect()->table('asientos a')
            ->select('a.id, a.numero, a.fecha, a.concepto')
            ->where('a.empresa_id', $empresaId)
            ->where('a.contador_id', $contadorId)
            ->where('a.deleted_at', null)
            ->orderBy('a.fecha', 'ASC')
            ->orderBy('a.numero', 'ASC')
            ->get()->getResultArray();

        $cuentas = array_column(model(CuentaContable::class)->paraEmpresa((int) $empresaId), null, 'id');

        if ($asientos) {
            $ids      = array_column($asientos, 'id');
            $detalles = db_connect()->table('asiento_detalles')->whereIn('asiento_id', $ids)->orderBy('id')->get()->getResultArray();
            $porAsiento = [];
            foreach ($detalles as $d) {
                $porAsiento[$d['asiento_id']][] = $d;
            }
            foreach ($asientos as &$a) {
                $a['detalles'] = $porAsiento[$a['id']] ?? [];
            }
        }

        return view('libros_contables/diario', [
            'titulo'        => 'Libro Diario',
            'activeNav'     => 'diario',
            'empresa'       => $empresa,
            'empresaActiva' => $empresa,
            'asientos'      => $asientos,
            'cuentas'       => $cuentas,
        ]);
    }

    public function mayor($empresaId)
    {
        $empresa    = $this->empresaOFalla($empresaId);
        $contadorId = TenantContext::get();

        $movimientos = db_connect()->table('asiento_detalles d')
            ->select('d.cuenta_id, d.debe, d.haber, d.concepto, a.fecha, a.numero, a.concepto as asiento_concepto')
            ->join('asientos a', 'a.id = d.asiento_id')
            ->where('a.empresa_id', $empresaId)
            ->where('a.contador_id', $contadorId)
            ->where('a.deleted_at', null)
            ->orderBy('d.cuenta_id')
            ->orderBy('a.fecha')
            ->orderBy('a.numero')
            ->get()->getResultArray();

        $cuentas = model(CuentaContable::class)->paraEmpresa((int) $empresaId);
        $porCuenta = [];
        foreach ($cuentas as $c) {
            $porCuenta[$c['id']] = $c + ['movimientos' => [], 'saldo' => 0];
        }

        foreach ($movimientos as $m) {
            if (! isset($porCuenta[$m['cuenta_id']])) {
                continue;
            }
            $cuenta = $porCuenta[$m['cuenta_id']];
            $signo  = $cuenta['naturaleza'] === 'deudora' ? 1 : -1;
            $porCuenta[$m['cuenta_id']]['saldo'] += $signo * ((int) $m['debe'] - (int) $m['haber']);
            $m['saldo_acumulado'] = $porCuenta[$m['cuenta_id']]['saldo'];
            $porCuenta[$m['cuenta_id']]['movimientos'][] = $m;
        }

        // solo cuentas con movimiento — un mayor vacío para cada cuenta sin usar no aporta nada
        $porCuenta = array_filter($porCuenta, static fn (array $c) => ! empty($c['movimientos']));

        return view('libros_contables/mayor', [
            'titulo'        => 'Libro Mayor',
            'activeNav'     => 'mayor',
            'empresa'       => $empresa,
            'empresaActiva' => $empresa,
            'porCuenta'     => $porCuenta,
        ]);
    }

    public function balance($empresaId)
    {
        $empresa = $this->empresaOFalla($empresaId);
        $filas   = $this->sumasYSaldos((int) $empresaId);

        return view('libros_contables/balance', [
            'titulo'        => 'Balance de Sumas y Saldos',
            'activeNav'     => 'balance',
            'empresa'       => $empresa,
            'empresaActiva' => $empresa,
            'filas'         => $filas,
        ]);
    }

    public function resultados($empresaId)
    {
        $empresa = $this->empresaOFalla($empresaId);
        $filas   = $this->sumasYSaldos((int) $empresaId);

        $ingresos = $egresos = [];
        $totalIngresos = $totalEgresos = 0;

        foreach ($filas as $fila) {
            if (! $fila['asignable'] || $fila['saldo'] == 0) {
                continue;
            }

            // Grupos 1/2/3 = Activo/Pasivo/Patrimonio, no van al resultado.
            // El resto (Ingresos/Costos/Gastos, cualquiera sea su número
            // de grupo — el plan de cuentas DNIT no usa solo 4 y 5) se
            // clasifica por naturaleza, no por el número de grupo.
            if ($this->grupoDe($fila['codigo']) <= 3) {
                continue;
            }

            if ($fila['naturaleza'] === 'acreedora') {
                $ingresos[] = $fila;
                $totalIngresos += $fila['saldo'];
            } else {
                $egresos[] = $fila;
                $totalEgresos += $fila['saldo'];
            }
        }

        return view('libros_contables/resultados', [
            'titulo'        => 'Estado de Resultados',
            'activeNav'     => 'resultados',
            'empresa'       => $empresa,
            'empresaActiva' => $empresa,
            'ingresos'      => $ingresos,
            'egresos'       => $egresos,
            'totalIngresos' => $totalIngresos,
            'totalEgresos'  => $totalEgresos,
            'resultado'     => $totalIngresos - $totalEgresos,
        ]);
    }

    /** Suma de debe/haber y saldo (con signo según naturaleza) por cuenta — la base de Balance y Resultados. */
    private function sumasYSaldos(int $empresaId): array
    {
        $contadorId = TenantContext::get();

        $sumas = db_connect()->table('asiento_detalles d')
            ->select('d.cuenta_id, SUM(d.debe) as suma_debe, SUM(d.haber) as suma_haber')
            ->join('asientos a', 'a.id = d.asiento_id')
            ->where('a.empresa_id', $empresaId)
            ->where('a.contador_id', $contadorId)
            ->where('a.deleted_at', null)
            ->groupBy('d.cuenta_id')
            ->get()->getResultArray();

        $sumasPorCuenta = array_column($sumas, null, 'cuenta_id');
        $filas          = [];

        foreach (model(CuentaContable::class)->paraEmpresa($empresaId) as $cuenta) {
            $suma = $sumasPorCuenta[$cuenta['id']] ?? ['suma_debe' => 0, 'suma_haber' => 0];
            $debe  = (int) $suma['suma_debe'];
            $haber = (int) $suma['suma_haber'];
            $saldo = $cuenta['naturaleza'] === 'deudora' ? $debe - $haber : $haber - $debe;

            $filas[] = $cuenta + ['suma_debe' => $debe, 'suma_haber' => $haber, 'saldo' => $saldo];
        }

        return $filas;
    }

    /** Primer segmento del código como número de grupo — "01.02.03" -> 1; y "11111" (esquema viejo, sin puntos) -> 1 también. */
    private function grupoDe(string $codigo): int
    {
        $primerSegmento = explode('.', $codigo)[0];

        return str_contains($codigo, '.') ? (int) $primerSegmento : (int) substr($primerSegmento, 0, 1);
    }

    private function empresaOFalla($empresaId): array
    {
        $empresa = model(Empresa::class)->find($empresaId);

        if (! $empresa) {
            throw PageNotFoundException::forPageNotFound();
        }

        return $empresa;
    }
}
