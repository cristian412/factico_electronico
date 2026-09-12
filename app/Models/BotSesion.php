<?php

namespace App\Models;

use CodeIgniter\Model;

class BotSesion extends Model
{
    protected $table         = 'bot_sesiones';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $allowedFields = ['chat_id', 'ruc_base', 'empresa_id', 'libro', 'borrador', 'editando'];
    protected $useTimestamps = true;
    protected $dateFormat    = 'datetime';
    protected $createdField  = ''; // la tabla no tiene created_at, solo updated_at
    protected $updatedField  = 'updated_at';

    public function paraChat(string $chatId): array
    {
        $fila = $this->where('chat_id', $chatId)->first();

        if ($fila) {
            return $fila;
        }

        $id = $this->insert(['chat_id' => $chatId], true);

        return $this->find($id);
    }

    public function guardarBorrador(string $chatId, array $datos): void
    {
        $this->paraChat($chatId);
        $this->where('chat_id', $chatId)->set(['borrador' => json_encode($datos)])->update();
    }

    public function borrador(string $chatId): ?array
    {
        $fila = $this->where('chat_id', $chatId)->first();

        if (empty($fila['borrador'])) {
            return null;
        }

        $datos = json_decode($fila['borrador'], true);

        return is_array($datos) ? $datos : null;
    }

    public function limpiarBorrador(string $chatId): void
    {
        $this->where('chat_id', $chatId)->set(['borrador' => null, 'editando' => 0])->update();
    }
}
