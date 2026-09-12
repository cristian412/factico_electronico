<?php

use CodeIgniter\Router\RouteCollection;

/** @var RouteCollection $routes */
$routes->get('/', 'Dashboard::index', ['filter' => 'auth']);

$routes->get('login', 'Auth::login');
$routes->post('login', 'Auth::attempt');
$routes->get('logout', 'Auth::logout');
$routes->get('registro', 'Auth::registro');
$routes->post('registro', 'Auth::crearContador');

$routes->group('empresas', ['filter' => 'auth'], static function ($routes) {
    $routes->get('/', 'EmpresasController::index');
    $routes->get('nuevo', 'EmpresasController::nuevo');
    $routes->post('/', 'EmpresasController::crear');
    $routes->get('(:num)/editar', 'EmpresasController::editar/$1');
    $routes->post('(:num)', 'EmpresasController::actualizar/$1');
    $routes->post('(:num)/eliminar', 'EmpresasController::eliminar/$1');
});

$routes->group('comprobantes', ['filter' => 'auth'], static function ($routes) {
    $routes->get('/', 'ComprobantesController::index');
    $routes->get('nuevo', 'ComprobantesController::nuevo');
    $routes->post('/', 'ComprobantesController::crear');
    $routes->get('(:num)/editar', 'ComprobantesController::editar/$1');
    $routes->post('(:num)', 'ComprobantesController::actualizar/$1');
    $routes->post('(:num)/eliminar', 'ComprobantesController::eliminar/$1');
});

$routes->group('documentos', ['filter' => 'auth'], static function ($routes) {
    $routes->get('/', 'DocumentosController::index');
    $routes->get('nuevo', 'DocumentosController::nuevo');
    $routes->post('/', 'DocumentosController::crear');
    $routes->get('(:num)/editar', 'DocumentosController::editar/$1');
    $routes->post('(:num)', 'DocumentosController::actualizar/$1');
    $routes->post('(:num)/eliminar', 'DocumentosController::eliminar/$1');
    $routes->get('(:num)/archivo', 'DocumentosController::archivo/$1');
});

$routes->group('empresas/(:num)/cuentas', ['filter' => 'auth'], static function ($routes) {
    $routes->get('/', 'CuentaContableController::index/$1');
    $routes->post('plantilla', 'CuentaContableController::cargarPlantilla/$1');
    $routes->get('nuevo', 'CuentaContableController::nuevo/$1');
    $routes->post('/', 'CuentaContableController::crear/$1');
    $routes->get('(:num)/editar', 'CuentaContableController::editar/$1/$2');
    $routes->post('(:num)', 'CuentaContableController::actualizar/$1/$2');
    $routes->post('(:num)/eliminar', 'CuentaContableController::eliminar/$1/$2');
});

$routes->group('empresas/(:num)/configuracion-contable', ['filter' => 'auth'], static function ($routes) {
    $routes->get('/', 'ConfiguracionContableController::index/$1');
    $routes->post('/', 'ConfiguracionContableController::guardar/$1');
    $routes->post('imputaciones', 'ConfiguracionContableController::crearImputacion/$1');
    $routes->post('imputaciones/(:num)/eliminar', 'ConfiguracionContableController::eliminarImputacion/$1/$2');
});

$routes->group('empresas/(:num)', ['filter' => 'auth'], static function ($routes) {
    $routes->get('libro-diario', 'LibrosContablesController::diario/$1');
    $routes->get('libro-mayor', 'LibrosContablesController::mayor/$1');
    $routes->get('balance', 'LibrosContablesController::balance/$1');
    $routes->get('resultados', 'LibrosContablesController::resultados/$1');
});

$routes->group('cobros', ['filter' => 'auth'], static function ($routes) {
    $routes->get('/', 'CobrosController::index');
    $routes->get('nuevo', 'CobrosController::nuevo');
    $routes->post('/', 'CobrosController::crear');
    $routes->get('(:num)/editar', 'CobrosController::editar/$1');
    $routes->post('(:num)', 'CobrosController::actualizar/$1');
    $routes->post('(:num)/eliminar', 'CobrosController::eliminar/$1');
});

// Bot de Telegram: pública, la llama Telegram directo (sin sesión, sin CSRF).
$routes->post('bot-telegram/webhook', 'BotTelegramController::webhook');

$routes->group('integraciones', ['filter' => 'auth'], static function ($routes) {
    $routes->get('telegram', 'IntegracionesController::telegram');
    $routes->post('telegram/generar-codigo', 'IntegracionesController::generarCodigo');
});
