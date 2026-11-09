<?php

namespace App\Controllers;

use CodeIgniter\Controller;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Psr\Log\LoggerInterface;

/**
 * BaseController provides a convenient place for loading components
 * and performing functions that are needed by all your controllers.
 *
 * Extend this class in any new controllers:
 * ```
 *     class Home extends BaseController
 * ```
 *
 * For security, be sure to declare any new methods as protected or private.
 */
abstract class BaseController extends Controller
{
    /**
     * Be sure to declare properties for any property fetch you initialized.
     * The creation of dynamic property is deprecated in PHP 8.2.
     */

    // protected $session;

    protected $helpers = ['url', 'form', 'scaffold', 'branding', 'texto', 'marangatu'];

    /**
     * @return void
     */
    public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger)
    {
        // Load here all helpers you want to be available in your controllers that extend BaseController.
        // Caution: Do not put the this below the parent::initController() call below.
        // $this->helpers = ['form', 'url'];

        // Caution: Do not edit this line.
        parent::initController($request, $response, $logger);

        // Preload any models, libraries, etc, here.
        // $this->session = service('session');
    }

    /**
     * Sirve un archivo ya escapado del webroot (logo, foto de comprobante,
     * PDF de documento, fondo de sidebar) con ETag/Cache-Control, y
     * responde 304 si el navegador ya lo tiene — sin esto cada visita a
     * una pantalla con una de estas imágenes/PDFs volvía a bajar el
     * archivo entero (se vio un caso real: 2.2MB por fila en /empresas
     * para un ícono de 38px). No se usa para achicar nada acá — eso, si
     * corresponde, se hace al guardar el archivo (ver
     * EmpresasController::guardarLogoSiVino()).
     */
    /**
     * $nombreDescarga (opcional) es el nombre con el que se guarda el
     * archivo si el usuario hace "Guardar como" — 'inline', no
     * 'attachment', para no cambiar el comportamiento actual de abrir
     * en una pestaña nueva (ver "Ver PDF" en Documentos).
     */
    protected function servirArchivoCacheado(string $ruta, string $tipo, ?string $nombreDescarga = null)
    {
        $etag = '"' . md5_file($ruta) . '"';

        if (trim((string) $this->request->getHeaderLine('If-None-Match')) === $etag) {
            return $this->response->setStatusCode(304);
        }

        $respuesta = $this->response
            ->setContentType($tipo)
            ->setHeader('Cache-Control', 'private, max-age=604800')
            ->setHeader('ETag', $etag)
            ->setBody(file_get_contents($ruta));

        if ($nombreDescarga !== null) {
            $respuesta->setHeader('Content-Disposition', 'inline; filename="' . str_replace('"', '', $nombreDescarga) . '"');
        }

        return $respuesta;
    }

    /** Tipo MIME por extensión para los uploads de imagen (logo, fondo de sidebar) — svg/png/webp/jpg. */
    protected function tipoMimeImagen(string $ruta): string
    {
        return match (pathinfo($ruta, PATHINFO_EXTENSION)) {
            'svg'   => 'image/svg+xml',
            'png'   => 'image/png',
            'webp'  => 'image/webp',
            default => 'image/jpeg',
        };
    }
}
