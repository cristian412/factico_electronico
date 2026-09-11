<?php

namespace App\Controllers;

use App\Models\BotVinculacion;
use App\Models\Contador;

class IntegracionesController extends BaseController
{
    public function telegram()
    {
        $contadorId = session()->get('contador_id');
        $contador   = model(Contador::class)->find($contadorId);
        $chats      = model(BotVinculacion::class)->where('contador_id', $contadorId)->findAll();

        return view('integraciones/telegram', [
            'titulo'   => 'Bot de Telegram',
            'contador' => $contador,
            'chats'    => $chats,
        ]);
    }

    public function generarCodigo()
    {
        $contadorId = session()->get('contador_id');
        model(Contador::class)->generarCodigoVinculacion($contadorId);

        return redirect()->to(site_url('integraciones/telegram'))->with('success', 'Código generado.');
    }
}
