<?php

namespace App\Controllers;

use App\Controllers\Crud\ManejaCamposTrait;
use App\Models\Empresa;
use App\Models\EmpresaTimbrado;
use App\Models\TipoComprobante;
use CodeIgniter\Exceptions\PageNotFoundException;

/**
 * Timbrados/talonarios de VENTAS por empresa — anidado bajo
 * /empresas/{id}/timbrados, mismo patrón que CuentaContableController
 * (no es un recurso plano, no extiende CrudController). El motivo de
 * que esto exista: Cristian pidió que al cargar una venta, timbrado +
 * establecimiento/caja + el siguiente número salgan solos de acá — ver
 * CargaComprobantesController::siguienteNumeroVentas().
 */
class EmpresaTimbradosController extends BaseController
{
    use ManejaCamposTrait;

    protected array $campos;

    public function initController($request, $response, $logger)
    {
        parent::initController($request, $response, $logger);

        $this->campos = [
            'tipo_comprobante_id' => [
                'label'      => 'Tipo de comprobante',
                'tipo'       => 'select',
                'requerido'  => true,
                'reglas'     => 'required|is_natural_no_zero',
                'perteneceA' => TipoComprobante::class,
                'opciones'   => static fn () => model(TipoComprobante::class)->paraSelect(),
            ],
            'timbrado' => [
                'label'     => 'Timbrado',
                'tipo'      => 'text',
                'requerido' => true,
                'reglas'    => 'required|max_length[8]|regex_match[/^[0-9]+$/]',
            ],
            'establecimiento' => [
                'label'       => 'Establecimiento',
                'tipo'        => 'text',
                'placeholder' => '001',
                'requerido'   => true,
                'reglas'      => 'required|exact_length[3]|regex_match[/^[0-9]{3}$/]',
            ],
            'punto_expedicion' => [
                'label'       => 'Punto de expedición (caja)',
                'tipo'        => 'text',
                'placeholder' => '001',
                'requerido'   => true,
                'reglas'      => 'required|exact_length[3]|regex_match[/^[0-9]{3}$/]',
            ],
            'numero_desde' => [
                'label'     => 'Numeración desde',
                'tipo'      => 'number',
                'requerido' => true,
                'reglas'    => 'required|is_natural_no_zero',
            ],
            'numero_hasta' => [
                'label'     => 'Numeración hasta',
                'tipo'      => 'number',
                'requerido' => true,
                'reglas'    => 'required|is_natural_no_zero',
            ],
            'proximo_numero' => [
                'label'  => 'Próximo número a usar',
                'tipo'   => 'number',
                'hint'   => 'Dejalo vacío para arrancar en "Numeración desde" — completalo solo si ya cargaste ventas de este talonario a mano y necesitás corregir el contador.',
                'reglas' => 'permit_empty|is_natural_no_zero',
            ],
            'fecha_inicio_vigencia' => [
                'label'  => 'Vigente desde',
                'tipo'   => 'date',
                'reglas' => 'permit_empty|valid_date',
            ],
            'fecha_fin_vigencia' => [
                'label'  => 'Vigente hasta',
                'tipo'   => 'date',
                'reglas' => 'permit_empty|valid_date',
            ],
        ];
    }

    public function index($empresaId)
    {
        $empresa   = $this->empresaOFalla($empresaId);
        $timbrados = model(EmpresaTimbrado::class)->paraEmpresa((int) $empresaId);
        $tipos     = model(TipoComprobante::class)->paraSelect();

        foreach ($timbrados as &$fila) {
            $fila['tipo_comprobante'] = $tipos[$fila['tipo_comprobante_id']] ?? '?';
            $fila['disponibles']      = max(0, (int) $fila['numero_hasta'] - (int) $fila['proximo_numero'] + 1);
        }

        return view('empresa_timbrados/index', [
            'titulo'        => 'Timbrados de venta',
            'activeNav'     => 'timbrados',
            'empresa'       => $empresa,
            'empresaActiva' => $empresa,
            'timbrados'     => $timbrados,
        ]);
    }

    public function nuevo($empresaId)
    {
        $empresa = $this->empresaOFalla($empresaId);

        return view('empresa_timbrados/form', [
            'titulo'        => 'Nuevo timbrado',
            'activeNav'     => 'timbrados',
            'empresa'       => $empresa,
            'empresaActiva' => $empresa,
            'campos'        => $this->camposResueltos(),
            'valores'       => [],
            'accion'        => site_url("empresas/{$empresaId}/timbrados"),
        ]);
    }

    public function crear($empresaId)
    {
        $this->empresaOFalla($empresaId);

        if (! $this->validate($this->reglas()) || ! $this->validarPertenencias()) {
            return redirect()->to(site_url("empresas/{$empresaId}/timbrados/nuevo"))->withInput()->with('errors', $this->validator->getErrors());
        }

        $datos               = $this->datosDelFormulario(false);
        $datos['empresa_id'] = $empresaId;

        if (model(EmpresaTimbrado::class)->where('empresa_id', $empresaId)->where('tipo_comprobante_id', $datos['tipo_comprobante_id'])->first()) {
            return redirect()->to(site_url("empresas/{$empresaId}/timbrados/nuevo"))->withInput()->with('error', 'Esta empresa ya tiene un timbrado configurado para ese tipo de comprobante.');
        }

        model(EmpresaTimbrado::class)->insert($datos);

        return redirect()->to(site_url("empresas/{$empresaId}/timbrados"))->with('success', 'Timbrado creado.');
    }

    public function editar($empresaId, $id)
    {
        $empresa  = $this->empresaOFalla($empresaId);
        $timbrado = model(EmpresaTimbrado::class)->where('empresa_id', $empresaId)->find($id);

        if (! $timbrado) {
            throw PageNotFoundException::forPageNotFound();
        }

        return view('empresa_timbrados/form', [
            'titulo'        => 'Editar timbrado',
            'activeNav'     => 'timbrados',
            'empresa'       => $empresa,
            'empresaActiva' => $empresa,
            'campos'        => $this->camposResueltos(),
            'valores'       => $timbrado,
            'accion'        => site_url("empresas/{$empresaId}/timbrados/{$id}"),
        ]);
    }

    public function actualizar($empresaId, $id)
    {
        $this->empresaOFalla($empresaId);
        $timbrado = model(EmpresaTimbrado::class)->where('empresa_id', $empresaId)->find($id);

        if (! $timbrado) {
            throw PageNotFoundException::forPageNotFound();
        }

        if (! $this->validate($this->reglas()) || ! $this->validarPertenencias()) {
            return redirect()->to(site_url("empresas/{$empresaId}/timbrados/{$id}/editar"))->withInput()->with('errors', $this->validator->getErrors());
        }

        $datos = $this->datosDelFormulario(true);

        $existente = model(EmpresaTimbrado::class)->where('empresa_id', $empresaId)->where('tipo_comprobante_id', $datos['tipo_comprobante_id'])->where('id !=', $id)->first();
        if ($existente) {
            return redirect()->to(site_url("empresas/{$empresaId}/timbrados/{$id}/editar"))->withInput()->with('error', 'Esta empresa ya tiene otro timbrado configurado para ese tipo de comprobante.');
        }

        // en edición, si dejaron "próximo número" vacío, no lo tocamos
        // (ManejaCamposTrait lo manda null, y acá null SÍ significa "sin cambios", no "reiniciar")
        if ($datos['proximo_numero'] === null) {
            unset($datos['proximo_numero']);
        }

        model(EmpresaTimbrado::class)->update($id, $datos);

        return redirect()->to(site_url("empresas/{$empresaId}/timbrados"))->with('success', 'Timbrado actualizado.');
    }

    public function eliminar($empresaId, $id)
    {
        $this->empresaOFalla($empresaId);
        model(EmpresaTimbrado::class)->where('empresa_id', $empresaId)->delete($id);

        return redirect()->to(site_url("empresas/{$empresaId}/timbrados"))->with('success', 'Timbrado eliminado.');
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
