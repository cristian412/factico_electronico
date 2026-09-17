<?php

namespace App\Controllers;

use App\Libraries\Comprobantes\ImportadorMarangatu;
use App\Libraries\Comprobantes\LoteImportador;
use App\Models\Comprobante;
use App\Models\Empresa;
use CodeIgniter\Exceptions\PageNotFoundException;

/**
 * Hub "Empresa → Período Fiscal" (pedido de Cristian, 2026-09-16):
 * carga masiva de comprobantes por PDF, importación de Marangatú, las
 * 3 listas de verificación (pendientes/aprobados/rechazados) y los
 * resúmenes del período. El período fiscal en sí no es una entidad
 * nueva — es el mismo `comprobantes.periodo` (AAAA-MM) que ya existía,
 * acá solo se filtra por él.
 */
class PeriodoFiscalController extends BaseController
{
    public function index($empresaId, $periodo)
    {
        $empresa = $this->empresaOFalla($empresaId);

        $comprobantes = model(Comprobante::class)
            ->where('empresa_id', $empresaId)
            ->where('periodo', $periodo)
            ->orderBy('id', 'DESC')
            ->findAll();

        $pendientes = $aprobados = $rechazados = [];
        foreach ($comprobantes as $fila) {
            $fila['total_fmt'] = number_format((float) $fila['total'], 0, ',', '.') . ' Gs.';
            match ($fila['estado_verificacion']) {
                'pendiente' => $pendientes[] = $fila,
                'aprobado'  => $aprobados[]  = $fila,
                'rechazado' => $rechazados[] = $fila,
                default     => null,
            };
        }

        return view('periodo_fiscal/index', [
            'titulo'        => 'Período fiscal ' . $periodo,
            'activeNav'     => 'periodo-fiscal',
            'empresaActiva' => $empresa,
            'periodo'       => $periodo,
            'pendientes'    => $pendientes,
            'aprobados'     => $aprobados,
            'rechazados'    => $rechazados,
            'resumen'       => $this->resumenGeneral($comprobantes, $pendientes, $aprobados, $rechazados),
            'resumenIva'    => $this->resumenIva($aprobados),
            'verificado'    => (bool) $this->request->getGet('verificado'),
        ]);
    }

    /**
     * AJAX: solo la parte rápida (guardar el PDF + partirlo en
     * imágenes con `pdftoppm`, sin llamadas a IA todavía) — devuelve
     * la lista de páginas para que el navegador las vaya procesando
     * una por una (ver procesarPagina() y el JS de periodo_fiscal/
     * index.php) y pueda mostrar una barra de progreso real en vez de
     * dejar al usuario esperando una sola request larga sin
     * información (pedido explícito de Cristian — un PDF de muchas
     * páginas son muchas llamadas reales a GPT-4o en serie).
     */
    public function subirPdf($empresaId, $periodo)
    {
        $empresa      = $this->empresaOFalla($empresaId);
        $archivo      = $this->request->getFile('pdf');
        $tipoRegistro = (string) $this->request->getPost('tipo_registro');

        if (! $archivo || ! $archivo->isValid() || $archivo->getClientExtension() !== 'pdf') {
            return $this->response->setStatusCode(422)->setJSON(['ok' => false, 'error' => 'Subí un archivo PDF válido.']);
        }

        if (! in_array($tipoRegistro, ['ventas', 'compras', 'ingresos', 'egresos'], true)) {
            return $this->response->setStatusCode(422)->setJSON(['ok' => false, 'error' => 'Elegí a qué libro corresponde el PDF.']);
        }

        try {
            $lote = (new LoteImportador())->crearLote($archivo, (int) $empresa['id'], $tipoRegistro, $periodo);
        } catch (\Throwable $e) {
            log_message('error', 'PeriodoFiscalController::subirPdf() ' . $e->getMessage());

            return $this->response->setStatusCode(500)->setJSON(['ok' => false, 'error' => 'No se pudo procesar el PDF: ' . $e->getMessage()]);
        }

        if ($lote['total_paginas'] === 0) {
            return $this->response->setStatusCode(422)->setJSON(['ok' => false, 'error' => 'El PDF no tiene páginas legibles.']);
        }

        // el filtro CSRF ya regeneró el token para esta request — el JS
        // necesita el nuevo valor para las siguientes llamadas a
        // procesarPagina(), si no la 2ª request del lote (o la primera,
        // si csrf_field() del form ya quedó desactualizado) revienta con
        // "The action you requested is not allowed".
        return $this->response->setJSON(['ok' => true, 'csrf_token' => csrf_hash()] + $lote);
    }

    /**
     * AJAX: procesa UNA página del lote (la parte lenta — una llamada
     * real a GPT-4o). El navegador llama esto una vez por página, en
     * orden, después de subirPdf() — ver el JS de periodo_fiscal/index.php.
     */
    public function procesarPagina($empresaId, $periodo, $loteId, $paginaId)
    {
        $this->empresaOFalla($empresaId);

        try {
            $resultado = (new LoteImportador())->procesarPagina((int) $loteId, (int) $paginaId);
        } catch (\Throwable $e) {
            log_message('error', 'PeriodoFiscalController::procesarPagina() ' . $e->getMessage());

            return $this->response->setStatusCode(500)->setJSON(['ok' => false, 'error' => $e->getMessage()]);
        }

        // mismo motivo que en subirPdf(): el token se regeneró en esta
        // request, la SIGUIENTE página necesita el valor nuevo.
        return $this->response->setJSON(['ok' => true, 'csrf_token' => csrf_hash()] + $resultado);
    }

    public function importarMarangatu($empresaId, $periodo)
    {
        $empresa = $this->empresaOFalla($empresaId);
        $archivo = $this->request->getFile('planilla');

        if (! $archivo || ! $archivo->isValid()) {
            return redirect()->back()->with('error', 'Subí la planilla de Marangatú (.xlsx).');
        }

        $carpetaTmp = WRITEPATH . 'uploads/marangatu/tmp';
        if (! is_dir($carpetaTmp)) {
            mkdir($carpetaTmp, 0755, true);
        }
        $nombreTmp = bin2hex(random_bytes(8)) . '.xlsx';
        $archivo->move($carpetaTmp, $nombreTmp);
        $rutaTmp = $carpetaTmp . '/' . $nombreTmp;

        try {
            $resumen = (new ImportadorMarangatu())->importar($rutaTmp, (int) $empresa['id'], $periodo);
        } catch (\Throwable $e) {
            @unlink($rutaTmp);
            log_message('error', 'PeriodoFiscalController::importarMarangatu() ' . $e->getMessage());

            return redirect()->back()->with('error', 'No se pudo importar la planilla: ' . $e->getMessage());
        }

        @unlink($rutaTmp);

        $mensaje = sprintf(
            '%d factura(s) nueva(s) importada(s) de Marangatú, %d ya estaban cargadas.',
            $resumen['nuevos'],
            $resumen['ya_existian']
        );

        if ($resumen['con_error']) {
            $mensaje .= ' ' . count($resumen['con_error']) . ' fila(s) con error: '
                . implode(' — ', array_map(static fn ($e) => "fila {$e['fila']}: {$e['motivo']}", array_slice($resumen['con_error'], 0, 5)));
        }

        return redirect()->to(site_url('empresas/' . $empresaId . '/periodo/' . $periodo))->with('success', $mensaje);
    }

    private function resumenGeneral(array $todos, array $pendientes, array $aprobados, array $rechazados): array
    {
        return [
            'total'      => count($todos),
            'pendientes' => count($pendientes),
            'aprobados'  => count($aprobados),
            'rechazados' => count($rechazados),
            'importe_total'    => array_sum(array_column($todos, 'total')),
            'importe_aprobado' => array_sum(array_column($aprobados, 'total')),
        ];
    }

    /** Solo sobre aprobados — son los que cuentan para la declaración de IVA (punto 5 del pedido). */
    private function resumenIva(array $aprobados): array
    {
        $resumen = [
            'compras' => ['gravado_10' => 0, 'iva_10' => 0, 'gravado_5' => 0, 'iva_5' => 0, 'exento' => 0],
            'ventas'  => ['gravado_10' => 0, 'iva_10' => 0, 'gravado_5' => 0, 'iva_5' => 0, 'exento' => 0],
        ];

        foreach ($aprobados as $fila) {
            $libro = $fila['tipo_registro'] === 'ventas' ? 'ventas' : ($fila['tipo_registro'] === 'compras' ? 'compras' : null);
            if (! $libro) {
                continue;
            }

            $g10 = (int) $fila['gravado_10'];
            $g5  = (int) $fila['gravado_5'];

            $resumen[$libro]['gravado_10'] += $g10;
            $resumen[$libro]['iva_10']     += $g10 > 0 ? (int) round($g10 / 11) : 0;
            $resumen[$libro]['gravado_5']  += $g5;
            $resumen[$libro]['iva_5']      += $g5 > 0 ? (int) round($g5 / 21) : 0;
            $resumen[$libro]['exento']     += (int) $fila['exento'];
        }

        return $resumen;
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
