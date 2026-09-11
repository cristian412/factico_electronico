<?php

namespace App\Controllers;

use App\Libraries\TenantContext;
use App\Models\Cliente;
use App\Models\CuentaContable;
use CodeIgniter\Exceptions\PageNotFoundException;

/**
 * Los cuatro reportes que pidió Cristian sobre los asientos ya
 * generados (M17): Diario, Mayor, Balance de Sumas y Saldos, Estado
 * de Resultados. Son de solo lectura, así que van con consultas
 * directas (join asiento_detalles + asientos + cuentas_contables)
 * en vez de forzarlas a través de los modelos — pero siempre filtradas
 * también por contador_id, no solo cliente_id, aunque el cliente ya
 * "pertenece" a un solo contador — es la misma defensa en profundidad
 * que TenantModel aplica en todos lados.
 */
class LibrosContablesController extends BaseController
{
    public function diario($clienteId)
    {
        $cliente    = $this->clienteOFalla($clienteId);
        $contadorId = TenantContext::get();

        $asientos = db_connect()->table('asientos a')
            ->select('a.id, a.numero, a.fecha, a.concepto')
            ->where('a.cliente_id', $clienteId)
            ->where('a.contador_id', $contadorId)
            ->where('a.deleted_at', null)
            ->orderBy('a.fecha', 'ASC')
            ->orderBy('a.numero', 'ASC')
            ->get()->getResultArray();

        $cuentas = array_column(model(CuentaContable::class)->paraCliente((int) $clienteId), null, 'id');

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
            'titulo'   => 'Libro Diario',
            'cliente'  => $cliente,
            'asientos' => $asientos,
            'cuentas'  => $cuentas,
        ]);
    }

    public function mayor($clienteId)
    {
        $cliente    = $this->clienteOFalla($clienteId);
        $contadorId = TenantContext::get();

        $movimientos = db_connect()->table('asiento_detalles d')
            ->select('d.cuenta_id, d.debe, d.haber, d.concepto, a.fecha, a.numero, a.concepto as asiento_concepto')
            ->join('asientos a', 'a.id = d.asiento_id')
            ->where('a.cliente_id', $clienteId)
            ->where('a.contador_id', $contadorId)
            ->where('a.deleted_at', null)
            ->orderBy('d.cuenta_id')
            ->orderBy('a.fecha')
            ->orderBy('a.numero')
            ->get()->getResultArray();

        $cuentas = model(CuentaContable::class)->paraCliente((int) $clienteId);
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
            'titulo'    => 'Libro Mayor',
            'cliente'   => $cliente,
            'porCuenta' => $porCuenta,
        ]);
    }

    public function balance($clienteId)
    {
        $cliente    = $this->clienteOFalla($clienteId);
        $filas      = $this->sumasYSaldos((int) $clienteId);

        return view('libros_contables/balance', [
            'titulo'  => 'Balance de Sumas y Saldos',
            'cliente' => $cliente,
            'filas'   => $filas,
        ]);
    }

    public function resultados($clienteId)
    {
        $cliente = $this->clienteOFalla($clienteId);
        $filas   = $this->sumasYSaldos((int) $clienteId);

        $ingresos = $egresos = [];
        $totalIngresos = $totalEgresos = 0;

        foreach ($filas as $fila) {
            if (! $fila['asignable'] || $fila['saldo'] == 0) {
                continue;
            }
            $clase = $fila['codigo'][0]; // 1=Activo 2=Pasivo 3=Patrimonio 4=Ingresos 5=Egresos
            if ($clase === '4') {
                $ingresos[] = $fila;
                $totalIngresos += $fila['saldo'];
            } elseif ($clase === '5') {
                $egresos[] = $fila;
                $totalEgresos += $fila['saldo'];
            }
        }

        return view('libros_contables/resultados', [
            'titulo'        => 'Estado de Resultados',
            'cliente'       => $cliente,
            'ingresos'      => $ingresos,
            'egresos'       => $egresos,
            'totalIngresos' => $totalIngresos,
            'totalEgresos'  => $totalEgresos,
            'resultado'     => $totalIngresos - $totalEgresos,
        ]);
    }

    /** Suma de debe/haber y saldo (con signo según naturaleza) por cuenta — la base de Balance y Resultados. */
    private function sumasYSaldos(int $clienteId): array
    {
        $contadorId = TenantContext::get();

        $sumas = db_connect()->table('asiento_detalles d')
            ->select('d.cuenta_id, SUM(d.debe) as suma_debe, SUM(d.haber) as suma_haber')
            ->join('asientos a', 'a.id = d.asiento_id')
            ->where('a.cliente_id', $clienteId)
            ->where('a.contador_id', $contadorId)
            ->where('a.deleted_at', null)
            ->groupBy('d.cuenta_id')
            ->get()->getResultArray();

        $sumasPorCuenta = array_column($sumas, null, 'cuenta_id');
        $filas          = [];

        foreach (model(CuentaContable::class)->paraCliente($clienteId) as $cuenta) {
            $suma = $sumasPorCuenta[$cuenta['id']] ?? ['suma_debe' => 0, 'suma_haber' => 0];
            $debe  = (int) $suma['suma_debe'];
            $haber = (int) $suma['suma_haber'];
            $saldo = $cuenta['naturaleza'] === 'deudora' ? $debe - $haber : $haber - $debe;

            $filas[] = $cuenta + ['suma_debe' => $debe, 'suma_haber' => $haber, 'saldo' => $saldo];
        }

        return $filas;
    }

    private function clienteOFalla($clienteId): array
    {
        $cliente = model(Cliente::class)->find($clienteId);

        if (! $cliente) {
            throw PageNotFoundException::forPageNotFound();
        }

        return $cliente;
    }
}
