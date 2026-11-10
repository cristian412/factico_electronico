<?php

namespace App\Commands;

use App\Models\Contador;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

/**
 * Utilidad puntual para la puesta en marcha de factico-ruc-intake: lista
 * contadores (sin argumentos) o genera/asigna la api_key_preinscripciones
 * de uno dado su id. Mismo criterio que Contador::generarApiKeyPreinscripciones.
 *
 * Uso: php spark factico:api-key-preinscripciones [contadorId]
 */
class ApiKeyPreinscripciones extends BaseCommand
{
    protected $group       = 'Factico';
    protected $name        = 'factico:api-key-preinscripciones';
    protected $description = 'Lista contadores o genera la api_key_preinscripciones de uno.';

    public function run(array $params)
    {
        $contadorId = isset($params[0]) ? (int) $params[0] : null;
        $model      = model(Contador::class);

        if (! $contadorId) {
            $filas = $model->select('id, razon_social, email_contacto, api_key_preinscripciones')->findAll();
            foreach ($filas as $fila) {
                $tiene = $fila['api_key_preinscripciones'] ? 'sí' : 'no';
                CLI::write("#{$fila['id']}  {$fila['razon_social']}  <{$fila['email_contacto']}>  clave: {$tiene}");
            }

            return;
        }

        $clave = $model->generarApiKeyPreinscripciones($contadorId);
        CLI::write("Clave generada para contador #{$contadorId}: {$clave}", 'green');
    }
}
