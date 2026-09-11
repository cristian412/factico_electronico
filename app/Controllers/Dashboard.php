<?php

namespace App\Controllers;

use App\Models\Contador;

/**
 * Placeholder protegido: prueba que AuthFilter + TenantContext funcionan
 * de punta a punta. El contenido real llega en Fase 1.
 */
class Dashboard extends BaseController
{
    public function index()
    {
        $contador = model(Contador::class)->find(session()->get('contador_id'));

        return view('dashboard/index', ['contador' => $contador, 'titulo' => 'Inicio']);
    }
}
