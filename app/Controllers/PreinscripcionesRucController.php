<?php

namespace App\Controllers;

use App\Libraries\TenantContext;
use App\Models\Contador;
use App\Models\PreinscripcionRuc;
use CodeIgniter\Exceptions\PageNotFoundException;

/**
 * Recibe y muestra las solicitudes de inscripción al RUC que junta la app
 * pública factico-ruc-intake (Next.js, Vercel) — ver
 * /Users/cristianamarillacloss/Sites/factico-ruc-intake. Esa app NO
 * automatiza nada contra Marangatú: solo junta datos + 2 fotos (cédula,
 * selfie con cédula en mano) y los manda acá para que un contador los
 * revise; recién después alguien del estudio (humano, resolviendo el
 * captcha a mano) hace la carga real en Marangatú.
 *
 * recibir() es pública (sin filtro 'auth', Routes.php) porque la llama
 * esa app sin sesión — se identifica con X-Api-Key, igual en espíritu al
 * código de vinculación del bot de Telegram (ver Contador::
 * generarApiKeyPreinscripciones). El resto de los métodos sí requieren
 * sesión y usan el TenantContext de siempre.
 */
class PreinscripcionesRucController extends BaseController
{
    public function recibir()
    {
        $apiKey = trim((string) $this->request->getHeaderLine('X-Api-Key'));
        if ($apiKey === '') {
            return $this->response->setStatusCode(401)->setJSON(['error' => 'Falta X-Api-Key']);
        }

        $contador = model(Contador::class)->where('api_key_preinscripciones', $apiKey)->first();
        if (! $contador) {
            return $this->response->setStatusCode(401)->setJSON(['error' => 'X-Api-Key inválida']);
        }

        $solicitudRaw     = $this->request->getPost('solicitud');
        $contribuyenteId  = $this->request->getPost('contribuyenteId');
        $cedula           = $this->request->getFile('cedula');
        $selfie           = $this->request->getFile('selfie');

        if (! is_string($solicitudRaw) || ! $cedula || ! $cedula->isValid() || ! $selfie || ! $selfie->isValid()) {
            return $this->response->setStatusCode(400)->setJSON([
                'error' => 'Faltan campos obligatorios (solicitud, cedula, selfie)',
            ]);
        }

        $solicitud = json_decode($solicitudRaw, true);
        if (! is_array($solicitud)) {
            return $this->response->setStatusCode(400)->setJSON(['error' => 'solicitud no es JSON válido']);
        }

        TenantContext::set((int) $contador['id']);

        try {
            $contribuyenteIdValido = null;
            if ($contribuyenteId) {
                $contribuyente = model(\App\Models\Contribuyente::class)->find((int) $contribuyenteId);
                $contribuyenteIdValido = $contribuyente ? (int) $contribuyente['id'] : null;
            }

            $id = model(PreinscripcionRuc::class)->insert([
                'contador_id'       => $contador['id'],
                'contribuyente_id'  => $contribuyenteIdValido,
                'estado'            => 'iniciado',
                'tipo_inscripcion'  => $solicitud['tipoInscripcion'] ?? 'FISICO',
                'tipo_documento'    => $solicitud['generales']['tipoDocumento'] ?? '',
                'numero_documento'  => $solicitud['generales']['numeroDocumento'] ?? '',
                'nombres'           => $solicitud['generales']['nombres'] ?? null,
                'apellidos'         => $solicitud['generales']['apellidos'] ?? null,
                'correo_principal'  => $solicitud['generales']['correoPrincipal'] ?? '',
                'datos_json'        => json_encode($solicitud),
            ], true);

            $carpeta = WRITEPATH . 'uploads/preinscripciones-ruc/' . $contador['id'] . '/' . $id;
            if (! is_dir($carpeta)) {
                mkdir($carpeta, 0755, true);
            }

            $cedula->move($carpeta, 'cedula.jpg', true);
            $selfie->move($carpeta, 'selfie.jpg', true);

            model(PreinscripcionRuc::class)->update($id, [
                'cedula_archivo' => 'cedula.jpg',
                'selfie_archivo' => 'selfie.jpg',
            ]);
        } finally {
            TenantContext::clear();
        }

        return $this->response->setStatusCode(201)->setJSON(['ok' => true, 'id' => $id]);
    }

    public function index()
    {
        $filas = model(PreinscripcionRuc::class)->orderBy('created_at', 'DESC')->findAll();

        $columnas = [
            'nombre'    => 'Nombre',
            'documento' => 'Documento',
            'correo'    => 'Correo',
            'estado'    => 'Estado',
            'fecha'     => 'Recibido',
        ];

        foreach ($filas as &$fila) {
            $nombre           = trim(($fila['nombres'] ?? '') . ' ' . ($fila['apellidos'] ?? ''));
            $fila['nombre']   = $nombre !== '' ? $nombre : '—';
            $fila['documento'] = $fila['tipo_documento'] . ' ' . $fila['numero_documento'];
            $fila['correo']    = $fila['correo_principal'];
            $fila['estado']    = PreinscripcionRuc::ESTADOS[$fila['estado']] ?? $fila['estado'];
            $fila['fecha']     = $fila['created_at'];
        }
        unset($fila);

        return view('preinscripciones_ruc/index', [
            'titulo'    => 'Preinscripciones RUC',
            'activeNav' => 'preinscripciones-ruc',
            'columnas'  => $columnas,
            'filas'     => $filas,
        ]);
    }

    public function ver($id)
    {
        $fila = model(PreinscripcionRuc::class)->find($id);
        if (! $fila) {
            throw PageNotFoundException::forPageNotFound();
        }

        return view('preinscripciones_ruc/ver', [
            'titulo'       => 'Preinscripción RUC',
            'activeNav'    => 'preinscripciones-ruc',
            'fila'         => $fila,
            'datos'        => json_decode($fila['datos_json'], true) ?? [],
            'estados'      => PreinscripcionRuc::ESTADOS,
            'pasosEnOrden' => PreinscripcionRuc::ESTADOS_EN_ORDEN,
        ]);
    }

    /** El contador revela la clave de Marangatú del contribuyente para gestionar el trámite él mismo. */
    public function verClaveMarangatu($id)
    {
        $fila = model(PreinscripcionRuc::class)->find($id);
        if (! $fila) {
            throw PageNotFoundException::forPageNotFound();
        }

        return $this->response->setJSON(['clave' => model(PreinscripcionRuc::class)->verClaveMarangatu($fila)]);
    }

    public function actualizarEstado($id)
    {
        $fila = model(PreinscripcionRuc::class)->find($id);
        if (! $fila) {
            throw PageNotFoundException::forPageNotFound();
        }

        model(PreinscripcionRuc::class)->update($id, [
            'estado'      => $this->request->getPost('estado'),
            'observacion' => $this->request->getPost('observacion'),
        ]);

        return redirect()->to(site_url('preinscripciones-ruc/' . $id))->with('success', 'Actualizado.');
    }

    /** $tipo: 'cedula' o 'selfie'. Mismo patrón que Documento::archivo(). */
    public function archivo($id, $tipo)
    {
        $fila = model(PreinscripcionRuc::class)->find($id);
        $campo = $tipo === 'selfie' ? 'selfie_archivo' : 'cedula_archivo';

        if (! $fila || empty($fila[$campo])) {
            throw PageNotFoundException::forPageNotFound();
        }

        $ruta = WRITEPATH . 'uploads/preinscripciones-ruc/' . $fila['contador_id'] . '/' . $fila['id'] . '/' . $fila[$campo];

        if (! is_file($ruta)) {
            throw PageNotFoundException::forPageNotFound();
        }

        return $this->servirArchivoCacheado($ruta, 'image/jpeg');
    }
}
