<?php

namespace App\Models;

/**
 * Cuenta del contribuyente en la app pública (factico-ruc-intake). Mismo
 * patrón que Usuario: `password` es virtual, se hashea antes de tocar la
 * base y nunca se guarda ni se lee en claro. `google_sub` identifica una
 * cuenta que entró (también) con Google — las dos formas de login pueden
 * convivir en la misma fila si el contribuyente usó ambas con el mismo email.
 */
class Contribuyente extends TenantModel
{
    protected $table            = 'contribuyentes';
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
        'google_sub',
        'email_verificado_at',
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
        $contribuyente = $this->where('email', $email)->first();

        if (! $contribuyente || empty($contribuyente['password_hash'])
            || ! password_verify($password, $contribuyente['password_hash'])) {
            return false;
        }

        return $contribuyente;
    }

    /**
     * Busca por email dentro del contador actual (TenantContext) y, si no
     * existe, crea la cuenta — usada tanto por el alta con Google (donde no
     * hay contraseña) como, en el futuro, por cualquier otro flujo que solo
     * necesite "asegurarme de que esta persona tiene cuenta acá".
     */
    public function buscarOCrearPorEmail(string $email, string $nombre, ?string $googleSub = null): array
    {
        $existente = $this->where('email', $email)->first();

        if ($existente) {
            if ($googleSub && empty($existente['google_sub'])) {
                $this->update($existente['id'], ['google_sub' => $googleSub]);
                $existente['google_sub'] = $googleSub;
            }

            return $existente;
        }

        $id = $this->insert([
            'nombre'              => $nombre,
            'email'               => $email,
            'google_sub'          => $googleSub,
            'email_verificado_at' => $googleSub ? date('Y-m-d H:i:s') : null,
        ], true);

        return $this->find($id);
    }
}
