<?php

namespace App\Libraries\Pdf;

/**
 * Wrapper fino sobre `pdftoppm` (poppler-utils) para partir un PDF en
 * una imagen por página — ver App\Libraries\Comprobantes\LoteImportador,
 * que asume 1 página = 1 comprobante (decisión confirmada con Cristian).
 *
 * Producción necesita `poppler-utils` instalado para que `pdftoppm`
 * esté disponible (ya está en este Mac vía Homebrew).
 */
class DivisorPdf
{
    /**
     * @return list<string> rutas absolutas a los JPG generados, una por página, en orden
     *
     * @throws \RuntimeException si `pdftoppm` no está disponible o falla
     */
    public function aImagenes(string $rutaPdf, string $carpetaSalida): array
    {
        if (! is_file($rutaPdf)) {
            throw new \RuntimeException('No se encontró el PDF: ' . $rutaPdf);
        }

        if (! is_dir($carpetaSalida)) {
            mkdir($carpetaSalida, 0755, true);
        }

        $prefijo = $carpetaSalida . '/pagina';

        // -r 200: suficiente resolución para que la IA lea texto chico
        // (timbrado, montos) sin generar archivos enormes. Los nombres
        // de salida de pdftoppm van con padding automático
        // (pagina-1.jpg, pagina-2.jpg, ...) — se listan y ordenan
        // numéricamente después, no se asume el padding exacto.
        $comando = sprintf(
            'pdftoppm -jpeg -r 200 %s %s 2>&1',
            escapeshellarg($rutaPdf),
            escapeshellarg($prefijo)
        );

        exec($comando, $salida, $codigo);

        if ($codigo !== 0) {
            throw new \RuntimeException('pdftoppm falló: ' . implode("\n", $salida));
        }

        $imagenes = glob($carpetaSalida . '/pagina-*.jpg') ?: glob($carpetaSalida . '/pagina-*.png') ?: [];

        usort($imagenes, static function (string $a, string $b): int {
            return self::numeroDePagina($a) <=> self::numeroDePagina($b);
        });

        return $imagenes;
    }

    private static function numeroDePagina(string $rutaImagen): int
    {
        preg_match('/pagina-0*(\d+)\.\w+$/', $rutaImagen, $m);

        return isset($m[1]) ? (int) $m[1] : 0;
    }
}
