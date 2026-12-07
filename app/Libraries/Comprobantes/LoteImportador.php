<?php

namespace App\Libraries\Comprobantes;

use App\Libraries\Bot\ResumenComprobante;
use App\Libraries\Ocr\ClaudeExtractor;
use App\Libraries\Ocr\ExtractorFacturaConFallback;
use App\Libraries\Ocr\OpenAiExtractor;
use App\Libraries\Pdf\DivisorPdf;
use App\Libraries\TenantContext;
use App\Models\Comprobante;
use App\Models\ComprobanteLote;
use App\Models\ComprobanteLotePagina;
use App\Models\TipoComprobante;
use CodeIgniter\HTTP\Files\UploadedFile;

/**
 * Orquesta la carga masiva de comprobantes desde un PDF (Empresa →
 * Período Fiscal, punto 1-2 del pedido): 1 página = 1 comprobante
 * (decisión confirmada con Cristian), cada página se lee con el mismo
 * extractor (OpenAI con fallback a Claude, ver
 * `ExtractorFacturaConFallback`) que ya usa la carga individual y el
 * bot, y se clasifica por calidad de lectura.
 *
 * Deliberadamente partido en dos pasos, no un `importar()` de punta a
 * punta — Cristian pidió explícitamente que el usuario vea el estado
 * de procesamiento en vivo (un PDF de muchas páginas tarda, son N
 * llamadas reales a GPT-4o en serie). `crearLote()` es la parte
 * rápida (guardar el PDF, partirlo en imágenes con `pdftoppm`) y
 * corre sincrónica en el POST de subida; `procesarPagina()` procesa
 * UNA sola página (la parte lenta) y la maneja el navegador, llamando
 * una vez por página (ver PeriodoFiscalController::subirPdf()/
 * procesarPagina() y el JS de periodo_fiscal/index.php) — así se
 * puede mostrar una barra de progreso real página a página sin
 * necesitar cola async/cron ni streaming de respuesta.
 *
 * Deliberadamente NO genera el asiento contable acá — el comprobante
 * queda `estado_verificacion = 'pendiente'` y el asiento se genera
 * recién al aprobar (ver CargaComprobantesController::aprobar()), para
 * no contabilizar algo que puede terminar rechazado.
 */
class LoteImportador
{
    /**
     * Guarda el PDF y lo parte en imágenes (rápido, sin llamadas a IA)
     * — crea el lote y una fila `comprobantes_lote_paginas` por página,
     * todas en 'pendiente'.
     *
     * Mismo convenio "x2" que crearLoteDeImagenes() (ver su docblock)
     * pero aplicado a CADA página del PDF: un PDF subido como
     * "x2-escaneos.pdf" asume que cada una de sus páginas trae dos
     * comprobantes chicos lado a lado, y cada página partida en dos
     * (ver duplicarPaginasPorMitadX()) termina siendo dos páginas de
     * lote / dos comprobantes. "r90"/"l90" en el nombre (ver
     * anguloRotacionManual()) rota CADA página 90° antes de partirla
     * o no, para cuando el escaneo queda girado.
     *
     * @return array{lote_id: int, total_paginas: int, paginas: list<array{id: int, numero_pagina: int}>}
     */
    public function crearLote(UploadedFile $archivoPdf, int $empresaId, string $tipoRegistro, string $periodo): array
    {
        $contadorId = TenantContext::get();
        $loteModel  = model(ComprobanteLote::class);

        $loteId = $loteModel->insert([
            'contador_id'   => $contadorId,
            'empresa_id'    => $empresaId,
            'tipo_registro' => $tipoRegistro,
            'periodo'       => $periodo,
            'archivo'       => '',
            'total_paginas' => 0,
            'estado'        => 'procesando',
        ], true);

        $carpetaLote = WRITEPATH . 'uploads/comprobantes_lotes/' . $contadorId;
        if (! is_dir($carpetaLote)) {
            mkdir($carpetaLote, 0755, true);
        }

        $nombreArchivo = $loteId . '.pdf';
        $archivoPdf->move($carpetaLote, $nombreArchivo, true);

        $rutaPdf    = $carpetaLote . '/' . $nombreArchivo;
        $carpetaTmp = $this->carpetaTmpDe($loteId);

        $imagenes = (new DivisorPdf())->aImagenes($rutaPdf, $carpetaTmp);

        // rotar ANTES de partir por la mitad — si el PDF viene "r90"/
        // "l90" Y "x2" a la vez, el "lado a lado" tiene que quedar
        // bien orientado antes de decidir dónde cae el corte.
        $anguloManual = $this->anguloRotacionManual($archivoPdf);
        if ($anguloManual !== 0) {
            $imagenes = $this->rotarPaginas($imagenes, $anguloManual);
        }

        if ($this->esDobleComprobante($archivoPdf)) {
            $imagenes = $this->duplicarPaginasPorMitadX($imagenes, $carpetaTmp);
        }

        $paginaModel = model(ComprobanteLotePagina::class);
        $paginas     = [];

        foreach ($imagenes as $i => $rutaImagen) {
            $numeroPagina = $i + 1;
            $paginaId     = $paginaModel->insert([
                'lote_id'       => $loteId,
                'numero_pagina' => $numeroPagina,
                'estado'        => 'pendiente',
            ], true);

            $paginas[] = ['id' => $paginaId, 'numero_pagina' => $numeroPagina];
        }

        $loteModel->update($loteId, ['archivo' => $nombreArchivo, 'total_paginas' => count($paginas)]);

        return ['lote_id' => $loteId, 'total_paginas' => count($paginas), 'paginas' => $paginas];
    }

    /**
     * Mismo resultado que crearLote() pero a partir de varias fotos
     * sueltas en vez de un PDF (pedido explícito de Cristian — evitar
     * el paso de convertir todas las fotos a PDF a mano solo para
     * poder subirlas acá). No hay PDF de origen ni DivisorPdf: cada
     * imagen SE CONVIERTE a JPG (ver decodificarImagenCorregida()) y
     * se guarda directo como "pagina-N.jpg" en la misma carpeta tmp
     * que usa crearLote() — procesarPagina() de ahí en adelante es
     * idéntico, no sabe ni le importa si el lote vino de un PDF o de
     * fotos.
     *
     * Una foto con "x2" en el nombre (en cualquier parte, ver
     * esDobleComprobante()) se parte por la mitad de su ancho (eje X)
     * en dos mitades iguales — el caso real es una sola foto con dos
     * comprobantes chicos puestos lado a lado — y cada mitad se
     * procesa como una página/comprobante propio. Por eso el número
     * de página no puede ser simplemente el índice del array: una
     * foto puede aportar 1 página o 2. "r90"/"l90" en el nombre (ver
     * anguloRotacionManual()) la rota 90° antes de seguir, para
     * cuando queda girada y el EXIF no alcanza para corregirla solo.
     *
     * @param list<UploadedFile> $archivosImagenes en el orden en que deben procesarse
     *
     * @return array{lote_id: int, total_paginas: int, paginas: list<array{id: int, numero_pagina: int}>}
     */
    public function crearLoteDeImagenes(array $archivosImagenes, int $empresaId, string $tipoRegistro, string $periodo): array
    {
        $contadorId = TenantContext::get();
        $loteModel  = model(ComprobanteLote::class);

        $loteId = $loteModel->insert([
            'contador_id'   => $contadorId,
            'empresa_id'    => $empresaId,
            'tipo_registro' => $tipoRegistro,
            'periodo'       => $periodo,
            // sin PDF de origen que guardar — las fotos sueltas solo
            // viven como las páginas ya convertidas en carpetaTmp.
            'archivo'       => '',
            'total_paginas' => 0,
            'estado'        => 'procesando',
        ], true);

        $carpetaTmp = $this->carpetaTmpDe($loteId);
        if (! is_dir($carpetaTmp)) {
            mkdir($carpetaTmp, 0755, true);
        }

        $paginaModel  = model(ComprobanteLotePagina::class);
        $paginas      = [];
        $numeroPagina = 0;

        foreach ($archivosImagenes as $archivo) {
            $imagen  = $this->decodificarImagenCorregida($archivo);
            $mitades = $this->esDobleComprobante($archivo) ? $this->partirPorMitadX($imagen) : [$imagen];

            foreach ($mitades as $mitad) {
                $numeroPagina++;
                imagejpeg($mitad, sprintf('%s/pagina-%d.jpg', $carpetaTmp, $numeroPagina), 90);
                imagedestroy($mitad);

                $paginaId = $paginaModel->insert([
                    'lote_id'       => $loteId,
                    'numero_pagina' => $numeroPagina,
                    'estado'        => 'pendiente',
                ], true);

                $paginas[] = ['id' => $paginaId, 'numero_pagina' => $numeroPagina];
            }

            // si no era "x2-", $mitades = [$imagen] (mismo recurso) y el
            // imagedestroy() del loop de arriba ya lo liberó — destruirlo
            // de nuevo acá sería un "supplied resource is not a valid
            // GdImage" en versiones viejas de PHP.
            if (! in_array($imagen, $mitades, true)) {
                imagedestroy($imagen);
            }
        }

        $loteModel->update($loteId, ['total_paginas' => count($paginas)]);

        return ['lote_id' => $loteId, 'total_paginas' => count($paginas), 'paginas' => $paginas];
    }

    /**
     * "x2" en cualquier parte del nombre ORIGINAL del archivo (como lo
     * eligió el usuario, no el nombre temporal del upload) — a
     * propósito tan permisivo: en muchas escaneadoras escribir el
     * guión implica ir a un panel de caracteres especiales aparte
     * (pedido explícito de Cristian), así que no importa si va
     * pegado, separado, al principio, al final o en el medio del
     * nombre ("x2factura.pdf", "factura-x2.pdf", "fac-x2-tura.pdf"
     * valen todas igual). Se mira el nombre SIN la extensión nomás
     * por prolijidad, no porque haga falta para evitar falsos
     * positivos — "x2" como substring es raro de encontrar de
     * casualidad en un nombre de archivo real.
     */
    private function esDobleComprobante(UploadedFile $archivo): bool
    {
        $nombre = pathinfo($archivo->getClientName(), PATHINFO_FILENAME);

        return stripos($nombre, 'x2') !== false;
    }

    /**
     * Mismo convenio que "x2" (substring, en cualquier parte del
     * nombre, sin exigir guión) pero para rotar manualmente — "r90"
     * gira 90° a la derecha, "l90" 90° a la izquierda. Pensado para
     * cuando la imagen queda girada y el EXIF no la corrige sola (ver
     * decodificarImagenCorregida()): un scanner no siempre graba ese
     * tag, a diferencia de la cámara de un celular.
     *
     * Se usan tokens de 3 caracteres ("r90"/"l90"), no una sola letra
     * ("r"/"l") — una letra sola aparece todo el tiempo de casualidad
     * en cualquier nombre de archivo real, "r90"/"l90" no.
     *
     * @return int 0 (sin rotación) o el ángulo tal cual lo espera `imagerotate()` (-90 = 90° a la derecha/clockwise, 90 = 90° a la izquierda/counter-clockwise)
     */
    private function anguloRotacionManual(UploadedFile $archivo): int
    {
        $nombre = pathinfo($archivo->getClientName(), PATHINFO_FILENAME);

        if (stripos($nombre, 'r90') !== false) {
            return -90;
        }

        if (stripos($nombre, 'l90') !== false) {
            return 90;
        }

        return 0;
    }

    /** Rota, en el disco, cada página ya rasterizada por DivisorPdf — para el caso de un PDF "r90"/"l90" (ver anguloRotacionManual()). */
    private function rotarPaginas(array $imagenes, int $angulo): array
    {
        foreach ($imagenes as $ruta) {
            $contenido = is_file($ruta) ? file_get_contents($ruta) : false;
            $imagen    = $contenido !== false ? @imagecreatefromstring($contenido) : false;

            if ($imagen === false) {
                throw new \RuntimeException('No se pudo leer la página para rotarla: ' . $ruta);
            }

            $rotada = imagerotate($imagen, $angulo, 0);
            imagedestroy($imagen);
            imagejpeg($rotada, $ruta, 90);
            imagedestroy($rotada);
        }

        return $imagenes;
    }

    /**
     * Para un PDF "x2-": parte CADA página ya rasterizada por
     * DivisorPdf en sus dos mitades (ver partirPorMitadX()) y devuelve
     * la nueva lista de rutas "pagina-N.jpg", ya renumerada 1..2N en
     * el mismo orden (página 1 → sus dos mitades, página 2 → sus dos
     * mitades, etc.).
     *
     * Primero escribe cada mitad con un nombre temporal (tempnam) y
     * borra el original apenas lo usa, y recién AL FINAL renombra los
     * temporales a "pagina-N.jpg" — si se escribiera directo con la
     * numeración final iría pisando páginas del PDF que todavía no se
     * leyeron (p. ej. al duplicar la página 1, el "pagina-2.jpg" nuevo
     * coincide en nombre con el "pagina-2.jpg" original que recién se
     * iba a leer después).
     *
     * @param list<string> $imagenes rutas "pagina-N.jpg" que ya escribió DivisorPdf, en orden
     *
     * @return list<string> nuevas rutas "pagina-N.jpg", el doble de largas
     */
    private function duplicarPaginasPorMitadX(array $imagenes, string $carpetaTmp): array
    {
        $temporales = [];

        foreach ($imagenes as $rutaOriginal) {
            $contenido = is_file($rutaOriginal) ? file_get_contents($rutaOriginal) : false;
            $imagen    = $contenido !== false ? @imagecreatefromstring($contenido) : false;

            if ($imagen === false) {
                throw new \RuntimeException('No se pudo leer la página partida del PDF: ' . $rutaOriginal);
            }

            foreach ($this->partirPorMitadX($imagen) as $mitad) {
                $rutaTmp = tempnam($carpetaTmp, 'x2-');
                imagejpeg($mitad, $rutaTmp, 90);
                imagedestroy($mitad);
                $temporales[] = $rutaTmp;
            }

            imagedestroy($imagen);
            @unlink($rutaOriginal);
        }

        $finales = [];

        foreach ($temporales as $i => $rutaTmp) {
            $rutaFinal = sprintf('%s/pagina-%d.jpg', $carpetaTmp, $i + 1);
            rename($rutaTmp, $rutaFinal);
            $finales[] = $rutaFinal;
        }

        return $finales;
    }

    /**
     * Corta la imagen por la mitad de su ancho (eje X) — izquierda y
     * derecha, mismo alto completo — para el caso de una foto con dos
     * comprobantes chicos lado a lado. Si el ancho es impar, la mitad
     * derecha se lleva el píxel de más.
     *
     * @return array{0: \GdImage, 1: \GdImage}
     */
    private function partirPorMitadX(\GdImage $imagen): array
    {
        $ancho       = imagesx($imagen);
        $alto        = imagesy($imagen);
        $anchoIzq    = intdiv($ancho, 2);
        $anchoDer    = $ancho - $anchoIzq;

        $izquierda = imagecreatetruecolor($anchoIzq, $alto);
        imagecopy($izquierda, $imagen, 0, 0, 0, 0, $anchoIzq, $alto);

        $derecha = imagecreatetruecolor($anchoDer, $alto);
        imagecopy($derecha, $imagen, 0, 0, $anchoIzq, 0, $anchoDer, $alto);

        return [$izquierda, $derecha];
    }

    /**
     * Decodifica la foto subida (cualquier formato que entienda GD —
     * jpg/png/webp, lo normal de una cámara o galería) y corrige su
     * orientación: primero el EXIF (las fotos sacadas con el celular
     * guardan la rotación real en ese tag en vez de rotar los
     * píxeles, y GD no la aplica solo, así que sin esto las fotos
     * tomadas en vertical le llegan de costado a la IA — y a
     * partirPorMitadX(), de costado el "lado a lado" pasa a ser "uno
     * arriba del otro") y después, si el nombre trae "r90"/"l90" (ver
     * anguloRotacionManual()), la rotación manual que pidió el
     * usuario encima de lo que ya corrigió el EXIF.
     */
    private function decodificarImagenCorregida(UploadedFile $archivo): \GdImage
    {
        $contenido = file_get_contents($archivo->getTempName());
        $imagen    = $contenido !== false ? @imagecreatefromstring($contenido) : false;

        if ($imagen === false) {
            throw new \RuntimeException('No se pudo leer la imagen: ' . $archivo->getClientName());
        }

        if (function_exists('exif_read_data')) {
            $exif        = @exif_read_data($archivo->getTempName());
            $orientacion = $exif['Orientation'] ?? 1;

            $imagen = match ($orientacion) {
                3       => imagerotate($imagen, 180, 0),
                6       => imagerotate($imagen, -90, 0),
                8       => imagerotate($imagen, 90, 0),
                default => $imagen,
            };
        }

        $anguloManual = $this->anguloRotacionManual($archivo);
        if ($anguloManual !== 0) {
            $imagen = imagerotate($imagen, $anguloManual, 0);
        }

        return $imagen;
    }

    /**
     * Decodifica la foto subida y la vuelve a guardar como JPG, mismo
     * formato/calidad que escupe DivisorPdf para las páginas de un PDF
     * — procesarPagina() asume ese formato a secas (nombre
     * "pagina-N.jpg" fijo).
     */
    private function guardarComoJpeg(UploadedFile $archivo, string $rutaDestino): void
    {
        $imagen = $this->decodificarImagenCorregida($archivo);
        imagejpeg($imagen, $rutaDestino, 90);
        imagedestroy($imagen);
    }

    /**
     * Procesa UNA página ya partida por crearLote(): la manda a la IA,
     * clasifica la calidad y crea el comprobante (o marca la página
     * con error). Se llama una vez por página — ver el docblock de la
     * clase para por qué está separado de crearLote().
     *
     * @return array{estado: 'listo'|'error', calidad_lectura?: string, comprobante_id?: int, error_mensaje?: string}
     */
    public function procesarPagina(int $loteId, int $paginaId): array
    {
        $loteModel   = model(ComprobanteLote::class);
        $paginaModel = model(ComprobanteLotePagina::class);

        $lote   = $loteModel->find($loteId);
        $pagina = $paginaModel->find($paginaId);

        if (! $lote || ! $pagina || (int) $pagina['lote_id'] !== $loteId) {
            throw new \RuntimeException('Página de lote no encontrada.');
        }

        $paginaModel->update($paginaId, ['estado' => 'procesando']);

        $rutaImagen = $this->carpetaTmpDe($loteId) . '/pagina-' . $pagina['numero_pagina'] . '.jpg';

        $extractor = new ExtractorFacturaConFallback(new OpenAiExtractor(), new ClaudeExtractor());
        $datos     = $extractor->extraer($rutaImagen, ['empresas_conocidas' => ResumenComprobante::empresasConocidas()]);

        if (isset($datos['error'])) {
            $paginaModel->update($paginaId, ['estado' => 'error', 'error_mensaje' => (string) $datos['error']]);
            $this->cerrarLoteSiTerminado($loteId);

            return ['estado' => 'error', 'error_mensaje' => (string) $datos['error']];
        }

        $calidad = $this->clasificarCalidad($datos);

        // La IA devuelve tanto los datos del emisor (identificador/razon_social)
        // como los del cliente facturado (cliente_ruc/cliente_razon_social).
        // En compras/egresos la contraparte es el emisor (proveedor); en
        // ventas/ingresos la empresa ES el emisor, así que la contraparte
        // real es el cliente — mismo criterio que ProcesadorFoto (bot de
        // Telegram) y CargaComprobantesController::ocr() (carga manual).
        $esVenta = in_array($lote['tipo_registro'], ['ventas', 'ingresos'], true);

        $comprobanteModel = model(Comprobante::class);
        $comprobanteId    = $comprobanteModel->insert([
            'empresa_id'          => (int) $lote['empresa_id'],
            'tipo_comprobante_id' => $this->tipoComprobantePorDefecto(),
            'tipo_registro'       => $lote['tipo_registro'],
            'origen'              => 'pdf_lote',
            'estado_verificacion' => 'pendiente',
            'calidad_lectura'     => $calidad,
            'lote_id'             => $loteId,
            'identificador_tipo'  => 'ruc',
            'identificador'       => (string) ($esVenta ? ($datos['cliente_ruc'] ?? '') : ($datos['identificador'] ?? '')),
            'razon_social'        => (string) ($esVenta ? ($datos['cliente_razon_social'] ?? '') : ($datos['razon_social'] ?? '')),
            'fecha_emision'       => ! empty($datos['fecha_emision']) ? ResumenComprobante::aFechaMysql((string) $datos['fecha_emision']) : date('Y-m-d'),
            'periodo'             => $lote['periodo'],
            'timbrado'            => $datos['timbrado'] ?? null,
            'numero_comprobante'  => $datos['numero_comprobante'] ?? null,
            'condicion_venta'     => $datos['condicion_venta'] ?? 'contado',
            'medio_generacion'    => $datos['medio_generacion'] ?? 'preimpreso',
            'gravado_10'          => (int) ($datos['gravado_10'] ?? 0),
            'gravado_5'           => (int) ($datos['gravado_5'] ?? 0),
            'exento'              => (int) ($datos['exento'] ?? 0),
        ], true);

        // la página rasterizada (la misma imagen que se le mandó a la IA)
        // queda como la "foto" del comprobante — si no, la verificación
        // humana no tiene nada para mostrar en el panel de la izquierda.
        // Mismo patrón/carpeta que CargaComprobantesController::guardarFotoSiVino().
        $nombreFoto  = $comprobanteId . '.' . (pathinfo($rutaImagen, PATHINFO_EXTENSION) ?: 'jpg');
        $carpetaFoto = WRITEPATH . 'uploads/comprobantes/' . $lote['contador_id'];
        if (! is_dir($carpetaFoto)) {
            mkdir($carpetaFoto, 0755, true);
        }
        if (is_file($rutaImagen)) {
            rename($rutaImagen, $carpetaFoto . '/' . $nombreFoto);
        }
        $comprobanteModel->skipValidation(true)->update($comprobanteId, ['foto' => $nombreFoto]);

        $paginaModel->update($paginaId, ['estado' => 'listo', 'comprobante_id' => $comprobanteId]);
        $this->cerrarLoteSiTerminado($loteId);

        return ['estado' => 'listo', 'calidad_lectura' => $calidad, 'comprobante_id' => $comprobanteId];
    }

    /** Si ya no queda ninguna página 'pendiente'/'procesando', el lote pasa a 'completado' y se limpia lo que sobró en tmp. */
    private function cerrarLoteSiTerminado(int $loteId): void
    {
        $paginaModel = model(ComprobanteLotePagina::class);
        $quedan      = $paginaModel->where('lote_id', $loteId)->whereIn('estado', ['pendiente', 'procesando'])->countAllResults();

        if ($quedan === 0) {
            model(ComprobanteLote::class)->update($loteId, ['estado' => 'completado']);
            $this->limpiarCarpetaTmp($this->carpetaTmpDe($loteId));
        }
    }

    private function carpetaTmpDe(int $loteId): string
    {
        return WRITEPATH . 'uploads/comprobantes_lotes/tmp/' . $loteId;
    }

    /** Borra las imágenes temporales de DivisorPdf — las que sí se usaron ya se movieron a la carpeta de fotos; quedan acá solo las de páginas con error. */
    private function limpiarCarpetaTmp(string $carpetaTmp): void
    {
        foreach (glob($carpetaTmp . '/*') ?: [] as $archivo) {
            @unlink($archivo);
        }
        @rmdir($carpetaTmp);
    }

    /**
     * Público (no privado) a propósito, mismo motivo que
     * OpenAiExtractor::armarPrompt()/parsearRespuesta(): poder probar
     * esta lógica sin llamar a la red ni a la base.
     *
     * @param array{identificador?: ?string, fecha_emision?: ?string, gravado_10?: ?int, gravado_5?: ?int, exento?: ?int, calidad_lectura?: ?string} $datos
     */
    public function clasificarCalidad(array $datos): string
    {
        $mapaIa  = ['alta' => 'buena', 'media' => 'mediocre', 'baja' => 'mala'];
        $calidad = $mapaIa[strtolower((string) ($datos['calidad_lectura'] ?? ''))] ?? 'mediocre';

        $montos       = (int) ($datos['gravado_10'] ?? 0) + (int) ($datos['gravado_5'] ?? 0) + (int) ($datos['exento'] ?? 0);
        $faltaCritico = empty($datos['identificador']) || empty($datos['fecha_emision']) || $montos <= 0;

        return $faltaCritico ? 'mala' : $calidad;
    }

    /**
     * La IA de esta pantalla no pregunta "tipo de comprobante" (a
     * diferencia del form, que lo elige el usuario) — FACTURA es
     * ampliamente el caso común para comprobantes físicos escaneados,
     * y queda editable en la verificación humana igual que cualquier
     * otro campo mal leído.
     */
    private function tipoComprobantePorDefecto(): int
    {
        $tipo = model(TipoComprobante::class)->where('nombre', 'FACTURA')->first();

        if (! $tipo) {
            throw new \RuntimeException('No se encontró el tipo de comprobante FACTURA en el catálogo.');
        }

        return (int) $tipo['id'];
    }
}
