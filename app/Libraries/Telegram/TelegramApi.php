<?php

namespace App\Libraries\Telegram;

use CodeIgniter\HTTP\CURLRequest;
use Config\Integraciones;
use Throwable;

class TelegramApi
{
    private CURLRequest $http;
    private string $token;

    public function __construct(?CURLRequest $http = null, ?string $token = null)
    {
        $this->http  = $http ?? service('curlrequest');
        $this->token = $token ?? config(Integraciones::class)->telegramToken;
    }

    public function enviarMensaje(string $chatId, string $texto, ?array $teclado = null): array
    {
        $params = ['chat_id' => $chatId, 'text' => $texto];

        if ($teclado !== null) {
            $params['reply_markup'] = json_encode($teclado);
        }

        return $this->llamar('sendMessage', $params);
    }

    public function responderCallback(string $callbackQueryId, string $texto = ''): array
    {
        return $this->llamar('answerCallbackQuery', ['callback_query_id' => $callbackQueryId, 'text' => $texto]);
    }

    /** @return ?string el file_path que da Telegram, para armar la URL de descarga */
    public function rutaDeArchivo(string $fileId): ?string
    {
        $info = $this->llamar('getFile', ['file_id' => $fileId]);

        return $info['result']['file_path'] ?? null;
    }

    public function descargarArchivo(string $filePath): ?string
    {
        try {
            $response = $this->http->request('GET', "https://api.telegram.org/file/bot{$this->token}/{$filePath}", ['timeout' => 20]);

            return (string) $response->getBody();
        } catch (Throwable $e) {
            log_message('error', 'TelegramApi::descargarArchivo: ' . $e->getMessage());

            return null;
        }
    }

    private function llamar(string $metodo, array $params): array
    {
        try {
            $response = $this->http->request('POST', "https://api.telegram.org/bot{$this->token}/{$metodo}", [
                'form_params' => $params,
                'timeout'     => 10,
            ]);

            return json_decode((string) $response->getBody(), true) ?? [];
        } catch (Throwable $e) {
            log_message('error', "TelegramApi::{$metodo}: " . $e->getMessage());

            return ['ok' => false];
        }
    }
}
