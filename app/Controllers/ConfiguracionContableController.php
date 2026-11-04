<?php

namespace App\Controllers;

use App\Controllers\Crud\ManejaCamposTrait;
use App\Models\ConfiguracionContable;
use App\Models\CuentaContable;
use App\Models\Empresa;
use App\Models\EmpresaTimbrado;
use App\Models\FormaPago;
use App\Models\ImputacionContable;
use App\Models\TipoComprobante;
use CodeIgniter\Exceptions\PageNotFoundException;

/**
 * "Todo eso debe estar en la configuración del cliente" — panel único
 * por empresa con TODA la regla de negocio que usa la pantalla de carga
 * de comprobantes: los valores por defecto de la ficha (antes vivían
 * sueltos en la pestaña "Régimen fiscal" del formulario de Empresa —
 * Cristian pidió juntar todo acá), las cuentas fijas que arma cada
 * asiento (caja, proveedores, IVA...), la cuenta por defecto de cada
 * libro (compras/ventas/ingresos/egresos — antes pasaba por una
 * "categoría" de gasto personal heredada del FACTICO legacy, sacada
 * del todo: ver la migración EliminarCategoriasComprobante) y un
 * resumen con acceso directo a los timbrados de venta (esos siguen
 * siendo su propia pantalla — es una lista con alta/baja, no un par de
 * campos — pero se linkean desde acá para que la empresa tenga un solo
 * punto de entrada a "configurar cómo se cargan sus comprobantes").
 */
class ConfiguracionContableController extends BaseController
{
    use ManejaCamposTrait;

    /** Valores por defecto de Empresa que precargan el formulario de carga rápida — ver CargaComprobantesController::nuevo(). */
    protected array $campos;

    /**
     * Las cuentas fijas de siempre, agrupadas por libro (compra/venta)
     * más las compartidas (Caja/Bancos), con el lado del asiento
     * (Débito/Crédito) que le corresponde a cada una — ver
     * AsientoGenerador::lineasCompra()/lineasVenta() para de dónde sale
     * cada lado. El campo "(compras/ventas a crédito)" es la condición
     * de venta (fiado), NO el lado contable — por eso el sufijo Débito/
     * Crédito va aparte, explícito, para no mezclar los dos sentidos de
     * la palabra "crédito".
     */
    private array $camposCajaBancos = [
        'cuenta_caja_id'   => 'Efectivo — Débito en ventas, Crédito en compras',
        'cuenta_bancos_id' => 'Cheque / banco (todavía sin usar en la generación automática — el contado siempre imputa a Caja)',
    ];

    /**
     * Card "Compras" (ver configuracion_contable/index.php): forma de
     * pago al crédito se banca con DOS pasivos distintos — Proveedores
     * (cuenta corriente comercial, "Factura Crédito") o Documentos por
     * pagar (un pagaré firmado) — ninguno reemplaza al otro.
     */
    private array $camposCompra = [
        'cuenta_proveedores_id'              => 'Factura Crédito (Proveedores) — Crédito',
        'cuenta_documentos_por_pagar_id'     => 'Pagaré (Documentos por pagar) — Crédito',
        'cuenta_iva_credito_10_id'           => 'IVA Crédito 10% — Débito',
        'cuenta_iva_credito_5_id'            => 'IVA Crédito 5% — Débito',
        // Quien retiene (la empresa, en una compra) le queda debiendo
        // el monto retenido a la SET — pasivo, va al Haber.
        'cuenta_retencion_iva_compras_id'    => 'Retención IVA a pagar — Crédito',
        'cuenta_retencion_renta_compras_id'  => 'Retención Renta a pagar — Crédito',
    ];

    /**
     * Card "Ventas" — espejo de "Compras": forma de pago al crédito se
     * banca con DOS activos distintos — Clientes (cuenta corriente
     * comercial, "Factura Crédito") o Documentos por cobrar (un pagaré
     * recibido) — ninguno reemplaza al otro.
     */
    private array $camposVenta = [
        'cuenta_clientes_id'                 => 'Factura Crédito (Clientes) — Débito',
        'cuenta_documentos_por_cobrar_id'    => 'Pagaré (Documentos por cobrar) — Débito',
        'cuenta_iva_debito_10_id'            => 'IVA Débito 10% — Crédito',
        'cuenta_iva_debito_5_id'             => 'IVA Débito 5% — Crédito',
        // Quien sufre la retención (la empresa, en una venta) queda con
        // un crédito a su favor contra la SET — activo, va al Debe.
        'cuenta_retencion_iva_ventas_id'     => 'Retención IVA a favor — Débito',
        'cuenta_retencion_renta_ventas_id'   => 'Retención Renta a favor — Débito',
    ];

    /**
     * La cuenta por defecto de "Compras" y "Ventas" se fusionó dentro de
     * cada una de sus propias cards (fila "Cuenta", ver
     * configuracion_contable/index.php) — acá solo quedan los libros
     * que todavía no tienen su propia card rediseñada.
     */
    private array $tiposRegistro = [
        'ingresos' => 'Ingresos — Crédito',
        'egresos'  => 'Egresos — Débito',
    ];

    public function initController($request, $response, $logger)
    {
        parent::initController($request, $response, $logger);

        // Las cuentas gravado 10%/5%/exento y de inversión salieron de
        // acá (pedido explícito): un valor único "general" no distingue
        // Compras de Ventas, y esa distinción ya es obligatoria (el IVA
        // de una compra es Crédito/Activo, el de una venta es Débito/
        // Pasivo — cuentas totalmente distintas, ver las cards Compras/
        // Ventas). La cuenta de inversión por ahora no se usa. El dato
        // viejo (empresas.default_cuenta_*) no se borra, solo deja de
        // editarse desde acá.
        $this->campos = [
            'default_afecta_iva'        => ['tipo' => 'checkbox'],
            'default_afecta_ire'        => ['tipo' => 'checkbox'],
            'default_afecta_irp'        => ['tipo' => 'checkbox'],
            'default_moneda_extranjera' => ['tipo' => 'checkbox'],
            'default_no_imputa'         => ['tipo' => 'checkbox'],
            'default_forma_pago_id'     => ['tipo' => 'select', 'perteneceA' => FormaPago::class, 'reglas' => 'permit_empty|is_natural_no_zero'],
            'sistema_carga'             => ['tipo' => 'select', 'reglas' => 'required|in_list[manual,nuevo]'],
        ];
    }

    public function index($empresaId)
    {
        $empresa        = $this->empresaOFalla($empresaId);
        $opcionesCuenta = model(CuentaContable::class)->paraSelect((int) $empresaId);
        $tiposComp      = model(TipoComprobante::class)->paraSelect();

        $camposDefaults = [
            'default_afecta_iva'        => ['label' => 'Afecta IVA', 'tipo' => 'checkbox'],
            'default_afecta_ire'        => ['label' => 'Afecta IRE', 'tipo' => 'checkbox'],
            'default_afecta_irp'        => ['label' => 'Afecta IRP', 'tipo' => 'checkbox'],
            'default_moneda_extranjera' => ['label' => 'Moneda extranjera', 'tipo' => 'checkbox'],
            'default_no_imputa'         => ['label' => 'No imputa', 'tipo' => 'checkbox'],
            'default_forma_pago_id'     => ['label' => 'Forma de pago', 'tipo' => 'select', 'opciones' => model(FormaPago::class)->paraSelect()],
        ];

        // Card aparte (mismo <form>/misma acción guardarDefaults() — es
        // un campo más de Empresa, no necesita su propia ruta): no es un
        // valor que "precarga" un comprobante como los de arriba, es qué
        // PANTALLA se usa para cargarlos. Separado visualmente para que
        // no se lea como una opción más de esa lista.
        $camposPantalla = [
            'sistema_carga' => [
                'label'    => 'Sistema de carga',
                'tipo'     => 'select',
                'opciones' => [
                    'manual' => 'Carga manual (el de siempre)',
                    'nuevo'  => 'Carga con el nuevo formato (denso, sin scroll)',
                ],
                'hint' => 'El mismo formulario y las mismas validaciones (OCR, SET, Enter para pasar de campo) — solo cambia cómo se ven agrupados los campos en "Cargar comprobante".',
            ],
        ];

        $imputacionesPorLibro = array_column(model(ImputacionContable::class)->paraEmpresa((int) $empresaId), 'cuenta_id', 'tipo_registro');

        $timbradoModel = model(EmpresaTimbrado::class);
        $timbrados     = $timbradoModel->paraEmpresa((int) $empresaId);
        foreach ($timbrados as &$fila) {
            $fila['tipo_comprobante']       = $tiposComp[$fila['tipo_comprobante_id']] ?? '?';
            $fila['proximo_numero_formato'] = $timbradoModel->formatearNumero($fila, (int) $fila['proximo_numero']);
        }
        unset($fila);

        return view('configuracion_contable/index', [
            'titulo'               => 'Configuración de carga de comprobantes',
            'activeNav'            => 'configuracion-contable',
            'empresa'              => $empresa,
            'empresaActiva'        => $empresa,
            'valores'              => model(ConfiguracionContable::class)->paraEmpresa((int) $empresaId),
            'camposPantalla'       => $camposPantalla,
            'camposDefaults'       => $camposDefaults,
            'valoresDefaults'      => $empresa,
            'opcionesCuenta'       => $opcionesCuenta,
            'tiposRegistro'        => $this->tiposRegistro,
            'imputacionesPorLibro' => $imputacionesPorLibro,
            'timbrados'            => $timbrados,
        ]);
    }

    /**
     * Card "Ventas" — mismo patrón que guardarCompras(): un solo submit
     * guarda las cuentas fijas del libro (Caja/Bancos compartidas con
     * Compras + Clientes/Documentos por cobrar/IVA/retenciones propias
     * de Ventas) y la cuenta de imputación por defecto de "ventas".
     */
    public function guardarVenta($empresaId)
    {
        $this->empresaOFalla($empresaId);

        $camposFijos = array_merge($this->camposCajaBancos, $this->camposVenta);

        $datos = [];
        foreach (array_keys($camposFijos) as $campo) {
            $valor         = $this->request->getPost($campo);
            $datos[$campo] = $valor !== '' ? $valor : null;
        }

        model(ConfiguracionContable::class)->guardarParaEmpresa((int) $empresaId, $datos);

        if (! $this->guardarImputacionUnica((int) $empresaId, 'ventas')) {
            return redirect()->to(site_url("empresas/{$empresaId}/configuracion-contable"))->with('error', 'Esa cuenta no pertenece a esta empresa.');
        }

        return redirect()->to(site_url("empresas/{$empresaId}/configuracion-contable"))->with('success', 'Configuración de Ventas guardada.');
    }

    /**
     * Card "Compras" (rediseñada al formato Starsoft: Cuenta + Forma de
     * pago Contado/Crédito + IVA, todo en una tabla Debe/Haber — ver la
     * vista). Un solo submit guarda de una las cuentas fijas del libro
     * (Caja/Bancos compartidas con Ventas + Proveedores/Documentos por
     * pagar/IVA/retenciones propias de Compras) Y la cuenta de
     * imputación por defecto de "compras" — antes esta última vivía
     * suelta en la card genérica "Cuenta por defecto por libro" (ver
     * $tiposRegistro, ahora sin 'compras').
     */
    public function guardarCompras($empresaId)
    {
        $this->empresaOFalla($empresaId);

        $camposFijos = array_merge($this->camposCajaBancos, $this->camposCompra);

        $datos = [];
        foreach (array_keys($camposFijos) as $campo) {
            $valor         = $this->request->getPost($campo);
            $datos[$campo] = $valor !== '' ? $valor : null;
        }

        model(ConfiguracionContable::class)->guardarParaEmpresa((int) $empresaId, $datos);

        if (! $this->guardarImputacionUnica((int) $empresaId, 'compras')) {
            return redirect()->to(site_url("empresas/{$empresaId}/configuracion-contable"))->with('error', 'Esa cuenta no pertenece a esta empresa.');
        }

        // La cuenta de inversión NO vive en ConfiguracionContable (esa
        // tabla es de columnas fijas, ver el modelo) sino en
        // empresas.default_cuenta_inversion_id — mismo campo que ya lee
        // CargaComprobantesController para precargar "Cuenta de
        // inversión" en un comprobante nuevo, acá solo se le da una UI
        // para setearlo (pedido explícito, 2026-09-21; antes se había
        // sacado de esta pantalla por "no se usa", pero sí se usa como
        // precarga — la cuenta puntual del comprobante siempre puede
        // pisarlo, como el resto de los defaults de esta card).
        $cuentaInversionId = $this->request->getPost('default_cuenta_inversion_id') ?: null;

        if ($cuentaInversionId !== null && ! model(CuentaContable::class)->where('empresa_id', $empresaId)->find($cuentaInversionId)) {
            return redirect()->to(site_url("empresas/{$empresaId}/configuracion-contable"))->with('error', 'Esa cuenta no pertenece a esta empresa.');
        }

        model(Empresa::class)->update($empresaId, ['default_cuenta_inversion_id' => $cuentaInversionId ? (int) $cuentaInversionId : null]);

        return redirect()->to(site_url("empresas/{$empresaId}/configuracion-contable"))->with('success', 'Configuración de Compras guardada.');
    }

    /**
     * Guarda los valores por defecto de la ficha de Empresa que
     * precargan "Cargar comprobante" — antes se editaban en la pestaña
     * "Régimen fiscal" del formulario de Empresa (EmpresasController),
     * movidos acá para que toda la regla de negocio de carga viva en
     * un solo lugar.
     */
    public function guardarDefaults($empresaId)
    {
        $this->empresaOFalla($empresaId);

        if (! $this->validate($this->reglas()) || ! $this->validarPertenencias()) {
            return redirect()->to(site_url("empresas/{$empresaId}/configuracion-contable"))->withInput()->with('errors', $this->validator->getErrors());
        }

        model(Empresa::class)->update($empresaId, $this->datosDelFormulario(true));

        return redirect()->to(site_url("empresas/{$empresaId}/configuracion-contable"))->with('success', 'Valores por defecto guardados.');
    }

    /**
     * La cuenta por defecto de cada libro (compras/ventas/ingresos/
     * egresos) — reemplaza la vieja "imputación por categoría" (ver
     * migración EliminarCategoriasComprobante). Un solo submit guarda
     * las 4 de una: dejar un select en blanco borra la cuenta de ese
     * libro si ya tenía una (ImputacionContable::guardarParaEmpresa).
     */
    public function guardarImputaciones($empresaId)
    {
        $this->empresaOFalla($empresaId);

        foreach (array_keys($this->tiposRegistro) as $tipoRegistro) {
            if (! $this->guardarImputacionUnica((int) $empresaId, $tipoRegistro)) {
                return redirect()->to(site_url("empresas/{$empresaId}/configuracion-contable"))->with('error', 'Esa cuenta no pertenece a esta empresa.');
            }
        }

        return redirect()->to(site_url("empresas/{$empresaId}/configuracion-contable"))->with('success', 'Cuentas por libro guardadas.');
    }

    /**
     * Guarda (o borra, si viene vacío) la cuenta de imputación por
     * defecto de un libro — comparte esta validación (la cuenta puesta
     * a mano tiene que ser de esta empresa) tanto "Cuenta por defecto
     * por libro" (ventas/ingresos/egresos) como el campo "Cuenta" de la
     * card de Compras.
     */
    private function guardarImputacionUnica(int $empresaId, string $tipoRegistro): bool
    {
        $cuentaId = $this->request->getPost('cuenta_' . $tipoRegistro) ?: null;

        if ($cuentaId !== null && ! model(CuentaContable::class)->where('empresa_id', $empresaId)->find($cuentaId)) {
            return false;
        }

        model(ImputacionContable::class)->guardarParaEmpresa($empresaId, $tipoRegistro, $cuentaId ? (int) $cuentaId : null);

        return true;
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
