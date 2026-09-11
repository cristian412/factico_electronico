<?php

use CodeIgniter\Router\RouteCollection;

/** @var RouteCollection $routes */
$routes->get('/', 'Dashboard::index', ['filter' => 'auth']);

$routes->get('login', 'Auth::login');
$routes->post('login', 'Auth::attempt');
$routes->get('logout', 'Auth::logout');
$routes->get('registro', 'Auth::registro');
$routes->post('registro', 'Auth::crearContador');

$routes->group('clientes', ['filter' => 'auth'], static function ($routes) {
    $routes->get('/', 'ClientesController::index');
    $routes->get('nuevo', 'ClientesController::nuevo');
    $routes->post('/', 'ClientesController::crear');
    $routes->get('(:num)/editar', 'ClientesController::editar/$1');
    $routes->post('(:num)', 'ClientesController::actualizar/$1');
    $routes->post('(:num)/eliminar', 'ClientesController::eliminar/$1');
});

$routes->group('comprobantes', ['filter' => 'auth'], static function ($routes) {
    $routes->get('/', 'ComprobantesController::index');
    $routes->get('nuevo', 'ComprobantesController::nuevo');
    $routes->post('/', 'ComprobantesController::crear');
    $routes->get('(:num)/editar', 'ComprobantesController::editar/$1');
    $routes->post('(:num)', 'ComprobantesController::actualizar/$1');
    $routes->post('(:num)/eliminar', 'ComprobantesController::eliminar/$1');
});
