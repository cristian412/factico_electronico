<?php

namespace App\Models;

use CodeIgniter\Model;

/**
 * No extiende TenantModel a propósito: se consulta por chat_id, sin
 * tenant activo todavía — esta consulta es la que resuelve el tenant.
 */
class BotVinculacion extends Model
{
    protected $table         = 'bot_vinculaciones';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $allowedFields = ['contador_id', 'chat_id', 'telegram_nombre'];
    protected $useTimestamps = true;
    protected $dateFormat    = 'datetime';
    protected $createdField  = 'created_at';
    protected $updatedField  = ''; // la tabla no tiene updated_at

    public function contadorPara(string $chatId): ?int
    {
        $fila = $this->where('chat_id', $chatId)->first();

        return $fila['contador_id'] ?? null;
    }
}
