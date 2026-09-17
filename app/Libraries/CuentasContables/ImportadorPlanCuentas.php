<?php

namespace App\Libraries\CuentasContables;

use App\Libraries\TenantContext;
use App\Models\CuentaContable;
use App\Models\Empresa;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Reader\Csv;

/**
 * Importa el plan de cuentas propio de una empresa desde un archivo
 * .csv/.xlsx (columnas código/nombre/naturaleza/asignable — ver
 * `app/Views/cuentas_contables/importar.php` para el detalle exacto
 * que se le muestra al usuario). Deliberadamente partido en dos pasos,
 * `analizar()` (precálculo, no toca la base) y `importar()` (recién
 * ahí escribe) — a diferencia de ImportadorMarangatu (datos de
 * facturas ya oficiales, entra directo), acá un error de formato
 * puede arruinar el plan de cuentas entero de la empresa, así que
 * Cristian pidió explícitamente ver antes cómo quedaría.
 */
class ImportadorPlanCuentas
{
    private const COLUMNAS_REQUERIDAS = ['codigo', 'nombre', 'naturaleza'];
    private const COLUMNA_ASIGNABLE   = 'asignable';

    /**
     * @return array{
     *   filas: list<array{linea:int, codigo:string, nombre:string, naturaleza:?string, asignable:bool, nivel:int, estado:string, mensajes:list<string>}>,
     *   total:int, ok:int, errores:int, advertencias:int,
     *   empresa_tiene_cuentas: bool,
     * }
     */
    public function analizar(string $rutaArchivo, int $empresaId): array
    {
        $empresa = model(Empresa::class)->find($empresaId);
        if (! $empresa) {
            throw new \RuntimeException('Empresa no encontrada.');
        }

        [$encabezados, $filasCrudas] = $this->leerArchivo($rutaArchivo);

        $col = [];
        foreach ($encabezados as $i => $nombreCol) {
            $col[$this->normalizar((string) $nombreCol)] = $i;
        }

        foreach (self::COLUMNAS_REQUERIDAS as $requerida) {
            if (! isset($col[$requerida])) {
                throw new \RuntimeException('El archivo no tiene la columna "' . $requerida . '" — revisá que las columnas sean código, nombre, naturaleza y (opcional) asignable.');
            }
        }

        $tieneColumnaAsignable = isset($col[self::COLUMNA_ASIGNABLE]);

        // primera pasada: leer y normalizar cada celda
        $filas = [];
        foreach ($filasCrudas as $i => $cruda) {
            if (implode('', array_map('strval', $cruda)) === '') {
                continue;
            }

            $asignableCelda = $tieneColumnaAsignable ? trim((string) ($cruda[$col[self::COLUMNA_ASIGNABLE]] ?? '')) : '';

            $filas[] = [
                'linea'          => $i + 2, // +1 por el header, +1 porque las filas arrancan en 1
                'codigo'         => trim((string) ($cruda[$col['codigo']] ?? '')),
                'nombre'         => trim((string) ($cruda[$col['nombre']] ?? '')),
                'naturaleza_raw' => trim((string) ($cruda[$col['naturaleza']] ?? '')),
                'asignable_raw'  => $asignableCelda,
            ];
        }

        $todosLosCodigos = array_column($filas, 'codigo');

        // segunda pasada: validar, con el conjunto completo de códigos ya conocido (hace falta para inferir asignable/advertir sobre huérfanos)
        $codigosVistos = [];
        foreach ($filas as &$fila) {
            $mensajes = [];
            $estado   = 'ok';

            if ($fila['codigo'] === '') {
                $mensajes[] = 'Falta el código.';
                $estado = 'error';
            } elseif (! preg_match('/^[0-9]+(\.[0-9]+)*$/', $fila['codigo'])) {
                $mensajes[] = 'Código inválido — solo dígitos y puntos (ej. 01.01.01).';
                $estado = 'error';
            } elseif (strlen($fila['codigo']) > 20) {
                $mensajes[] = 'Código demasiado largo (máx. 20 caracteres).';
                $estado = 'error';
            } elseif (isset($codigosVistos[$fila['codigo']])) {
                $mensajes[] = 'Código repetido en el archivo (también en la línea ' . $codigosVistos[$fila['codigo']] . ').';
                $estado = 'error';
            } else {
                $codigosVistos[$fila['codigo']] = $fila['linea'];
            }

            if ($fila['nombre'] === '') {
                $mensajes[] = 'Falta el nombre.';
                $estado = 'error';
            } elseif (mb_strlen($fila['nombre']) > 150) {
                $mensajes[] = 'Nombre demasiado largo (máx. 150 caracteres).';
                $estado = 'error';
            }

            $naturaleza = $this->normalizarNaturaleza($fila['naturaleza_raw']);
            if ($naturaleza === null) {
                $mensajes[] = 'Naturaleza no reconocida — usá "deudora" o "acreedora".';
                $estado = 'error';
            }

            $asignable = true;
            if ($fila['asignable_raw'] !== '') {
                $asignableParseado = $this->normalizarBooleano($fila['asignable_raw']);
                if ($asignableParseado === null) {
                    $mensajes[] = 'Valor de "asignable" no reconocido — usá SI/NO.';
                    $estado = 'error';
                } else {
                    $asignable = $asignableParseado;
                }
            } elseif ($fila['codigo'] !== '') {
                // sin columna (o celda vacía): es asignable salvo que otro código del archivo cuelgue de este
                $asignable = ! $this->tieneHijos($fila['codigo'], $todosLosCodigos);
            }

            if ($fila['codigo'] !== '' && $estado !== 'error' && strpos($fila['codigo'], '.') !== false) {
                $padre = substr($fila['codigo'], 0, strrpos($fila['codigo'], '.'));
                if (! in_array($padre, $todosLosCodigos, true)) {
                    $mensajes[] = 'No se encontró el código padre "' . $padre . '" en el archivo — se va a importar igual, pero revisá que el código esté bien.';
                    $estado = $estado === 'ok' ? 'advertencia' : $estado;
                }
            }

            $fila['naturaleza'] = $naturaleza;
            $fila['asignable']  = $asignable;
            $fila['nivel']      = $fila['codigo'] !== '' ? CuentaContable::nivelDeCodigo($fila['codigo']) : 0;
            $fila['estado']     = $estado;
            $fila['mensajes']   = $mensajes;

            unset($fila['naturaleza_raw'], $fila['asignable_raw']);
        }
        unset($fila);

        $errores       = count(array_filter($filas, static fn (array $f) => $f['estado'] === 'error'));
        $advertencias  = count(array_filter($filas, static fn (array $f) => $f['estado'] === 'advertencia'));

        return [
            'filas'                 => $filas,
            'total'                 => count($filas),
            'ok'                    => count($filas) - $errores - $advertencias,
            'errores'               => $errores,
            'advertencias'          => $advertencias,
            'empresa_tiene_cuentas' => model(CuentaContable::class)->tieneCuentas($empresaId),
        ];
    }

    /** @param list<array{codigo:string, nombre:string, naturaleza:?string, asignable:bool, estado:string}> $filas */
    public function importar(array $filas, int $empresaId, bool $reemplazar): int
    {
        $cuentas = model(CuentaContable::class);

        if ($reemplazar) {
            $cuentas->where('empresa_id', $empresaId)->delete();
        }

        $paraInsertar = [];
        foreach ($filas as $fila) {
            if ($fila['estado'] === 'error') {
                continue;
            }

            $paraInsertar[] = [
                // insertBatch() no dispara beforeInsert por fila — mismo patrón que cargarPlantilla()
                'contador_id' => TenantContext::get(),
                'empresa_id'  => $empresaId,
                'codigo'      => $fila['codigo'],
                'nombre'      => $fila['nombre'],
                'nivel'       => CuentaContable::nivelDeCodigo($fila['codigo']),
                'naturaleza'  => $fila['naturaleza'],
                'asignable'   => $fila['asignable'] ? 1 : 0,
            ];
        }

        if ($paraInsertar) {
            $cuentas->insertBatch($paraInsertar);
        }

        return count($paraInsertar);
    }

    /** @return array{0: list<string>, 1: list<list<string>>} */
    private function leerArchivo(string $ruta): array
    {
        $extension = strtolower(pathinfo($ruta, PATHINFO_EXTENSION));

        if (in_array($extension, ['csv', 'txt'], true)) {
            $reader = new Csv();
            $reader->setDelimiter($this->detectarDelimitador($ruta));
            $reader->setInputEncoding('UTF-8');
            $hoja = $reader->load($ruta)->getActiveSheet();
        } else {
            $hoja = IOFactory::load($ruta)->getActiveSheet();
        }

        $filas       = $hoja->toArray(null, true, false, false);
        $encabezados = array_map('trim', array_map('strval', array_shift($filas) ?? []));

        return [$encabezados, $filas];
    }

    private function detectarDelimitador(string $ruta): string
    {
        $primeraLinea = '';
        $manejador    = fopen($ruta, 'r');
        if ($manejador) {
            $primeraLinea = (string) fgets($manejador);
            fclose($manejador);
        }

        return substr_count($primeraLinea, ';') > substr_count($primeraLinea, ',') ? ';' : ',';
    }

    /** @param list<string> $todosLosCodigos */
    private function tieneHijos(string $codigo, array $todosLosCodigos): bool
    {
        foreach ($todosLosCodigos as $otro) {
            if ($otro !== $codigo && str_starts_with($otro, $codigo . '.')) {
                return true;
            }
        }

        return false;
    }

    private function normalizar(string $texto): string
    {
        $texto = mb_strtolower(trim($texto), 'UTF-8');

        return strtr($texto, ['á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u', 'ñ' => 'n']);
    }

    private function normalizarNaturaleza(string $valor): ?string
    {
        return match ($this->normalizar($valor)) {
            'deudora', 'deudor', 'd'     => 'deudora',
            'acreedora', 'acreedor', 'a' => 'acreedora',
            default                      => null,
        };
    }

    private function normalizarBooleano(string $valor): ?bool
    {
        return match ($this->normalizar($valor)) {
            'si', 's', '1', 'true', 'verdadero', 'x' => true,
            'no', 'n', '0', 'false', 'falso'         => false,
            default                                  => null,
        };
    }
}
