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
