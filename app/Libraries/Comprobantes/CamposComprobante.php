<?php

namespace App\Libraries\Comprobantes;

use App\Models\CategoriaComprobante;
use App\Models\CuentaContable;
use App\Models\Empresa;
use App\Models\FormaPago;
use App\Models\TipoComprobante;

/**
 * La definición de `$campos` de Comprobante, en un solo lugar. La usan
 * dos controllers distintos: ComprobantesController (CRUD genérico,
 * para ediciones rápidas) y CargaComprobantesController (la pantalla
 * "pro" con foto/OCR/SET) — ver el docblock de esta última para por qué
 * es un controller aparte y no un CrudController. Antes vivía duplicada
 * en el primero; se extrajo acá para que ambos validen y guarden
 * exactamente igual.
 */
class CamposComprobante
{
    /**
     * @param ?int $empresaId Si se conoce la empresa de antemano (la
     *                        pantalla de carga ya no deja elegirla —
     *                        ver CargaComprobantesController), las 3
     *                        cuentas de imputación por balde
     *                        (cuenta_grav_10_id/cuenta_grav_5_id/
     *                        cuenta_exenta_id) listan el plan de
     *                        cuentas REAL de esa empresa. Sin empresaId
     *                        (el CRUD genérico, donde la empresa recién
     *                        se elige en el propio form) quedan sin
     *                        opciones — no hay de qué empresa listar.
     */
    public static function definicion(?int $empresaId = null): array
    {
        return [
            'empresa_id' => [
                'label'      => 'Empresa',
                'tipo'       => 'select',
                'requerido'  => true,
                'reglas'     => 'required|is_natural_no_zero',
                'perteneceA' => Empresa::class,
                // dinámico: solo las empresas del tenant activo (Empresa es TenantModel)
                'opciones'   => static fn () => array_column(
                    model(Empresa::class)->orderBy('razon_social')->findAll(),
                    'razon_social',
                    'id'
                ),
            ],
            'tipo_registro' => [
                'label'     => 'Tipo de registro',
                'tipo'      => 'select',
                'requerido' => true,
                'reglas'    => 'required',
                'opciones'  => ['ventas' => 'Ventas', 'compras' => 'Compras', 'ingresos' => 'Ingresos', 'egresos' => 'Egresos'],
            ],
            'tipo_comprobante_id' => [
                'label'      => 'Tipo de comprobante',
                'tipo'       => 'select',
                'requerido'  => true,
                'reglas'     => 'required|is_natural_no_zero',
                'perteneceA' => TipoComprobante::class,
                'opciones'   => static fn () => model(TipoComprobante::class)->paraSelect(),
            ],
            'razon_social' => [
                'label'     => 'Razón social (contraparte)',
                'tipo'      => 'text',
                'requerido' => true,
                'reglas'    => 'required|max_length[255]',
            ],
            'identificador_tipo' => [
                'label'    => 'Tipo de identificador',
                'tipo'     => 'select',
                'opciones' => ['ruc' => 'RUC', 'cedula' => 'Cédula'],
                'reglas'   => 'required',
            ],
            'identificador' => [
                'label'     => 'RUC / CI (contraparte)',
                'tipo'      => 'text',
                'requerido' => true,
                'reglas'    => 'required|max_length[20]',
            ],
            'fecha_emision' => [
                'label'     => 'Fecha de emisión',
                'tipo'      => 'date',
                'requerido' => true,
                'reglas'    => 'required|valid_date',
            ],
            // Se autocompleta desde fecha_emision (ver cargar.php) pero
            // queda editable a propósito — Cristian pidió esto explícitamente
            // porque la IA (o la fecha del comprobante) puede no coincidir
            // con el período fiscal real en el que corresponde imputarlo.
            // Si queda vacío, Comprobante::derivarPeriodo() lo deriva solo.
            'periodo' => [
                'label'       => 'Período fiscal',
                'tipo'        => 'text',
                'placeholder' => '2026-09',
                'reglas'      => 'permit_empty|regex_match[/^\d{4}-\d{2}$/]',
            ],
            'timbrado' => [
                'label'  => 'Timbrado',
                'tipo'   => 'text',
                'reglas' => 'permit_empty|max_length[20]',
            ],
            'numero_comprobante' => [
                'label'       => 'Número de comprobante',
                'tipo'        => 'text',
                'placeholder' => '001-001-0001234',
                'reglas'      => 'permit_empty|max_length[30]',
            ],
            'condicion_venta' => [
                'label'    => 'Condición de venta',
                'tipo'     => 'select',
                'opciones' => ['contado' => 'Contado', 'credito' => 'Crédito'],
                'reglas'   => 'required',
            ],
            'medio_generacion' => [
                'label'    => 'Medio de generación',
                'tipo'     => 'select',
                'opciones' => [
                    'autoimpresor' => 'Autoimpresor',
                    'preimpreso'   => 'Preimpreso',
                    'virtual'      => 'Comprobante virtual',
                    'electronico'  => 'Documento electrónico',
                ],
                'reglas' => 'required',
            ],
            'forma_pago_id' => [
                'label'      => 'Forma de pago',
                'tipo'       => 'select',
                'perteneceA' => FormaPago::class,
                'reglas'     => 'permit_empty|is_natural_no_zero',
                'opciones'   => static fn () => model(FormaPago::class)->paraSelect(),
            ],
            'categoria_id' => [
                'label'      => 'Categoría',
                // datalist en vez de select: pedido explícito — con ~150
                // categorías reales, buscar escribiendo es más rápido que
                // scrollear un <select> (ver scaffold_helper::datalist).
                'tipo'       => 'datalist',
                'perteneceA' => CategoriaComprobante::class,
                'reglas'     => 'permit_empty|is_natural_no_zero',
                'opciones'   => static fn () => model(CategoriaComprobante::class)->paraSelect(),
            ],
            'gravado_10' => ['label' => 'Gravado 10%', 'tipo' => 'number', 'reglas' => 'permit_empty|is_natural'],
            // "es una mercadería o un bien de uso" — a qué cuenta del
            // plan de cuentas imputar CADA balde, elegido a mano si
            // hace falta distinguirlos (si se deja vacío, sigue
            // resolviéndose por categoría — ver AsientoGenerador).
            'cuenta_grav_10_id' => [
                'label'      => 'Cuenta (gravado 10%)',
                'tipo'       => 'select',
                'perteneceA' => CuentaContable::class,
                'reglas'     => 'permit_empty|is_natural_no_zero',
                'opciones'   => $empresaId ? model(CuentaContable::class)->paraSelect($empresaId) : [],
            ],
            'gravado_5' => ['label' => 'Gravado 5%', 'tipo' => 'number', 'reglas' => 'permit_empty|is_natural'],
            'cuenta_grav_5_id' => [
                'label'      => 'Cuenta (gravado 5%)',
                'tipo'       => 'select',
                'perteneceA' => CuentaContable::class,
                'reglas'     => 'permit_empty|is_natural_no_zero',
                'opciones'   => $empresaId ? model(CuentaContable::class)->paraSelect($empresaId) : [],
            ],
            'exento' => ['label' => 'Exento', 'tipo' => 'number', 'reglas' => 'permit_empty|is_natural'],
            'cuenta_exenta_id' => [
                'label'      => 'Cuenta (exento)',
                'tipo'       => 'select',
                'perteneceA' => CuentaContable::class,
                'reglas'     => 'permit_empty|is_natural_no_zero',
                'opciones'   => $empresaId ? model(CuentaContable::class)->paraSelect($empresaId) : [],
            ],
            'afecta_iva' => ['label' => 'Afecta IVA', 'tipo' => 'checkbox'],
            'afecta_ire' => ['label' => 'Afecta IRE', 'tipo' => 'checkbox'],
            'afecta_irp' => ['label' => 'Afecta IRP', 'tipo' => 'checkbox'],
            'moneda_extranjera' => ['label' => 'Moneda extranjera', 'tipo' => 'checkbox'],
            'no_imputa'  => ['label' => 'No imputa', 'tipo' => 'checkbox'],
            'estado' => [
                'label'    => 'Estado',
                'tipo'     => 'select',
                'opciones' => [
                    'cargado'        => 'Cargado',
                    'ilegible'       => 'Ilegible',
                    'ruc_incorrecto' => 'RUC incorrecto',
                    'incompleto'     => 'Incompleto',
                    'duplicado'      => 'Duplicado',
                    'otro_periodo'   => 'Corresponde a otro período',
                ],
                'reglas' => 'required',
            ],
        ];
    }
}
