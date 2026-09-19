<?php

namespace App\Controllers;

use App\Models\Contador;
use App\Models\Plan;
use App\Models\Usuario;

class Auth extends BaseController
{
    public function login()
    {
        if (session()->get('usuario_id')) {
            return redirect()->to('/');
        }

        return view('auth/login');
    }

    public function attempt()
    {
        $email    = (string) $this->request->getPost('email');
        $password = (string) $this->request->getPost('password');

        $usuario = model(Usuario::class)->verificarPassword($email, $password);

        if (! $usuario) {
            return redirect()->to('/login')->withInput()->with('error', 'Email o contraseña incorrectos.');
        }

        session()->regenerate();
        session()->set([
            'usuario_id'        => $usuario['id'],
            'contador_id'       => $usuario['contador_id'],
            'nombre'            => $usuario['nombre'],
            'rol'               => $usuario['rol'],
            'email'             => $usuario['email'],
            'email_verificado'  => $usuario['email_verificado_at'] !== null,
        ]);

        // Sin scoping de tenant en juego acá: se actualiza por primary key.
        model(Usuario::class)->update($usuario['id'], ['ultimo_login_at' => date('Y-m-d H:i:s')]);

        return redirect()->to('/');
    }

    public function logout()
    {
        session()->destroy();

        return redirect()->to('/login')->with('success', 'Sesión cerrada.');
    }

    public function registro()
    {
        if (session()->get('usuario_id')) {
            return redirect()->to('/');
        }

        return view('auth/registro', [
            'planes' => model(Plan::class)->where('activo', 1)->findAll(),
        ]);
    }

    public function crearContador()
    {
        $rules = [
            'razon_social'                => 'required|min_length[3]|max_length[150]',
            'email_contacto'              => 'required|valid_email|is_unique[contadores.email_contacto]',
            'email_contacto_confirmacion' => 'required|matches[email_contacto]',
            'plan_id'                     => 'required|is_natural_no_zero',
            'nombre'                      => 'required|min_length[2]|max_length[150]',
            'email'                       => 'required|valid_email|is_unique[usuarios.email]',
            'email_confirmacion'          => 'required|matches[email]',
            'password'                    => 'required|min_length[8]',
        ];

        $mensajes = [
            'email_contacto_confirmacion' => ['matches' => 'El email de contacto no coincide con su confirmación.'],
            'email_confirmacion'          => ['matches' => 'Tu email no coincide con su confirmación.'],
        ];

        if (! $this->validate($rules, $mensajes)) {
            return redirect()->to('/registro')->withInput()->with('errors', $this->validator->getErrors());
        }

        $db = db_connect();
        $db->transStart();

        $contadorId = model(Contador::class)->insert([
            'razon_social'   => $this->request->getPost('razon_social'),
            'email_contacto' => $this->request->getPost('email_contacto'),
            'plan_id'        => $this->request->getPost('plan_id'),
            'estado'         => 'trial',
        ]);

        $usuarioModel = model(Usuario::class);

        $usuarioId = $usuarioModel->insert([
            'contador_id' => $contadorId,
            'nombre'      => $this->request->getPost('nombre'),
            'email'       => $this->request->getPost('email'),
            'password'    => $this->request->getPost('password'),
            'rol'         => 'owner',
        ]);

        $db->transComplete();

        if ($db->transStatus() === false) {
            return redirect()->to('/registro')->withInput()->with('error', 'No se pudo crear el estudio, intentá de nuevo.');
        }

        $this->enviarEmailVerificacion($usuarioModel, (int) $usuarioId, (string) $this->request->getPost('email'));

        return redirect()->to('/login')->with('success', 'Estudio creado. Te mandamos un email para verificar tu cuenta, y ya podés iniciar sesión.');
    }

    public function verificarEmail(string $token)
    {
        $ok = model(Usuario::class)->verificarEmail($token);

        if (! $ok) {
            return redirect()->to('/login')->with('error', 'El link de verificación no es válido o venció. Podés pedir uno nuevo desde tu cuenta.');
        }

        session()->set('email_verificado', true);

        return redirect()->to('/login')->with('success', 'Email verificado correctamente.');
    }

    public function reenviarVerificacion()
    {
        $usuarioId = session()->get('usuario_id');

        if (! $usuarioId) {
            return redirect()->to('/login');
        }

        $usuarioModel = model(Usuario::class);
        $usuario      = $usuarioModel->find($usuarioId);

        if (! $usuario || $usuario['email_verificado_at'] !== null) {
            return redirect()->back();
        }

        $this->enviarEmailVerificacion($usuarioModel, (int) $usuario['id'], (string) $usuario['email']);

        return redirect()->back()->with('success', 'Te reenviamos el email de verificación.');
    }

    public function recuperar()
    {
        return view('auth/recuperar');
    }

    public function enviarRecuperacion()
    {
        if (! $this->validate(['email' => 'required|valid_email'])) {
            return redirect()->to('/login/recuperar')->withInput()->with('errors', $this->validator->getErrors());
        }

        $email    = (string) $this->request->getPost('email');
        $resultado = model(Usuario::class)->generarTokenRecuperacion($email);

        if ($resultado !== null) {
            $link = site_url('login/restablecer/' . $resultado['token']);

            $this->enviarEmail(
                $resultado['usuario']['email'],
                'Recuperar contraseña · FACTICO',
                "Hola {$resultado['usuario']['nombre']},\n\n"
                    . "Pediste restablecer tu contraseña en FACTICO. Entrá a este link (válido por 1 hora):\n\n{$link}\n\n"
                    . "Si no fuiste vos, ignorá este email.",
            );
        }

        // Mensaje genérico siempre, exista o no el email: no revelamos qué cuentas existen.
        return redirect()->to('/login')->with('success', 'Si el email está registrado, te enviamos un link para restablecer tu contraseña.');
    }

    public function restablecer(string $token)
    {
        if (! model(Usuario::class)->tokenRecuperacionValido($token)) {
            return redirect()->to('/login/recuperar')->with('error', 'El link para restablecer tu contraseña no es válido o venció. Pedí uno nuevo.');
        }

        return view('auth/restablecer', ['token' => $token]);
    }

    public function guardarNuevaPassword(string $token)
    {
        if (! $this->validate(['password' => 'required|min_length[8]', 'password_confirmacion' => 'required|matches[password]'])) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $ok = model(Usuario::class)->restablecerPassword($token, (string) $this->request->getPost('password'));

        if (! $ok) {
            return redirect()->to('/login/recuperar')->with('error', 'El link para restablecer tu contraseña no es válido o venció. Pedí uno nuevo.');
        }

        return redirect()->to('/login')->with('success', 'Contraseña actualizada. Ya podés iniciar sesión.');
    }

    private function enviarEmailVerificacion(Usuario $usuarioModel, int $usuarioId, string $email): void
    {
        $token = $usuarioModel->generarTokenVerificacion($usuarioId);
        $link  = site_url('verificar-email/' . $token);

        $this->enviarEmail(
            $email,
            'Verificá tu email · FACTICO',
            "¡Bienvenido a FACTICO!\n\nConfirmá tu email entrando a este link (válido por 24 horas):\n\n{$link}\n\n"
                . "Si no creaste esta cuenta, ignorá este mensaje.",
        );
    }

    private function enviarEmail(string $to, string $asunto, string $mensaje): bool
    {
        $email = \Config\Services::email();
        $email->setFrom(env('email.fromEmail', 'noreply@factico.com.py'), env('email.fromName', 'FACTICO'));
        $email->setTo($to);
        $email->setSubject($asunto);
        $email->setMessage($mensaje);

        $enviado = $email->send();

        if (! $enviado) {
            log_message('error', 'No se pudo enviar email a {to}: {debug}', [
                'to'    => $to,
                'debug' => $email->printDebugger(['headers']),
            ]);
        }

        return $enviado;
    }
}
