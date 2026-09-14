<?php

namespace App\Controllers;

use App\Models\Contador;
use CodeIgniter\Exceptions\PageNotFoundException;

/**
 * Configuración del estudio mismo (no de una empresa) — su identidad
 * visual: primario/secundario, y ahora el fondo del sidebar en sí
 * (color + opacidad + imagen opcional), que hasta acá era un negro fijo
 * sin excepción. Mismo patrón visual que empresas/form.php, pero sin
 * pestañas ni logo de empresa — son dos cosas que configurar, no una
 * ficha entera.
 */
class EstudioController extends BaseController
{
    public function apariencia()
    {
        $contador = model(Contador::class)->find(session()->get('contador_id'));

        return view('estudio/apariencia', [
            'titulo'           => 'Apariencia del estudio',
            'activeNav'        => 'apariencia',
            'contador'         => $contador,
            'paleta'           => empresa_paleta(),
            'paletaSidebar'    => fondo_sidebar_paleta(),
        ]);
    }

    public function guardarApariencia()
    {
        $reglas = [
            'color'                  => 'permit_empty|regex_match[/^#[0-9a-fA-F]{6}$/]',
            'color_secundario'       => 'permit_empty|regex_match[/^#[0-9a-fA-F]{6}$/]',
            'color_fondo_sidebar'    => 'permit_empty|regex_match[/^#[0-9a-fA-F]{6}$/]',
            'opacidad_fondo_sidebar' => 'permit_empty|is_natural|less_than_equal_to[100]',
        ];

        if (! $this->validate($reglas)) {
            return redirect()->to(site_url('estudio/apariencia'))->withInput()->with('errors', $this->validator->getErrors());
        }

        $contadorId = session()->get('contador_id');

        model(Contador::class)->update($contadorId, [
            'color'                  => $this->request->getPost('color') ?: null,
            'color_secundario'       => $this->request->getPost('color_secundario') ?: null,
            'color_fondo_sidebar'    => $this->request->getPost('color_fondo_sidebar') ?: null,
            'opacidad_fondo_sidebar' => $this->request->getPost('opacidad_fondo_sidebar') ?: null,
        ]);

        $this->guardarImagenSiVino($contadorId);

        if ($this->request->getPost('quitar_imagen_fondo')) {
            model(Contador::class)->skipValidation(true)->update($contadorId, ['imagen_fondo_sidebar' => null]);
        }

        return redirect()->to(site_url('estudio/apariencia'))->with('success', 'Apariencia guardada.');
    }

    /** Sirve la imagen de fondo del sidebar — mismo patrón que EmpresasController::logo(). */
    public function fondoSidebar()
    {
        $contador = model(Contador::class)->find(session()->get('contador_id'));

        if (! $contador || empty($contador['imagen_fondo_sidebar'])) {
            throw PageNotFoundException::forPageNotFound();
        }

        $ruta = WRITEPATH . 'uploads/estudio/' . $contador['id'] . '/' . $contador['imagen_fondo_sidebar'];

        if (! is_file($ruta)) {
            throw PageNotFoundException::forPageNotFound();
        }

        $tipo = match (pathinfo($ruta, PATHINFO_EXTENSION)) {
            'svg'   => 'image/svg+xml',
            'png'   => 'image/png',
            'webp'  => 'image/webp',
            default => 'image/jpeg',
        };

        return $this->response->setContentType($tipo)->setBody(file_get_contents($ruta));
    }

    private function guardarImagenSiVino(int $contadorId): void
    {
        $archivo = $this->request->getFile('imagen_fondo_sidebar');

        if (! $archivo || ! $archivo->isValid() || $archivo->hasMoved()) {
            return;
        }

        $carpeta = WRITEPATH . 'uploads/estudio/' . $contadorId;

        if (! is_dir($carpeta)) {
            mkdir($carpeta, 0755, true);
        }

        $ext    = strtolower($archivo->getClientExtension() ?: $archivo->guessExtension() ?: 'jpg');
        $nombre = 'fondo-sidebar.' . $ext;
        $archivo->move($carpeta, $nombre, true);

        model(Contador::class)->skipValidation(true)->update($contadorId, ['imagen_fondo_sidebar' => $nombre]);
    }
}
