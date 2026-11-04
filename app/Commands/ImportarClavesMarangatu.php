<?php

namespace App\Commands;

use App\Models\Empresa;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

/**
 * Importación puntual de claves de Marangatú desde un export de texto
 * del gestor de contraseñas de Chrome (bloques "Username"/"Password"
 * repetidos, con líneas de ruido intercaladas — ver claves.txt).
 *
 * Solo completa `marangatu_pass` en empresas que TODAVÍA no tienen una
 * cargada — nunca pisa una clave existente — y solo cuando el RUC del
 * bloque matchea exacto con `empresas.ruc` (sin DV). Recorre TODAS las
 * empresas de TODOS los contadores (sin TenantContext), igual que
 * ActualizarTimbradosMarangatu.
 *
 * Uso: php spark marangatu:importar-claves /ruta/a/claves.txt
 */
class ImportarClavesMarangatu extends BaseCommand
{
    protected $group       = 'Factico';
    protected $name        = 'marangatu:importar-claves';
    protected $description = 'Completa marangatu_pass de empresas sin clave, a partir de un export Username/Password.';

    public function run(array $params)
    {
        $ruta = $params[0] ?? null;

        if (! $ruta || ! is_file($ruta)) {
            CLI::error('Pasá la ruta del archivo: php spark marangatu:importar-claves /ruta/a/claves.txt');

            return;
        }

        $pares = $this->parsear($ruta);
        CLI::write(count($pares) . ' par(es) RUC/clave encontrados en el archivo.', 'blue');

        $empresas     = model(Empresa::class)->findAll();
        $actualizadas = 0;
        $yaTenian     = 0;
        $sinMatch     = [];
        $rucsUsados   = [];

        foreach ($empresas as $empresa) {
            $ruc = trim((string) ($empresa['ruc'] ?? ''));

            if ($ruc === '' || ! isset($pares[$ruc])) {
                continue;
            }

            $rucsUsados[$ruc] = true;

            if (! empty($empresa['marangatu_pass'])) {
                $yaTenian++;
                continue;
            }

            model(Empresa::class)->update($empresa['id'], ['marangatu_pass' => $pares[$ruc]]);
            CLI::write("#{$empresa['id']} {$empresa['razon_social']} (RUC {$ruc}): clave cargada", 'green');
            $actualizadas++;
        }

        foreach (array_keys($pares) as $ruc) {
            if (! isset($rucsUsados[$ruc])) {
                $sinMatch[] = $ruc;
            }
        }

        CLI::write('');
        CLI::write("Listo: {$actualizadas} empresa(s) actualizada(s), {$yaTenian} ya tenían clave (sin tocar).", 'yellow');

        if ($sinMatch) {
            CLI::write(count($sinMatch) . ' RUC(s) del archivo sin empresa correspondiente: ' . implode(', ', $sinMatch), 'red');
        }
    }

    /** @return array<string,string> RUC => clave */
    private function parsear(string $ruta): array
    {
        $lineas = file($ruta, FILE_IGNORE_NEW_LINES);
        $pares  = [];
        $userActual = null;

        foreach ($lineas as $i => $linea) {
            $linea = trim($linea);

            if ($linea === 'Username' && isset($lineas[$i + 1])) {
                $userActual = trim($lineas[$i + 1]);
            } elseif ($linea === 'Password' && $userActual !== null && isset($lineas[$i + 1])) {
                $pares[$userActual] = trim($lineas[$i + 1]);
                $userActual = null;
            }
        }

        return $pares;
    }
}
