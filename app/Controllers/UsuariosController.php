<?php

namespace App\Controllers;

use App\Controllers\Crud\CrudController;
use App\Models\Usuario;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Psr\Log\LoggerInterface;

/**
 * Staff del estudio (los usuarios que hacen login, no las empresas que
 * administran) — reservado al rol 'owner': un 'staff' no puede dar de
 * alta ni editar a otros usuarios del mismo contador. El email es único
 * a nivel de TODA la base (columna `usuarios.email`, ver la migración),
 * no por estudio, porque el login no elige tenant — por eso la regla
 * `is_unique` se arma a mano por acción en vez de venir fija en $campos,
 * como sí puede ser fija en cualquier otro CRUD de este sistema.
 */
class UsuariosController extends CrudController
{
    protected string $modelClass     = Usuario::class;
    protected string $ruta           = 'estudio/usuarios';
    protected string $titulo         = 'Usuarios';
    protected string $tituloSingular = 'Usuario';

    protected array $columnas = [
        'nombre' => 'Nombre',
        'email'  => 'Email',
        'rol'    => 'Rol',
        'activo' => 'Estado',
    ];

    public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger)
    {
        parent::initController($request, $response, $logger);

        $this->campos = [
            'nombre' => [
                'label'     => 'Nombre',
                'tipo'      => 'text',
                'requerido' => true,
                'reglas'    => 'required|min_length[2]|max_length[150]',
            ],
            'email' => [
                'label'     => 'Email',
                'tipo'      => 'email',
                'requerido' => true,
                'reglas'    => 'required|valid_email|max_length[150]', // is_unique se agrega por acción, ver abajo
            ],
            'password' => [
                'label'    => 'Contraseña',
                'tipo'     => 'password',
                'sensible' => true,
                'reglas'   => 'permit_empty|min_length[8]', // 'required' se agrega solo al crear, ver crear()
                'hint'     => 'Dejala vacía para no cambiarla.',
            ],
            'rol' => [
                'label'     => 'Rol',
                'tipo'      => 'select',
                'requerido' => true,
                'reglas'    => 'required|in_list[owner,staff]',
                'opciones'  => ['owner' => 'Dueño', 'staff' => 'Colaborador'],
            ],
            'matricula' => [
                'label'  => 'Matrícula profesional',
                'tipo'   => 'text',
                'reglas' => 'permit_empty|max_length[30]',
            ],
            'activo' => [
                'label' => 'Activo',
                'tipo'  => 'checkbox',
            ],
        ];
    }

    public function index()
    {
        if ($redir = $this->soloOwner()) {
            return $redir;
        }

        $filas = $this->modelo()->orderBy('nombre')->findAll();

        foreach ($filas as &$fila) {
            $fila['rol']    = $fila['rol'] === 'owner' ? 'Dueño' : 'Colaborador';
            $fila['activo'] = $fila['activo'] ? 'Activo' : 'Inactivo';
        }

        return view('crud/index', [
            'titulo'    => $this->titulo,
            'activeNav' => 'usuarios',
            'ruta'      => $this->ruta,
            'columnas'  => $this->columnas,
            'filas'     => $filas,
        ]);
    }

    public function nuevo()
    {
        if ($redir = $this->soloOwner()) {
            return $redir;
        }

        return view('crud/form', [
            'titulo'    => 'Nuevo usuario',
            'activeNav' => 'usuarios',
            'ruta'      => $this->ruta,
            'campos'    => $this->camposResueltos(),
            'valores'   => [],
            'accion'    => site_url($this->ruta),
        ]);
    }

    public function crear()
    {
        if ($redir = $this->soloOwner()) {
            return $redir;
        }

        $this->campos['email']['reglas']    = 'required|valid_email|max_length[150]|is_unique[usuarios.email]';
        $this->campos['password']['reglas'] = 'required|min_length[8]';

        if (! $this->validate($this->reglas())) {
            return redirect()->to(site_url($this->ruta . '/nuevo'))->withInput()->with('errors', $this->validator->getErrors());
        }

        $this->modelo()->insert($this->datosDelFormulario(false));

        return redirect()->to(site_url($this->ruta))->with('success', 'Usuario guardado.');
    }

    public function editar($id)
    {
        if ($redir = $this->soloOwner()) {
            return $redir;
        }

        $fila = $this->modelo()->find($id);

        if (! $fila) {
            throw PageNotFoundException::forPageNotFound();
        }

        return view('crud/form', [
            'titulo'    => 'Editar usuario',
            'activeNav' => 'usuarios',
            'ruta'      => $this->ruta,
            'campos'    => $this->camposResueltos(),
            'valores'   => $fila,
            'accion'    => site_url($this->ruta . '/' . $id),
        ]);
    }

    public function actualizar($id)
    {
        if ($redir = $this->soloOwner()) {
            return $redir;
        }

        $fila = $this->modelo()->find($id);

        if (! $fila) {
            throw PageNotFoundException::forPageNotFound();
        }

        $esUnoMismo = (int) $id === (int) session()->get('usuario_id');

        if ($esUnoMismo && ! $this->request->getPost('activo')) {
            return redirect()->to(site_url($this->ruta . '/' . $id . '/editar'))->withInput()->with('error', 'No podés desactivar tu propio usuario.');
        }

        if ($esUnoMismo && $this->request->getPost('rol') !== 'owner') {
            return redirect()->to(site_url($this->ruta . '/' . $id . '/editar'))->withInput()->with('error', 'No podés quitarte el rol de dueño.');
        }

        $this->campos['email']['reglas'] = 'required|valid_email|max_length[150]|is_unique[usuarios.email,id,' . (int) $id . ']';

        if (! $this->validate($this->reglas())) {
            return redirect()->to(site_url($this->ruta . '/' . $id . '/editar'))->withInput()->with('errors', $this->validator->getErrors());
        }

        $this->modelo()->update($id, $this->datosDelFormulario(true));

        return redirect()->to(site_url($this->ruta))->with('success', 'Usuario actualizado.');
    }

    public function eliminar($id)
    {
        if ($redir = $this->soloOwner()) {
            return $redir;
        }

        if ((int) $id === (int) session()->get('usuario_id')) {
            return redirect()->to(site_url($this->ruta))->with('error', 'No podés eliminar tu propio usuario.');
        }

        $this->modelo()->delete($id);

        return redirect()->to(site_url($this->ruta))->with('success', 'Usuario eliminado.');
    }

    /** Pantalla reservada al dueño del estudio — un 'staff' no administra a otros usuarios. */
    private function soloOwner()
    {
        if (session()->get('rol') !== 'owner') {
            return redirect()->to(site_url('/'))->with('error', 'Solo el dueño del estudio puede administrar usuarios.');
        }

        return null;
    }
}
