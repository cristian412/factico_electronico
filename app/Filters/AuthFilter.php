<?php

namespace App\Filters;

use App\Libraries\TenantContext;
use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Exige sesión activa y arma el tenant del request (decisión §2.02).
 * Se aplica por ruta (`['filter' => 'auth']`), no global, para que
 * login/registro sigan siendo públicos.
 */
class AuthFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        $session = session();

        if (! $session->get('usuario_id')) {
            return redirect()->to('/login')->with('error', 'Iniciá sesión para continuar.');
        }

        TenantContext::set($session->get('contador_id'));
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        // Evita que el tenant de este request se filtre a otro si el
        // proceso PHP se reutiliza (ej. worker mode).
        TenantContext::clear();
    }
}
