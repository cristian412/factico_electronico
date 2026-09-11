<?php

/**
 * Plantilla inicial de plan de cuentas, para no arrancar de una
 * pantalla en blanco. Estructura estándar paraguaya de 5 niveles,
 * inspirada en la que mostró Cristian de Starsoft Millenium — no es
 * un calco, es un esqueleto razonable que cada cliente termina de
 * adaptar a su realidad.
 */

return [
    ['codigo' => '1',     'nombre' => 'ACTIVO',                        'naturaleza' => 'deudora',   'asignable' => false],
    ['codigo' => '11',    'nombre' => 'ACTIVO CORRIENTE',               'naturaleza' => 'deudora',   'asignable' => false],
    ['codigo' => '111',   'nombre' => 'DISPONIBILIDADES',               'naturaleza' => 'deudora',   'asignable' => false],
    ['codigo' => '1111',  'nombre' => 'CAJAS',                          'naturaleza' => 'deudora',   'asignable' => false],
    ['codigo' => '11111', 'nombre' => 'Caja',                           'naturaleza' => 'deudora',   'asignable' => true],
    ['codigo' => '11112', 'nombre' => 'Caja Chica',                     'naturaleza' => 'deudora',   'asignable' => true],
    ['codigo' => '1112',  'nombre' => 'BANCOS',                         'naturaleza' => 'deudora',   'asignable' => false],
    ['codigo' => '11121', 'nombre' => 'Banco Cuenta Corriente',         'naturaleza' => 'deudora',   'asignable' => true],
    ['codigo' => '112',   'nombre' => 'CRÉDITOS',                       'naturaleza' => 'deudora',   'asignable' => false],
    ['codigo' => '1121',  'nombre' => 'CUENTAS A COBRAR',               'naturaleza' => 'deudora',   'asignable' => false],
    ['codigo' => '11211', 'nombre' => 'Clientes',                       'naturaleza' => 'deudora',   'asignable' => true],
    ['codigo' => '11212', 'nombre' => 'IVA Crédito 10%',                'naturaleza' => 'deudora',   'asignable' => true],
    ['codigo' => '11213', 'nombre' => 'IVA Crédito 5%',                 'naturaleza' => 'deudora',   'asignable' => true],
    ['codigo' => '113',   'nombre' => 'BIENES DE CAMBIO',               'naturaleza' => 'deudora',   'asignable' => false],
    ['codigo' => '1131',  'nombre' => 'Mercaderías',                    'naturaleza' => 'deudora',   'asignable' => true],
    ['codigo' => '12',    'nombre' => 'ACTIVO NO CORRIENTE',            'naturaleza' => 'deudora',   'asignable' => false],
    ['codigo' => '121',   'nombre' => 'BIENES DE USO',                  'naturaleza' => 'deudora',   'asignable' => false],
    ['codigo' => '1211',  'nombre' => 'Muebles y Útiles',                'naturaleza' => 'deudora',   'asignable' => true],
    ['codigo' => '1212',  'nombre' => 'Rodados',                        'naturaleza' => 'deudora',   'asignable' => true],
    ['codigo' => '2',     'nombre' => 'PASIVO',                         'naturaleza' => 'acreedora', 'asignable' => false],
    ['codigo' => '21',    'nombre' => 'PASIVO CORRIENTE',               'naturaleza' => 'acreedora', 'asignable' => false],
    ['codigo' => '211',   'nombre' => 'DEUDAS COMERCIALES',             'naturaleza' => 'acreedora', 'asignable' => false],
    ['codigo' => '2111',  'nombre' => 'Proveedores',                    'naturaleza' => 'acreedora', 'asignable' => true],
    ['codigo' => '212',   'nombre' => 'DEUDAS FISCALES',                'naturaleza' => 'acreedora', 'asignable' => false],
    ['codigo' => '2121',  'nombre' => 'IVA Débito 10%',                 'naturaleza' => 'acreedora', 'asignable' => true],
    ['codigo' => '2122',  'nombre' => 'IVA Débito 5%',                  'naturaleza' => 'acreedora', 'asignable' => true],
    ['codigo' => '2123',  'nombre' => 'Retenciones a Pagar',            'naturaleza' => 'acreedora', 'asignable' => true],
    ['codigo' => '3',     'nombre' => 'PATRIMONIO NETO',                'naturaleza' => 'acreedora', 'asignable' => false],
    ['codigo' => '31',    'nombre' => 'Capital',                        'naturaleza' => 'acreedora', 'asignable' => true],
    ['codigo' => '32',    'nombre' => 'Resultado del Ejercicio',        'naturaleza' => 'acreedora', 'asignable' => true],
    ['codigo' => '4',     'nombre' => 'INGRESOS',                       'naturaleza' => 'acreedora', 'asignable' => false],
    ['codigo' => '41',    'nombre' => 'Ventas',                         'naturaleza' => 'acreedora', 'asignable' => false],
    ['codigo' => '411',   'nombre' => 'Ventas Gravadas 10%',            'naturaleza' => 'acreedora', 'asignable' => true],
    ['codigo' => '412',   'nombre' => 'Ventas Gravadas 5%',             'naturaleza' => 'acreedora', 'asignable' => true],
    ['codigo' => '413',   'nombre' => 'Ventas Exentas',                 'naturaleza' => 'acreedora', 'asignable' => true],
    ['codigo' => '5',     'nombre' => 'EGRESOS',                        'naturaleza' => 'deudora',   'asignable' => false],
    ['codigo' => '51',    'nombre' => 'Costo de Mercaderías Vendidas',  'naturaleza' => 'deudora',   'asignable' => true],
    ['codigo' => '52',    'nombre' => 'GASTOS',                         'naturaleza' => 'deudora',   'asignable' => false],
    ['codigo' => '521',   'nombre' => 'Gastos de Administración',       'naturaleza' => 'deudora',   'asignable' => true],
    ['codigo' => '522',   'nombre' => 'Gastos de Venta',                'naturaleza' => 'deudora',   'asignable' => true],
    ['codigo' => '523',   'nombre' => 'Gastos Generales',               'naturaleza' => 'deudora',   'asignable' => true],
];
