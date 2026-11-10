<?php

namespace App\Controllers;

use App\Libraries\TenantContext;
use App\Models\Contador;
use App\Models\Contribuyente;
use App\Models\PreinscripcionRuc;

/**
 * Cuentas de los contribuyentes (personas que quieren su RUC) para la app
 * pública factico-ruc-intake, y su panel de "mis trámites". Mismo patrón de
 * autenticación que PreinscripcionesRucController::recibir: sin sesión,
 * identificado por X-Api-Key (uno por contador/estudio) — la app de Vercel
 * hace de intermediaria de confianza (ahí vive NextAuth, acá solo llegan
 * llamadas de servidor a servidor con la clave compartida).
 *
 * NextAuth verifica Google del lado de Vercel (firma del id_token contra
 * las claves públicas de Google); acá confiamos en ese email ya verificado
 * cuando llega por /google. El login por email+contraseña, en cambio, lo
 * verifica esta clase (password_hash vive acá, no en Vercel).
 */
class ContribuyentesController extends BaseController
{
    private function resolverContador(): array|null
    {
        $apiKey = trim((string) $this->request->getHeaderLine('X-Api-Key'));
        if ($apiKey === '') {
            return null;
        }

        return model(Contador::class)->where('api_key_preinscripciones', $apiKey)->first();
    }

    private function conTenant(array $contador, callable $fn)
    {
        TenantContext::set((int) $contador['id']);

        try {
            return $fn();
        } finally {
            TenantContext::clear();
        }
    }

    public function registrar()
    {
        $contador = $this->resolverContador();
        if (! $contador) {
            return $this->response->setStatusCode(401)->setJSON(['error' => 'X-Api-Key inválida']);
        }

        $nombre   = trim((string) $this->request->getJsonVar('nombre'));
        $email    = trim((string) $this->request->getJsonVar('email'));
        $password = (string) $this->request->getJsonVar('password');

        if ($nombre === '' || $email === '' || strlen($password) < 8) {
            return $this->response->setStatusCode(400)->setJSON([
                'error' => 'Faltan datos (nombre, email, password de al menos 8 caracteres)',
            ]);
        }

        return $this->conTenant($contador, function () use ($nombre, $email, $password) {
            $yaExiste = model(Contribuyente::class)->where('email', $email)->first();
            if ($yaExiste) {
                return $this->response->setStatusCode(409)->setJSON(['error' => 'Ya existe una cuenta con ese email']);
            }

            $id = model(Contribuyente::class)->insert(['nombre' => $nombre, 'email' => $email, 'password' => $password], true);

            return $this->response->setStatusCode(201)->setJSON(['id' => $id, 'nombre' => $nombre, 'email' => $email]);
        });
    }

    public function login()
    {
        $contador = $this->resolverContador();
        if (! $contador) {
            return $this->response->setStatusCode(401)->setJSON(['error' => 'X-Api-Key inválida']);
        }

        $email    = trim((string) $this->request->getJsonVar('email'));
        $password = (string) $this->request->getJsonVar('password');

        return $this->conTenant($contador, function () use ($email, $password) {
            $contribuyente = model(Contribuyente::class)->verificarPassword($email, $password);
            if (! $contribuyente) {
                return $this->response->setStatusCode(401)->setJSON(['error' => 'Email o contraseña incorrectos']);
            }

            model(Contribuyente::class)->update($contribuyente['id'], ['ultimo_login_at' => date('Y-m-d H:i:s')]);

            return $this->response->setJSON(['id' => $contribuyente['id'], 'nombre' => $contribuyente['nombre'], 'email' => $contribuyente['email']]);
        });
    }

    /** Alta o login con Google — $email ya viene verificado por NextAuth del lado de Vercel. */
    public function google()
    {
        $contador = $this->resolverContador();
        if (! $contador) {
            return $this->response->setStatusCode(401)->setJSON(['error' => 'X-Api-Key inválida']);
        }

        $nombre    = trim((string) $this->request->getJsonVar('nombre'));
        $email     = trim((string) $this->request->getJsonVar('email'));
        $googleSub = trim((string) $this->request->getJsonVar('googleSub'));

        if ($email === '' || $googleSub === '') {
            return $this->response->setStatusCode(400)->setJSON(['error' => 'Faltan datos (email, googleSub)']);
        }

        return $this->conTenant($contador, function () use ($nombre, $email, $googleSub) {
            $contribuyente = model(Contribuyente::class)->buscarOCrearPorEmail($email, $nombre ?: $email, $googleSub);
            model(Contribuyente::class)->update($contribuyente['id'], ['ultimo_login_at' => date('Y-m-d H:i:s')]);

            return $this->response->setJSON(['id' => $contribuyente['id'], 'nombre' => $contribuyente['nombre'], 'email' => $contribuyente['email']]);
        });
    }

    /** "Mis trámites" del panel del contribuyente. */
    public function tramites($contribuyenteId)
    {
        $contador = $this->resolverContador();
        if (! $contador) {
            return $this->response->setStatusCode(401)->setJSON(['error' => 'X-Api-Key inválida']);
        }

        return $this->conTenant($contador, function () use ($contribuyenteId) {
            $contribuyente = model(Contribuyente::class)->find($contribuyenteId);
            if (! $contribuyente) {
                return $this->response->setStatusCode(404)->setJSON(['error' => 'Contribuyente no encontrado']);
            }

            $filas = model(PreinscripcionRuc::class)
                ->where('contribuyente_id', $contribuyenteId)
                ->orderBy('created_at', 'DESC')
                ->findAll();

            $tramites = array_map(static function (array $fila) {
                return [
                    'id'              => $fila['id'],
                    'tipo'            => 'Inscripción de RUC',
                    'estado'          => $fila['estado'],
                    'estadoLabel'     => PreinscripcionRuc::ESTADOS[$fila['estado']] ?? $fila['estado'],
                    'pasos'           => PreinscripcionRuc::ESTADOS_EN_ORDEN,
                    'tieneClaveMarangatu' => ! empty($fila['clave_marangatu_cifrada']),
                    'creadoEl'        => $fila['created_at'],
                ];
            }, $filas);

            return $this->response->setJSON(['tramites' => $tramites]);
        });
    }

    /**
     * El contribuyente carga/actualiza su contraseña de Marangatú para que
     * el contador gestione el trámite — se cifra al guardar
     * (PreinscripcionRuc::guardarClaveMarangatu), nunca se guarda en claro
     * ni se reenvía a ningún lado desde acá.
     */
    public function guardarClaveMarangatu($tramiteId)
    {
        $contador = $this->resolverContador();
        if (! $contador) {
            return $this->response->setStatusCode(401)->setJSON(['error' => 'X-Api-Key inválida']);
        }

        $contribuyenteId = (int) $this->request->getJsonVar('contribuyenteId');
        $clave           = (string) $this->request->getJsonVar('clave');

        if ($contribuyenteId <= 0 || $clave === '') {
            return $this->response->setStatusCode(400)->setJSON(['error' => 'Faltan datos (contribuyenteId, clave)']);
        }

        return $this->conTenant($contador, function () use ($tramiteId, $contribuyenteId, $clave) {
            $fila = model(PreinscripcionRuc::class)->find($tramiteId);
            if (! $fila || (int) $fila['contribuyente_id'] !== $contribuyenteId) {
                return $this->response->setStatusCode(404)->setJSON(['error' => 'Trámite no encontrado']);
            }

            model(PreinscripcionRuc::class)->guardarClaveMarangatu((int) $tramiteId, $clave);

            return $this->response->setJSON(['ok' => true]);
        });
    }
}
