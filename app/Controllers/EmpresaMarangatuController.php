<?php

namespace App\Controllers;

use App\Models\Empresa;
use App\Models\MarangatuConsulta;
use CodeIgniter\Exceptions\PageNotFoundException;

/**
 * Módulo "Marangatú" de la ficha del cliente — anidado bajo
 * /empresas/{id}/marangatu, mismo patrón que EmpresaTimbradosController.
 * Lista el histórico completo de `marangatu_consultas` de la empresa (de
 * cualquier tipo: consulta_completa, timbrados, estado_cuenta, etc.) y
 * permite abrir la ficha de una consulta puntual con todo lo que se
 * extrajo. El botón "Consultar Marangatú" vive acá TAMBIÉN (además de en
 * el panel de la empresa) — misma acción, mismo endpoint
 * (EmpresasController::consultarMarangatuIniciar/Estado/Resultado).
 */
class EmpresaMarangatuController extends BaseController
{
    public function index($empresaId)
    {
        $empresa = $this->empresaOFalla($empresaId);

        $consultas = model(MarangatuConsulta::class)
            ->where('empresa_id', (int) $empresaId)
            ->orderBy('created_at', 'desc')
            ->findAll();

        return view('empresa_marangatu/index', [
            'titulo'        => 'Marangatú · ' . $empresa['razon_social'],
            'activeNav'     => 'marangatu',
            'empresa'       => $empresa,
            'empresaActiva' => $empresa,
            'consultas'     => $consultas,
        ]);
    }

    /** Ficha de una consulta puntual del histórico, con todo lo que se extrajo en su momento. */
    public function ver($empresaId, $consultaId)
    {
        $empresa = $this->empresaOFalla($empresaId);

        $consulta = model(MarangatuConsulta::class)
            ->where('empresa_id', (int) $empresaId)
            ->find($consultaId);

        if (! $consulta) {
            throw PageNotFoundException::forPageNotFound();
        }

        $decodificado = json_decode((string) $consulta['respuesta'], true);

        // Las consultas "clásicas" (cuenta_corriente, timbrados, comprobantes_registrados,
        // estado_cuenta) guardan la respuesta CRUDA de la API ({"ok":bool,"resultado":...});
        // consulta_completa guarda directamente el resultado (o el mensaje de error) — ver
        // MarangatuClient::registrarConsultaTodoUnaVez().
        $datos = is_array($decodificado) && array_key_exists('resultado', $decodificado)
            ? $decodificado['resultado']
            : $decodificado;

        return view('empresa_marangatu/ver', [
            'titulo'        => 'Consulta Marangatú · ' . $empresa['razon_social'],
            'activeNav'     => 'marangatu',
            'empresa'       => $empresa,
            'empresaActiva' => $empresa,
            'consulta'      => $consulta,
            'datos'         => $datos,
        ]);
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
