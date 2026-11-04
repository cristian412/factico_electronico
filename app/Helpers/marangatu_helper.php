<?php

if (! function_exists('marangatu_render_valor')) {
    /**
     * Renderiza como HTML cualquier valor que devuelva la consulta integral
     * a Marangatú ("CONSULTAR MARANGATU"): listas de filas planas como
     * tabla, diccionarios como tabla clave/valor (recursivo), escalares
     * como texto. No se sabe de antemano la forma exacta de cada sección
     * (son ~10 pantallas distintas de Marangatú), así que esto es
     * deliberadamente genérico en vez de un renderer a medida por sección.
     */
    function marangatu_render_valor(mixed $valor): string
    {
        if ($valor === null || $valor === '' || $valor === []) {
            return '<span class="hint">— sin datos —</span>';
        }

        if (is_array($valor) && array_is_list($valor) && is_array($valor[0] ?? null)) {
            return marangatu_render_tabla($valor);
        }

        if (is_array($valor) && array_is_list($valor)) {
            return '<ul style="margin:0;padding-left:18px">' . implode('', array_map(
                static fn ($item) => '<li>' . marangatu_render_valor($item) . '</li>',
                $valor
            )) . '</ul>';
        }

        if (is_array($valor)) {
            return marangatu_render_diccionario($valor);
        }

        if (is_bool($valor)) {
            return $valor ? 'Sí' : 'No';
        }

        if (is_string($valor) && ($url = marangatu_url_absoluta($valor)) !== null) {
            return '<a href="' . esc($url, 'attr') . '" target="_blank" rel="noopener" class="btn btn-ghost btn-sm">Ver en Marangatú →</a>';
        }

        return esc((string) $valor);
    }
}

if (! function_exists('marangatu_url_absoluta')) {
    /**
     * Las URLs que trae Marangatú en sus respuestas (ej: url_detalle,
     * url_constancia, urlDocumento, link_imprimir_pdf) son siempre rutas
     * relativas con un token '_cyp' de la sesión en la que se hizo la
     * consulta -- ese token expira junto con la sesión, así que estos links
     * solo sirven mientras la sesión que los generó siga viva (en la
     * práctica, un rato después de correr "Consultar Marangatú"), no son
     * permanentes. Devuelve null si el string no tiene pinta de ser una de
     * estas rutas.
     */
    function marangatu_url_absoluta(string $valor): ?string
    {
        if (! str_contains($valor, '_cyp=')) {
            return null;
        }

        $ruta = ltrim($valor, '/');
        if (! str_starts_with($ruta, 'eset/')) {
            $ruta = 'eset/' . $ruta;
        }

        return 'https://marangatu.set.gov.py/' . $ruta;
    }
}

if (! function_exists('marangatu_fila_mas_reciente')) {
    /**
     * Encuentra la fila "más reciente" de una lista plana, comparando el
     * campo indicado (fecha DD/MM/YYYY, o un número como el 'periodo'
     * YYYYMM de declaraciones informativas -- los distintos endpoints de
     * Marangatú no usan siempre el mismo formato de fecha, y encima no
     * todas las listas vienen ordenadas igual, así que no alcanza con
     * tomar la primera fila). Usada por el resumen de arriba de la ficha
     * ("Última Declaración IVA", etc.). $filtro opcional para acotar antes
     * de comparar (ej: solo formularios que contengan "IVA").
     */
    function marangatu_fila_mas_reciente(array $filas, string $campo, ?callable $filtro = null): ?array
    {
        $candidatas = $filtro ? array_values(array_filter($filas, $filtro)) : $filas;

        $mejor = null;
        $mejorValor = -1;
        foreach ($candidatas as $fila) {
            $valor = marangatu_valor_comparable($fila[$campo] ?? null);
            if ($valor > $mejorValor) {
                $mejorValor = $valor;
                $mejor = $fila;
            }
        }

        return $mejor;
    }
}

if (! function_exists('marangatu_valor_comparable')) {
    /** 'DD/MM/YYYY' -> entero YYYYMMDD; numérico (ej: periodo 202305) se usa tal cual. */
    function marangatu_valor_comparable(mixed $valor): int
    {
        if (is_int($valor) || is_float($valor) || (is_string($valor) && is_numeric($valor))) {
            return (int) $valor;
        }

        if (is_string($valor) && preg_match('#^(\d{2})/(\d{2})/(\d{4})$#', $valor, $m)) {
            return (int) ($m[3] . $m[2] . $m[1]);
        }

        return 0;
    }
}

if (! function_exists('marangatu_render_tabla')) {
    /** Lista de filas planas (mismas keys) -> <table> con esas keys como columnas. */
    function marangatu_render_tabla(array $filas): string
    {
        $columnas = [];
        foreach ($filas as $fila) {
            if (is_array($fila)) {
                $columnas += array_fill_keys(array_keys($fila), true);
            }
        }
        $columnas = array_keys($columnas);

        $html = '<div class="table-wrap"><table><thead><tr>';
        foreach ($columnas as $col) {
            $html .= '<th>' . esc((string) $col) . '</th>';
        }
        $html .= '</tr></thead><tbody>';

        foreach ($filas as $fila) {
            $html .= '<tr>';
            foreach ($columnas as $col) {
                $html .= '<td>' . marangatu_render_valor($fila[$col] ?? null) . '</td>';
            }
            $html .= '</tr>';
        }

        return $html . '</tbody></table></div>';
    }
}

if (! function_exists('marangatu_render_diccionario')) {
    /**
     * Diccionario clave/valor (ej: {ruc, nombreCompleto, ...}) -> tabla de 2
     * columnas. Cuando el valor de una clave es a su vez una lista/tabla
     * (varias filas del lado derecho), en vez de amontonarlo en una sola
     * celda angosta se corta con una fila de título resaltada de ancho
     * completo y el contenido va debajo -- mucho más legible que una
     * columna izquierda repetida fila tras fila.
     */
    function marangatu_render_diccionario(array $dic): string
    {
        $html = '<div class="table-wrap"><table><tbody>';
        foreach ($dic as $clave => $valor) {
            if (is_array($valor) && $valor !== []) {
                $html .= '<tr><td colspan="2" style="background:var(--paper-100);font-weight:600">' . esc((string) $clave) . '</td></tr>';
                $html .= '<tr><td colspan="2" style="padding-top:10px">' . marangatu_render_valor($valor) . '</td></tr>';
            } else {
                $html .= '<tr><td class="strong" style="white-space:nowrap">' . esc((string) $clave) . '</td><td>' . marangatu_render_valor($valor) . '</td></tr>';
            }
        }

        return $html . '</tbody></table></div>';
    }
}
