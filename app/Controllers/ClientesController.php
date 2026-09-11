<?php

namespace App\Controllers;

use App\Controllers\Crud\CrudController;
use App\Models\Cliente;

class ClientesController extends CrudController
{
    protected string $modelClass    = Cliente::class;
    protected string $ruta          = 'clientes';
    protected string $titulo        = 'Clientes';
    protected string $tituloSingular = 'Cliente';

    protected array $campos = [
        'razon_social' => [
            'label'     => 'Razón social',
            'tipo'      => 'text',
            'requerido' => true,
            'reglas'    => 'required|min_length[3]|max_length[150]',
        ],
        'ruc' => [
            'label'  => 'RUC',
            'tipo'   => 'text',
            'reglas' => 'permit_empty|max_length[20]',
        ],
        'dv' => [
            'label'  => 'DV',
            'tipo'   => 'text',
            'reglas' => 'permit_empty|max_length[2]',
        ],
        'telefono' => [
            'label' => 'Teléfono',
            'tipo'  => 'text',
        ],
        'correo' => [
            'label'  => 'Correo',
            'tipo'   => 'email',
            'reglas' => 'permit_empty|valid_email',
        ],
        'estado' => [
            'label'     => 'Estado',
            'tipo'      => 'select',
            'opciones'  => ['activo' => 'Activo', 'inactivo' => 'Inactivo'],
            'requerido' => true,
            'reglas'    => 'required',
        ],
        'iva_afecto' => [
            'label' => 'Afecto a IVA',
            'tipo'  => 'checkbox',
        ],
        'iva_vto' => [
            'label'  => 'Día de vencimiento IVA',
            'tipo'   => 'number',
            'reglas' => 'permit_empty|is_natural|less_than_equal_to[31]',
        ],
        'irp_afecto' => [
            'label' => 'Afecto a IRP',
            'tipo'  => 'checkbox',
        ],
        'irp_rsp_afecto' => [
            'label' => 'IRP - Responsabilidad',
            'tipo'  => 'checkbox',
        ],
        'marangatu_pass' => ['label' => 'Clave Marangatú', 'tipo' => 'text', 'sensible' => true],
        'ips_rei_pass'   => ['label' => 'Clave IPS REI', 'tipo' => 'text', 'sensible' => true],
        'siara_pass'     => ['label' => 'Clave SIARA', 'tipo' => 'text', 'sensible' => true],
        'hechauka_pass'  => ['label' => 'Clave Hechauka', 'tipo' => 'text', 'sensible' => true],
        'mt_reop_pass'   => ['label' => 'Clave MT REOP', 'tipo' => 'text', 'sensible' => true],
        'seprelad_pass'  => ['label' => 'Clave SEPRELAD', 'tipo' => 'text', 'sensible' => true],
    ];

    protected array $columnas = [
        'razon_social' => 'Razón social',
        'ruc'           => 'RUC',
        'estado'        => 'Estado',
    ];
}
