<?php

namespace App\Libraries\Pdf;

/**
 * Parte un PDF en una imagen por página — ver
 * App\Libraries\Comprobantes\LoteImportador, que asume 1 página =
 * 1 comprobante (decisión confirmada con Cristian).
 *
 * Dos motores posibles, según qué haya instalado el entorno:
 *  - extensión PHP Imagick (con delegado Ghostscript) — lo que hay en el
 *    hosting de producción, sin acceso para instalar paquetes de sistema.
 *  - binario `pdftoppm` (poppler-utils) en PATH — lo que hay en el Mac de
 *    desarrollo vía Homebrew, sin la extensión Imagick instalada.
 * Se elige automáticamente el que esté disponible.
 */
class DivisorPdf
{
    /**
     * @return list<string> rutas absolutas a los JPG generados, una por página, en orden
     *
     * @throws \RuntimeException si no hay ningún motor de conversión disponible, o si falla
     */
    public function aImagenes(string $rutaPdf, string $carpetaSalida): array
    {
        if (! is_file($rutaPdf)) {
            throw new \RuntimeException('No se encontró el PDF: ' . $rutaPdf);
        }

        if (! is_dir($carpetaSalida)) {
            mkdir($carpetaSalida, 0755, true);
        }

        if (extension_loaded('imagick')) {
            return $this->aImagenesConImagick($rutaPdf, $carpetaSalida);
        }

        return $this->aImagenesConPdftoppm($rutaPdf, $carpetaSalida);
    }

    /**
     * Lee el PDF página por página (nunca todas juntas): con
     * `readImage($ruta)` a secas, Imagick decodifica el PDF completo en
     * memoria antes de devolver nada — con esta build (ImageMagick
     * Q16-HDRI, bastante más pesada por píxel que una build Q8) un PDF
     * de 15 páginas alcanza a exceder el límite de memoria del hosting
     * (LVE/CloudLinux; el proceso muere con SIGKILL, invisible para
     * php.ini memory_limit) aunque cada página sola no pese nada.
     * `pingImage()` cuenta las páginas leyendo solo el header, sin
     * decodificar; después se lee/escribe/libera una página a la vez
     * con la sintaxis `archivo.pdf[N]`.
     */
    private function aImagenesConImagick(string $rutaPdf, string $carpetaSalida): array
    {
        $sonda = new \Imagick();

        try {
            $sonda->pingImage($rutaPdf);
            $totalPaginas = $sonda->getNumberImages();
        } catch (\ImagickException $e) {
            throw new \RuntimeException('No se pudo leer el PDF con Imagick: ' . $e->getMessage());
        } finally {
            $sonda->clear();
        }

        $imagenes = [];

        for ($indice = 0; $indice < $totalPaginas; $indice++) {
            $pagina = new \Imagick();

            try {
                // -r 200 (más abajo en pdftoppm) equivalente acá: resolución
                // antes de leer, para que la rasterización del PDF salga a
                // ese DPI, no un resize posterior.
                $pagina->setResolution(200, 200);
                $pagina->readImage($rutaPdf . '[' . $indice . ']');
            } catch (\ImagickException $e) {
                $pagina->clear();

                throw new \RuntimeException('No se pudo leer la página ' . ($indice + 1) . ' del PDF con Imagick: ' . $e->getMessage());
            }

            $pagina->setImageFormat('jpeg');
            $pagina->setImageCompressionQuality(90);
            $pagina->setImageBackgroundColor('white');
            $pagina = $pagina->flattenImages();

            $ruta = sprintf('%s/pagina-%d.jpg', $carpetaSalida, $indice + 1);
            $pagina->writeImage($ruta);
            $imagenes[] = $ruta;

            $pagina->clear();
        }

        return $imagenes;
    }

    private function aImagenesConPdftoppm(string $rutaPdf, string $carpetaSalida): array
    {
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
