<?php

namespace App\Libraries\Comprobantes;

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
            // Texto libre — de qué se trata el comprobante (antes no
            // había dónde ponerlo). Si se completa, reemplaza el
            // concepto genérico del asiento generado (ver AsientoGenerador).
            'concepto' => [
                'label'       => 'Concepto',
                'tipo'        => 'text',
                'placeholder' => 'Ej: Honorarios profesionales de marzo',
                'reglas'      => 'permit_empty|max_length[255]',
            ],
            // radiobutton, mismo criterio que condicion_venta/
            // medio_generacion (pedido explícito, 2026-09-19).
            'identificador_tipo' => [
                'label'    => 'Tipo de identificador',
                'tipo'     => 'radio',
                'opciones' => ['ruc' => 'RUC', 'cedula' => 'Cédula'],
                'reglas'   => 'required',
            ],
            'identificador' => [
                // label corto a propósito: con el nombre completo no entraba
                // el badge de "RUC ✓ ya cargado" al lado (ver cargar.php).
                'label'     => 'RUC/CI',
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
            // radiobutton en vez de <select> (pedido explícito,
            // 2026-09-19: solo 2 opciones reales, ganan espacio en fila
            // — ver scaffold_helper::scaffold_campos(), tipo 'radio').
            'condicion_venta' => [
                'label'    => 'Condición de venta',
                'tipo'     => 'radio',
                'opciones' => ['contado' => 'Contado', 'credito' => 'Crédito'],
                'reglas'   => 'required',
            ],
            // radiobutton, solo 2 opciones (pedido explícito, 2026-09-19:
            // "este superformulario es para cargar solamente
            // comprobantes formato papel", vale tanto para carga nueva
            // como para editar/verificar). El ENUM de `comprobantes`
            // sigue teniendo 4 valores (el bot, al capturar por OCR/
            // Marangatú, puede producir 'virtual'/'electronico' — ver
            // ResumenComprobante::MEDIO_GENERACION_SET/ImportadorMarangatu)
            // pero esos 2 ya no se eligen desde acá.
            'medio_generacion' => [
                'label'    => 'Medio de generación',
                'tipo'     => 'radio',
                'opciones' => [
                    // "Autoimpr" (acortado, pedido explícito 2026-09-19):
                    // el valor guardado sigue siendo 'autoimpresor', esto
                    // es solo la etiqueta — "Autoimpresor" no entraba al
                    // lado de "Preimpreso" sin achicar la letra demasiado.
                    'autoimpresor' => 'Autoimpr',
                    'preimpreso'   => 'Preimpreso',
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
            // Campo VIRTUAL: no es una columna de comprobantes (no lleva
            // 'reglas' ni 'perteneceA', ManejaCamposTrait lo ignora al
            // guardar) — es un atajo de UI para no elegir 3 veces la
            // misma cuenta. El usuario decide acá si esta compra es
            // Mercadería/Servicios Básicos/Alquiler/Equipos... y
            // factico.espejarCuenta() (ver 'data-cuenta-espejo' en
            // scaffold_helper::cuenta_picker) copia esa elección a los
            // 3 baldes de abajo apenas se elige — esos 3 siguen siendo
            // los que de verdad se guardan y usa AsientoGenerador.
            'cuenta' => [
                'label'    => 'Cuenta',
                'tipo'     => 'cuenta',
                'hint'     => 'A qué gasto/costo/ingreso corresponde este comprobante (Mercadería, Servicios Básicos, Alquiler, Equipos...) — se aplica a los 3 montos de abajo.',
                'opciones' => $empresaId ? model(CuentaContable::class)->paraSelect($empresaId) : [],
                'espejo'   => ['cuenta_grav_10_id', 'cuenta_grav_5_id', 'cuenta_exenta_id'],
            ],
            'gravado_10' => ['label' => 'Gravado 10%', 'tipo' => 'monto', 'reglas' => 'permit_empty|is_natural'],
            // "es una mercadería o un bien de uso" — a qué cuenta del
            // plan de cuentas imputar CADA balde. Ocultos (pedido
            // explícito: mostrarlos aparte solo confundía, ya que
            // siempre terminan mostrando lo mismo que "Cuenta" de
            // arriba) — solo los pisa "Cuenta" vía 'espejo'; si se deja
            // vacío, sigue resolviéndose por la cuenta por defecto del
            // libro (ver AsientoGenerador/ImputacionContable).
            'cuenta_grav_10_id' => [
                'tipo'       => 'hidden',
                'perteneceA' => CuentaContable::class,
                'reglas'     => 'permit_empty|is_natural_no_zero',
            ],
            'gravado_5' => ['label' => 'Gravado 5%', 'tipo' => 'monto', 'reglas' => 'permit_empty|is_natural'],
            'cuenta_grav_5_id' => [
                'tipo'       => 'hidden',
                'perteneceA' => CuentaContable::class,
                'reglas'     => 'permit_empty|is_natural_no_zero',
            ],
            'exento' => ['label' => 'Exento', 'tipo' => 'monto', 'reglas' => 'permit_empty|is_natural'],
            'cuenta_exenta_id' => [
                'tipo'       => 'hidden',
                'perteneceA' => CuentaContable::class,
                'reglas'     => 'permit_empty|is_natural_no_zero',
            ],
            // Montos de retención (IVA/Renta) que un agente de retención
            // le retuvo a la empresa en una venta, o que la empresa le
            // retuvo a un proveedor en una compra — de carga manual,
            // como en el comprobante de retención real (no se calculan
            // solos). Ver AsientoGenerador para cómo entran al asiento:
            // restan de la cuenta de caja/clientes/proveedores y van a
            // una cuenta de retención aparte, distinta según sea venta
            // (a favor, activo) o compra (a pagar, pasivo).
            'retencion_iva' => ['label' => 'Retención IVA', 'tipo' => 'monto', 'reglas' => 'permit_empty|is_natural'],
            'retencion_renta' => ['label' => 'Retención Renta', 'tipo' => 'monto', 'reglas' => 'permit_empty|is_natural'],
            // "[F8] Gast/Inv" de Starsoft: partir la compra entre gasto e
            // inversión (bien de uso) — solo aplica a compras/egresos
            // (AsientoGenerador rechaza un monto acá en una venta). Sin
            // "cuenta por defecto" posible: qué activo fijo es (Rodados,
            // Muebles y Útiles...) varía comprobante a comprobante.
            'monto_inversion' => ['label' => 'Monto inversión (activo fijo)', 'tipo' => 'monto', 'reglas' => 'permit_empty|is_natural'],
            'cuenta_inversion_id' => [
                'label'      => 'Cuenta de inversión',
                'tipo'       => 'cuenta',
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
