<?php

use CodeIgniter\Router\RouteCollection;

/** @var RouteCollection $routes */
$routes->get('/', 'Dashboard::index', ['filter' => 'auth']);

$routes->get('login', 'Auth::login');
$routes->post('login', 'Auth::attempt');
$routes->get('logout', 'Auth::logout');
$routes->get('registro', 'Auth::registro');
$routes->post('registro', 'Auth::crearContador');
$routes->get('verificar-email/(:any)', 'Auth::verificarEmail/$1');
$routes->get('login/recuperar', 'Auth::recuperar');
$routes->post('login/recuperar', 'Auth::enviarRecuperacion');
$routes->get('login/restablecer/(:any)', 'Auth::restablecer/$1');
$routes->post('login/restablecer/(:any)', 'Auth::guardarNuevaPassword/$1');
$routes->get('reenviar-verificacion', 'Auth::reenviarVerificacion', ['filter' => 'auth']);

$routes->group('empresas', ['filter' => 'auth'], static function ($routes) {
    $routes->get('/', 'EmpresasController::index');
    $routes->get('nuevo', 'EmpresasController::nuevo');
    $routes->post('/', 'EmpresasController::crear');
    $routes->get('(:num)', 'EmpresasController::panel/$1');
    $routes->get('(:num)/editar', 'EmpresasController::editar/$1');
    $routes->post('(:num)', 'EmpresasController::actualizar/$1');
    $routes->post('(:num)/eliminar', 'EmpresasController::eliminar/$1');
    $routes->get('(:num)/logo', 'EmpresasController::logo/$1');
    $routes->get('(:num)/fondo-sidebar', 'EmpresasController::fondoSidebar/$1');
});

// El alta/edición (con foto, OCR y validación SET) vive en
// CargaComprobantesController, no en ComprobantesController — ver el
// docblock de esa clase. Índice y baja siguen siendo CRUD genérico.
$routes->group('comprobantes', ['filter' => 'auth'], static function ($routes) {
    $routes->get('/', 'ComprobantesController::index');
    $routes->post('(:num)/eliminar', 'ComprobantesController::eliminar/$1');

    $routes->get('nuevo', 'CargaComprobantesController::nuevo');
    $routes->post('/', 'CargaComprobantesController::crear');
    $routes->get('(:num)/editar', 'CargaComprobantesController::editar/$1');
    $routes->post('(:num)', 'CargaComprobantesController::actualizar/$1');
    $routes->post('(:num)/anular', 'CargaComprobantesController::anular/$1');
    $routes->post('(:num)/rechazar', 'CargaComprobantesController::rechazar/$1');
    $routes->get('(:num)/foto', 'CargaComprobantesController::foto/$1');
    $routes->post('ocr', 'CargaComprobantesController::ocr');
    $routes->get('consultar-identificador/(:segment)', 'CargaComprobantesController::identificador/$1');
    $routes->get('validar-timbrado', 'CargaComprobantesController::validarTimbrado');
    $routes->get('siguiente-numero', 'CargaComprobantesController::siguienteNumero');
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

// Pública, sin 'auth': la llama la app de Vercel factico-ruc-intake, sin
// sesión — se identifica con el header X-Api-Key (ver
// PreinscripcionesRucController::recibir).
$routes->post('preinscripciones-ruc/recibir', 'PreinscripcionesRucController::recibir');

$routes->group('preinscripciones-ruc', ['filter' => 'auth'], static function ($routes) {
    $routes->get('/', 'PreinscripcionesRucController::index');
    $routes->get('(:num)', 'PreinscripcionesRucController::ver/$1');
    $routes->post('(:num)/estado', 'PreinscripcionesRucController::actualizarEstado/$1');
    $routes->get('(:num)/archivo/(:segment)', 'PreinscripcionesRucController::archivo/$1/$2');
    $routes->get('(:num)/clave-marangatu', 'PreinscripcionesRucController::verClaveMarangatu/$1');
});

// Públicas, sin 'auth': cuentas de contribuyente + panel "mis trámites" de
// la app de Vercel — mismo esquema de X-Api-Key que preinscripciones-ruc/recibir.
$routes->group('contribuyentes', static function ($routes) {
    $routes->post('registrar', 'ContribuyentesController::registrar');
    $routes->post('login', 'ContribuyentesController::login');
    $routes->post('google', 'ContribuyentesController::google');
    $routes->get('(:num)/tramites', 'ContribuyentesController::tramites/$1');
    $routes->post('tramites/(:num)/clave-marangatu', 'ContribuyentesController::guardarClaveMarangatu/$1');
});

// Deliberadamente SIN filtro 'auth': es el link que se comparte con el
// contribuyente (WhatsApp, etc.) para que vea su propio PDF sin
// necesitar una cuenta — por eso usa el hash, no el id numérico
// predecible. Ver DocumentosController::compartido().
$routes->get('documentos/compartido/(:segment)', 'DocumentosController::compartido/$1');

$routes->group('empresas/(:num)/cuentas', ['filter' => 'auth'], static function ($routes) {
    $routes->get('/', 'CuentaContableController::index/$1');
    $routes->post('plantilla', 'CuentaContableController::cargarPlantilla/$1');
    $routes->get('importar', 'CuentaContableController::importar/$1');
    $routes->get('importar/plantilla-csv', 'CuentaContableController::plantillaCsv/$1');
    $routes->post('importar', 'CuentaContableController::analizarImportacion/$1');
    $routes->get('importar/vista-previa', 'CuentaContableController::vistaPreviaImportacion/$1');
    $routes->post('importar/confirmar', 'CuentaContableController::confirmarImportacion/$1');
    $routes->get('nuevo', 'CuentaContableController::nuevo/$1');
    $routes->post('/', 'CuentaContableController::crear/$1');
    $routes->get('(:num)/editar', 'CuentaContableController::editar/$1/$2');
    $routes->post('(:num)', 'CuentaContableController::actualizar/$1/$2');
    $routes->post('(:num)/eliminar', 'CuentaContableController::eliminar/$1/$2');
    $routes->post('vaciar', 'CuentaContableController::vaciar/$1');
});

$routes->group('empresas/(:num)/timbrados', ['filter' => 'auth'], static function ($routes) {
    $routes->get('/', 'EmpresaTimbradosController::index/$1');
    $routes->get('nuevo', 'EmpresaTimbradosController::nuevo/$1');
    $routes->post('/', 'EmpresaTimbradosController::crear/$1');
    $routes->get('(:num)/editar', 'EmpresaTimbradosController::editar/$1/$2');
    $routes->post('(:num)', 'EmpresaTimbradosController::actualizar/$1/$2');
    $routes->post('(:num)/eliminar', 'EmpresaTimbradosController::eliminar/$1/$2');
});

$routes->group('empresas/(:num)/marangatu', ['filter' => 'auth'], static function ($routes) {
    $routes->get('/', 'EmpresaMarangatuController::index/$1');
    $routes->get('(:num)', 'EmpresaMarangatuController::ver/$1/$2');
});

$routes->group('empresas/(:num)/configuracion-contable', ['filter' => 'auth'], static function ($routes) {
    $routes->get('/', 'ConfiguracionContableController::index/$1');
    $routes->post('venta', 'ConfiguracionContableController::guardarVenta/$1');
    $routes->post('compras', 'ConfiguracionContableController::guardarCompras/$1');
    $routes->post('defaults', 'ConfiguracionContableController::guardarDefaults/$1');
    $routes->post('imputaciones', 'ConfiguracionContableController::guardarImputaciones/$1');
});

$routes->group('empresas/(:num)', ['filter' => 'auth'], static function ($routes) {
    $routes->get('libro-diario', 'LibrosContablesController::diario/$1');
    $routes->get('libro-mayor', 'LibrosContablesController::mayor/$1');
    $routes->get('balance', 'LibrosContablesController::balance/$1');
    $routes->get('resultados', 'LibrosContablesController::resultados/$1');
    $routes->post('consultar-marangatu/iniciar', 'EmpresasController::consultarMarangatuIniciar/$1');
    $routes->get('consultar-marangatu/estado/(:segment)', 'EmpresasController::consultarMarangatuEstado/$1/$2');
    $routes->get('consultar-marangatu/resultado/(:segment)', 'EmpresasController::consultarMarangatuResultado/$1/$2');
});

$routes->group('empresas/(:num)/periodo/(:segment)', ['filter' => 'auth'], static function ($routes) {
    $routes->get('/', 'PeriodoFiscalController::index/$1/$2');
    $routes->post('pdf', 'PeriodoFiscalController::subirPdf/$1/$2');
    $routes->post('imagenes', 'PeriodoFiscalController::subirImagenes/$1/$2');
    $routes->post('lote/(:num)/pagina/(:num)', 'PeriodoFiscalController::procesarPagina/$1/$2/$3/$4');
    $routes->post('marangatu', 'PeriodoFiscalController::importarMarangatu/$1/$2');
    $routes->post('documento', 'PeriodoFiscalController::subirDocumento/$1/$2');
    $routes->get('registro-set', 'PeriodoFiscalController::descargarRegistroSet/$1/$2');
    $routes->post('presentar-dj-iva/iniciar', 'PeriodoFiscalController::presentarDjIvaIniciar/$1/$2');
    $routes->get('presentar-dj-iva/estado/(:segment)', 'PeriodoFiscalController::presentarDjIvaEstado/$1/$2/$3');
    $routes->post('presentar-talon/iniciar', 'PeriodoFiscalController::presentarTalonIniciar/$1/$2');
    $routes->get('presentar-talon/estado/(:segment)', 'PeriodoFiscalController::presentarTalonEstado/$1/$2/$3');
    $routes->post('procesar-comprobantes-virtuales/iniciar', 'PeriodoFiscalController::procesarComprobantesIniciar/$1/$2');
    $routes->get('procesar-comprobantes-virtuales/estado/(:segment)', 'PeriodoFiscalController::procesarComprobantesEstado/$1/$2/$3');
});

$routes->group('cobros', ['filter' => 'auth'], static function ($routes) {
    $routes->get('/', 'CobrosController::index');
    $routes->get('nuevo', 'CobrosController::nuevo');
    $routes->post('/', 'CobrosController::crear');
    $routes->get('(:num)/editar', 'CobrosController::editar/$1');
    $routes->post('(:num)', 'CobrosController::actualizar/$1');
    $routes->post('(:num)/eliminar', 'CobrosController::eliminar/$1');
    $routes->post('(:num)/emitir-factura', 'CobrosController::emitirFactura/$1');
    $routes->get('estado-emision', 'CobrosController::estadoEmision');
});

// Deliberadamente SIN filtro 'auth': es el link que se comparte con la
// empresa (WhatsApp, etc.) para que vea su propio PDF sin necesitar una
// cuenta -- por eso usa el hash, no el id numérico predecible. Ver
// CobrosController::compartida() y DocumentosController::compartido().
$routes->get('cobros/compartido/(:segment)', 'CobrosController::compartida/$1');

// Bot de Telegram: pública, la llama Telegram directo (sin sesión, sin CSRF).
$routes->post('bot-telegram/webhook', 'BotTelegramController::webhook');

$routes->group('integraciones', ['filter' => 'auth'], static function ($routes) {
    $routes->get('telegram', 'IntegracionesController::telegram');
    $routes->post('telegram/generar-codigo', 'IntegracionesController::generarCodigo');
    $routes->get('preinscripciones-ruc', 'IntegracionesController::preinscripcionesRuc');
    $routes->post('preinscripciones-ruc/generar-clave', 'IntegracionesController::generarApiKeyPreinscripciones');
});

$routes->group('estudio', ['filter' => 'auth'], static function ($routes) {
    $routes->get('apariencia', 'EstudioController::apariencia');
    $routes->post('apariencia', 'EstudioController::guardarApariencia');
    $routes->get('fondo-sidebar', 'EstudioController::fondoSidebar');
});

$routes->group('estudio/usuarios', ['filter' => 'auth'], static function ($routes) {
    $routes->get('/', 'UsuariosController::index');
    $routes->get('nuevo', 'UsuariosController::nuevo');
    $routes->post('/', 'UsuariosController::crear');
    $routes->get('(:num)/editar', 'UsuariosController::editar/$1');
    $routes->post('(:num)', 'UsuariosController::actualizar/$1');
    $routes->post('(:num)/eliminar', 'UsuariosController::eliminar/$1');
});
