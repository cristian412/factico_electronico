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
            'usuario_id'  => $usuario['id'],
            'contador_id' => $usuario['contador_id'],
            'nombre'      => $usuario['nombre'],
            'rol'         => $usuario['rol'],
            'email'       => $usuario['email'],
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
            'razon_social'   => 'required|min_length[3]|max_length[150]',
            'email_contacto' => 'required|valid_email|is_unique[contadores.email_contacto]',
            'plan_id'        => 'required|is_natural_no_zero',
            'nombre'         => 'required|min_length[2]|max_length[150]',
            'email'          => 'required|valid_email|is_unique[usuarios.email]',
            'password'       => 'required|min_length[8]',
        ];

        if (! $this->validate($rules)) {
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

        model(Usuario::class)->insert([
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

        return redirect()->to('/login')->with('success', 'Estudio creado. Iniciá sesión.');
    }
}
