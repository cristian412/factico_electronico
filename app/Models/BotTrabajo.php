<?php

namespace App\Models;

use CodeIgniter\Model;

class BotTrabajo extends Model
{
    protected $table         = 'bot_trabajos';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $allowedFields = ['chat_id', 'tipo', 'payload', 'estado', 'intentos', 'error_mensaje'];
    protected $useTimestamps = true;
    protected $dateFormat    = 'datetime';
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';

    private const MAX_INTENTOS = 3;

    public function encolar(string $chatId, string $tipo, array $payload): int
    {
        return $this->insert([
            'chat_id' => $chatId,
            'tipo'    => $tipo,
            'payload' => json_encode($payload),
            'estado'  => 'pendiente',
        ], true);
    }

    /**
     * Toma el trabajo pendiente más viejo y lo marca 'procesando' de
     * forma atómica (UPDATE ... WHERE estado='pendiente', reintentando
     * si otro worker se lo llevó primero) — así corre bien aunque el
     * cron dispare dos procesos superpuestos.
     */
    public function tomarSiguiente(): ?array
    {
        $db = db_connect();

        for ($intento = 0; $intento < 5; $intento++) {
            $fila = $this->where('estado', 'pendiente')->orderBy('id')->first();

            if (! $fila) {
                return null;
            }

            $db->table($this->table)
                ->where('id', $fila['id'])
                ->where('estado', 'pendiente')
                ->update(['estado' => 'procesando', 'updated_at' => date('Y-m-d H:i:s')]);

            if ($db->affectedRows() > 0) {
                $fila['estado']  = 'procesando';
                $fila['payload'] = json_decode($fila['payload'], true) ?? [];

                return $fila;
            }
            // otro worker lo tomó primero — probamos con el siguiente
        }

        return null;
    }

    /**
     * Ids pendientes AL MOMENTO de llamarla — una foto fija. El worker
     * la usa para procesar cada trabajo como máximo una vez por pasada,
     * aunque falle y vuelva a quedar 'pendiente': ese reintento espera
     * a la PRÓXIMA pasada de cron, no a la misma, para no quemar los
     * 3 intentos en el mismo segundo si algo está caído de verdad.
     */
    public function idsPendientes(): array
    {
        return array_column($this->where('estado', 'pendiente')->orderBy('id')->select('id')->findAll(), 'id');
    }

    /** Toma un trabajo puntual por id, si sigue pendiente (atómico, igual que tomarSiguiente()). */
    public function tomar(int $id): ?array
    {
        $db = db_connect();
        $db->table($this->table)->where('id', $id)->where('estado', 'pendiente')
            ->update(['estado' => 'procesando', 'updated_at' => date('Y-m-d H:i:s')]);

        if ($db->affectedRows() === 0) {
            return null; // otro worker lo tomó primero, o ya no está pendiente
        }

        $fila            = $this->find($id);
        $fila['payload'] = json_decode($fila['payload'], true) ?? [];

        return $fila;
    }

    public function marcarCompletado(int $id): void
    {
        $this->update($id, ['estado' => 'completado']);
    }

    /** @return bool true si va a reintentarse, false si ya agotó los intentos (falla definitiva) */
    public function marcarError(int $id, string $motivo): bool
    {
        $fila     = $this->find($id);
        $intentos = ((int) ($fila['intentos'] ?? 0)) + 1;
        $agotado  = $intentos >= self::MAX_INTENTOS;

        $this->update($id, [
            'estado'        => $agotado ? 'error' : 'pendiente',
            'intentos'      => $intentos,
            'error_mensaje' => $motivo,
        ]);

        return ! $agotado;
    }
}
