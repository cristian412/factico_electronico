<?php

if (! function_exists('fecha_larga_es')) {
    /** "martes 15 de setiembre de 2026" — PHP no localiza DateTime sin depender del locale del SO. */
    function fecha_larga_es(\DateTimeInterface $fecha): string
    {
        $dias   = ['domingo', 'lunes', 'martes', 'miércoles', 'jueves', 'viernes', 'sábado'];
        $meses  = ['enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio', 'julio', 'agosto', 'setiembre', 'octubre', 'noviembre', 'diciembre'];

        return sprintf(
            '%s %d de %s de %s',
            $dias[(int) $fecha->format('w')],
            (int) $fecha->format('j'),
            $meses[(int) $fecha->format('n') - 1],
            $fecha->format('Y')
        );
    }
}

if (! function_exists('slug_archivo')) {
    /** Texto -> mayúsculas sin acentos ni caracteres raros, para armar nombres de archivo descargables. */
    function slug_archivo(string $texto): string
    {
        $sinAcentos = strtr($texto, [
            'á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u', 'ñ' => 'n', 'ü' => 'u',
            'Á' => 'A', 'É' => 'E', 'Í' => 'I', 'Ó' => 'O', 'Ú' => 'U', 'Ñ' => 'N', 'Ü' => 'U',
        ]);

        $limpio = preg_replace('/[^A-Za-z0-9]+/', '_', $sinAcentos);

        return strtoupper(trim((string) $limpio, '_'));
    }
}

if (! function_exists('periodo_legible')) {
    /** "2026-10" -> "Octubre 2026". Si no matchea el formato esperado, devuelve el período tal cual vino. */
    function periodo_legible(string $periodo): string
    {
        $meses = ['enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio', 'julio', 'agosto', 'setiembre', 'octubre', 'noviembre', 'diciembre'];

        if (! preg_match('/^(\d{4})-(\d{2})$/', $periodo, $m) || ! isset($meses[(int) $m[2] - 1])) {
            return $periodo;
        }

        return ucfirst($meses[(int) $m[2] - 1]) . ' ' . $m[1];
    }
}
