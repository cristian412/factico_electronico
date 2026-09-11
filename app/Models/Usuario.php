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
}
