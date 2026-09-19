<?php

namespace App\Models;

/**
 * Staff de un contador (estudio). `password` es un campo virtual: se pasa
 * en texto plano al crear/actualizar y este modelo lo hashea antes de
 * tocar la base — nunca se guarda ni se lee en claro.
 */
class Usuario extends TenantModel
{
    protected $table            = 'usuarios';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = true;
    protected $deletedField     = 'deleted_at';
    protected $allowedFields    = [
        'contador_id',
        'nombre',
        'email',
        'password', // virtual, ver hashPassword()
        'password_hash',
        'rol',
        'matricula',
        'activo',
        'ultimo_login_at',
        'email_verificado_at',
        'email_verificacion_token',
        'email_verificacion_expira',
        'password_reset_token',
        'password_reset_expira',
    ];

    protected $useTimestamps = true;
    protected $dateFormat    = 'datetime';
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';

    protected $beforeInsert = ['setTenantOnInsert', 'hashPassword'];
    protected $beforeUpdate = ['hashPassword'];

    protected function hashPassword(array $row): array
    {
        if (! empty($row['data']['password'])) {
            $row['data']['password_hash'] = password_hash($row['data']['password'], PASSWORD_ARGON2ID);
        }
        unset($row['data']['password']);

        return $row;
    }

    public function verificarPassword(string $email, string $password): array|false
    {
        $usuario = $this->where('email', $email)->where('activo', 1)->first();

        if (! $usuario || ! password_verify($password, $usuario['password_hash'])) {
            return false;
        }

        return $usuario;
    }

    /**
     * Genera un token de verificación de email, lo guarda hasheado (24h de
     * validez) y devuelve el token en claro para armar el link del correo.
     */
    public function generarTokenVerificacion(int $usuarioId): string
    {
        $token = bin2hex(random_bytes(32));

        $this->update($usuarioId, [
            'email_verificacion_token'  => hash('sha256', $token),
            'email_verificacion_expira' => date('Y-m-d H:i:s', time() + 86400),
        ]);

        return $token;
    }

    public function verificarEmail(string $token): bool
    {
        $usuario = $this->where('email_verificacion_token', hash('sha256', $token))
            ->where('email_verificacion_expira >=', date('Y-m-d H:i:s'))
            ->first();

        if (! $usuario) {
            return false;
        }

        $this->update($usuario['id'], [
            'email_verificado_at'       => date('Y-m-d H:i:s'),
            'email_verificacion_token'  => null,
            'email_verificacion_expira' => null,
        ]);

        return true;
    }

    /**
     * Genera un token de recuperación de contraseña (1h de validez) para el
     * usuario con ese email, si existe. No revela si el email existe o no:
     * el llamador debe mostrar siempre el mismo mensaje genérico.
     */
    public function generarTokenRecuperacion(string $email): ?array
    {
        $usuario = $this->where('email', $email)->where('activo', 1)->first();

        if (! $usuario) {
            return null;
        }

        $token = bin2hex(random_bytes(32));

        $this->update($usuario['id'], [
            'password_reset_token'  => hash('sha256', $token),
            'password_reset_expira' => date('Y-m-d H:i:s', time() + 3600),
        ]);

        return ['usuario' => $usuario, 'token' => $token];
    }

    public function tokenRecuperacionValido(string $token): bool
    {
        return (bool) $this->where('password_reset_token', hash('sha256', $token))
            ->where('password_reset_expira >=', date('Y-m-d H:i:s'))
            ->first();
    }

    public function restablecerPassword(string $token, string $nuevaPassword): bool
    {
        $usuario = $this->where('password_reset_token', hash('sha256', $token))
            ->where('password_reset_expira >=', date('Y-m-d H:i:s'))
            ->first();

        if (! $usuario) {
            return false;
        }

        $this->update($usuario['id'], [
            'password'              => $nuevaPassword,
            'password_reset_token'  => null,
            'password_reset_expira' => null,
        ]);

        return true;
    }
}
