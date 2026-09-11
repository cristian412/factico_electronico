<?
defined('BASEPATH') OR exit('No direct script access allowed');
/*
CREAR PROYECTO EN GOOGLE

console.developers.google.com

Crear Proyecto

Crear Credenciales -> ID de cliente de OAuth

URIs de redirección autorizados
Para usarse con las peticiones de un servidor web. Es la ruta de la aplicación a la que se redirecciona a los usuarios después de autenticarse en Google. A dicha ruta se añadirá el código de autorización de acceso. Debe tener un protocolo. No puede incluir fragmentos de URL ni rutas relativas. No puede ser una dirección IP pública.

http://DOMINIO.com/admin/users/check

*/

$config['googleplus']['application_name'] = 'Oficial de Justicia';
$config['googleplus']['client_id']        = '858724288829-80hqfrdtcukg2bibmdjd7s9clp1d691a.apps.googleusercontent.com';
// [REDACTADO 2026-09-11] Client secret real de OAuth en texto plano. Rotar
// desde console.developers.google.com si este proyecto de Google sigue vivo.
$config['googleplus']['client_secret']    = 'REDACTADO-ROTAR';
$config['googleplus']['redirect_uri']     = 'http://oficial18.tk/app/users/check';
$config['googleplus']['api_key']          = '';
$config['googleplus']['scopes']           = array();
