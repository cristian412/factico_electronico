<?php

namespace App\Controllers;

use App\Models\CategoriaComprobante;
use App\Models\ConfiguracionContable;
use App\Models\CuentaContable;
use App\Models\Empresa;
use App\Models\ImputacionContable;
use CodeIgniter\Exceptions\PageNotFoundException;

/**
 * "Todo eso debe estar en la configuración del cliente" — panel único
 * por empresa con dos partes: las cuentas fijas que arma cada asiento
 * (caja, proveedores, IVA...) y la imputación por categoría que pidió
 * Cristian ("compras -> gastos = cuenta X, compras -> costos = cuenta Y").
 */
class ConfiguracionContableController extends BaseController
{
    private array $camposFijos = [
        'cuenta_caja_id'           => 'Caja / contado',
        'cuenta_bancos_id'         => 'Bancos',
        'cuenta_proveedores_id'    => 'Proveedores (crédito en compras)',
        'cuenta_clientes_id'       => 'Clientes (crédito en ventas)',
        'cuenta_iva_credito_10_id' => 'IVA Crédito 10%',
        'cuenta_iva_credito_5_id'  => 'IVA Crédito 5%',
        'cuenta_iva_debito_10_id'  => 'IVA Débito 10%',
        'cuenta_iva_debito_5_id'   => 'IVA Débito 5%',
    ];

    private array $tiposRegistro = [
        'compras'  => 'Compras',
        'ventas'   => 'Ventas',
        'ingresos' => 'Ingresos',
        'egresos'  => 'Egresos',
    ];

    public function index($empresaId)
    {
        $empresa        = $this->empresaOFalla($empresaId);
        $opcionesCuenta = model(CuentaContable::class)->paraSelect((int) $empresaId);

        $campos = [];
        foreach ($this->camposFijos as $campo => $label) {
            $campos[$campo] = ['label' => $label, 'tipo' => 'select', 'opciones' => $opcionesCuenta];
        }

        return view('configuracion_contable/index', [
            'titulo'            => 'Configuración contable',
            'activeNav'         => 'configuracion-contable',
            'empresa'           => $empresa,
            'empresaActiva'     => $empresa,
            'campos'            => $campos,
            'valores'           => model(ConfiguracionContable::class)->paraEmpresa((int) $empresaId),
            'opcionesCuenta'    => $opcionesCuenta,
            'tiposRegistro'     => $this->tiposRegistro,
            'imputaciones'      => $this->imputacionesConNombres((int) $empresaId),
            'opcionesCategoria' => model(CategoriaComprobante::class)->paraSelect(),
        ]);
    }

    public function guardar($empresaId)
    {
        $this->empresaOFalla($empresaId);

        $datos = [];
        foreach (array_keys($this->camposFijos) as $campo) {
            $valor         = $this->request->getPost($campo);
            $datos[$campo] = $valor !== '' ? $valor : null;
        }

        model(ConfiguracionContable::class)->guardarParaEmpresa((int) $empresaId, $datos);

        return redirect()->to(site_url("empresas/{$empresaId}/configuracion-contable"))->with('success', 'Configuración guardada.');
    }

    public function crearImputacion($empresaId)
    {
        $this->empresaOFalla($empresaId);

        $reglas = [
            'tipo_registro' => 'required|in_list[ventas,compras,ingresos,egresos]',
            'cuenta_id'     => 'required|is_natural_no_zero',
            'categoria_id'  => 'permit_empty|is_natural_no_zero',
        ];

        if (! $this->validate($reglas)) {
            return redirect()->to(site_url("empresas/{$empresaId}/configuracion-contable"))->with('errors', $this->validator->getErrors());
        }

        $categoriaId = $this->request->getPost('categoria_id') ?: null;
        $cuentaId    = (int) $this->request->getPost('cuenta_id');

        if (! model(CuentaContable::class)->where('empresa_id', $empresaId)->find($cuentaId)) {
            return redirect()->to(site_url("empresas/{$empresaId}/configuracion-contable"))->with('error', 'Esa cuenta no pertenece a esta empresa.');
        }

        $imputaciones = model(ImputacionContable::class);
        $tipoRegistro = $this->request->getPost('tipo_registro');

        $existente = $imputaciones->where('empresa_id', $empresaId)
            ->where('tipo_registro', $tipoRegistro)
            ->where('categoria_id', $categoriaId)
            ->first();

        $datos = ['tipo_registro' => $tipoRegistro, 'categoria_id' => $categoriaId, 'cuenta_id' => $cuentaId];

        if ($existente) {
            $imputaciones->update($existente['id'], $datos);
        } else {
            $datos['empresa_id'] = $empresaId;
            $imputaciones->insert($datos);
        }

        return redirect()->to(site_url("empresas/{$empresaId}/configuracion-contable"))->with('success', 'Imputación guardada.');
    }

    public function eliminarImputacion($empresaId, $id)
    {
        $this->empresaOFalla($empresaId);
        model(ImputacionContable::class)->where('empresa_id', $empresaId)->delete($id);

        return redirect()->to(site_url("empresas/{$empresaId}/configuracion-contable"))->with('success', 'Imputación eliminada.');
    }

    private function imputacionesConNombres(int $empresaId): array
    {
        $imputaciones = model(ImputacionContable::class)->paraEmpresa($empresaId);
        $cuentas      = array_column(model(CuentaContable::class)->paraEmpresa($empresaId), null, 'id');
        $categorias   = model(CategoriaComprobante::class)->paraSelect();

        foreach ($imputaciones as &$fila) {
            $cuenta                   = $cuentas[$fila['cuenta_id']] ?? null;
            $fila['cuenta_nombre']    = $cuenta ? $cuenta['codigo'] . ' — ' . $cuenta['nombre'] : '?';
            $fila['categoria_nombre'] = $fila['categoria_id'] ? ($categorias[$fila['categoria_id']] ?? '?') : '(default del tipo)';
        }

        return $imputaciones;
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
