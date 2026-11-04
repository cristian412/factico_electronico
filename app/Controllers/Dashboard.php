<?php

namespace App\Controllers;

use App\Models\Cobro;
use App\Models\Comprobante;
use App\Models\Contador;
use App\Models\Empresa;
use App\Models\TimbradoMarangatu;

/**
 * Panel del estudio: KPIs, próximos vencimientos y lista de empresas.
 * Todo sale de consultas reales — nada de datos de ejemplo, a
 * diferencia del prototipo visual del que sale este diseño.
 */
class Dashboard extends BaseController
{
    public function index()
    {
        $contador = model(Contador::class)->find(session()->get('contador_id'));
        $empresas = model(Empresa::class)->orderBy('razon_social')->findAll();

        $vencimientos = $this->proximosVencimientos($empresas);
        $timbradosPorVencer = $this->timbradosPorVencer($empresas);

        $mesActual   = date('Y-m');
        $comprobantesMes = model(Comprobante::class)->where('periodo', $mesActual)->countAllResults();
        $cobrosMes       = (float) (model(Cobro::class)
            ->where('fecha_pago >=', $mesActual . '-01')
            ->where('fecha_pago <', date('Y-m-d', strtotime($mesActual . '-01 +1 month')))
            ->selectSum('monto')
            ->first()['monto'] ?? 0);

        return view('dashboard/index', [
            'titulo'          => 'Panel del estudio',
            'activeNav'       => 'dashboard',
            'contador'        => $contador,
            'empresas'        => $empresas,
            'empresasActivas' => count(array_filter($empresas, static fn ($e) => $e['estado'] === 'activo')),
            'vencimientos'    => $vencimientos,
            'vencimientos7d'  => count(array_filter($vencimientos, static fn ($v) => $v['dias'] <= 7)),
            'timbradosPorVencer' => $timbradosPorVencer,
            'comprobantesMes' => $comprobantesMes,
            'cobrosMes'       => $cobrosMes,
        ]);
    }

    /** Vencimientos de IVA dentro de los próximos 14 días, ordenados por fecha. */
    private function proximosVencimientos(array $empresas): array
    {
        $items = [];

        foreach ($empresas as $empresa) {
            $fecha = Empresa::proximoVencimientoIva($empresa);

            if (! $fecha) {
                continue;
            }

            $dias = (int) (new \DateTimeImmutable('today'))->diff($fecha)->format('%r%a');

            if ($dias > 14) {
                continue;
            }

            $items[] = [
                'empresa' => $empresa,
                'fecha'   => $fecha,
                'dias'    => $dias,
            ];
        }

        usort($items, static fn ($a, $b) => $a['fecha'] <=> $b['fecha']);

        return $items;
    }

    /**
     * Timbrados de Marangatú que vencen dentro de los próximos 60 días,
     * leídos del cache (`timbrados_marangatu`) — nunca dispara un login
     * real acá, eso lo hace el cron `marangatu:actualizar-timbrados`
     * (ver ese comando). Si el cron nunca corrió para una empresa, esa
     * empresa simplemente no aparece — no es un error silencioso, es que
     * no hay dato todavía.
     */
    private function timbradosPorVencer(array $empresas): array
    {
        $porEmpresaId = [];
        foreach ($empresas as $empresa) {
            $porEmpresaId[$empresa['id']] = $empresa;
        }

        $cache = model(TimbradoMarangatu::class)->orderBy('fecha_fin_vigencia', 'ASC')->findAll();

        $items = [];
        $hoy   = new \DateTimeImmutable('today');

        foreach ($cache as $t) {
            $empresa = $porEmpresaId[$t['empresa_id']] ?? null;
            if (! $empresa) {
                continue; // empresa borrada despues de cachear
            }

            $fecha = \DateTimeImmutable::createFromFormat('Y-m-d', $t['fecha_fin_vigencia']);
            if (! $fecha) {
                continue;
            }

            $dias = (int) $hoy->diff($fecha)->format('%r%a');
            if ($dias > 60) {
                continue;
            }

            $items[] = [
                'empresa'  => $empresa,
                'timbrado' => $t,
                'fecha'    => $fecha,
                'dias'     => $dias,
            ];
        }

        return $items;
    }
}
