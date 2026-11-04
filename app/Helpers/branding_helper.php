<?php

/**
 * Identidad visual por empresa: color curado + logo opcional.
 * Ver migración AddBrandingAEmpresas y EmpresasController (paleta,
 * subida de logo, detección de color dominante).
 */

if (! function_exists('empresa_color')) {
    /** Color primario de una empresa, o el color de marca de FACTICO si no tiene uno propio. */
    function empresa_color(?array $empresa): string
    {
        return $empresa['color'] ?? '#1f4d5c';
    }
}

if (! function_exists('empresa_color_secundario')) {
    /**
     * Color secundario — opcional. Si la empresa no eligió uno, devuelve
     * el mismo primario: así --accent/--accent-2 quedan iguales y el
     * degradé del shell colapsa solo a un color, sin que haga falta un
     * "if" especial en cada lugar que lo usa.
     */
    function empresa_color_secundario(?array $empresa): string
    {
        return $empresa['color_secundario'] ?? empresa_color($empresa);
    }
}

if (! function_exists('empresa_iniciales')) {
    /** Dos iniciales para el badge cuando la empresa no tiene logo — mismo criterio que el prototipo. */
    function empresa_iniciales(string $nombre): string
    {
        preg_match_all('/\b[A-ZÑ]/u', mb_strtoupper($nombre), $m);
        $letras = $m[0] ?? [];

        if (count($letras) < 2) {
            $letras = array_map(static fn ($p) => mb_substr($p, 0, 1), array_filter(explode(' ', $nombre)));
        }

        return mb_strtoupper(implode('', array_slice($letras, 0, 2)));
    }
}

if (! function_exists('contador_color')) {
    /**
     * Color primario del estudio mismo — el que se ve en el sidebar/header
     * cuando no hay ninguna empresa activa (Dashboard, Empresas,
     * Integraciones). Misma idea que empresa_color(), pero para el
     * contador; son funciones separadas (no un alias) porque conceptualmente
     * son dos "marcas" distintas aunque hoy lean la misma forma de fila.
     */
    function contador_color(?array $contador): string
    {
        return $contador['color'] ?? '#1f4d5c';
    }
}

if (! function_exists('contador_color_secundario')) {
    function contador_color_secundario(?array $contador): string
    {
        return $contador['color_secundario'] ?? contador_color($contador);
    }
}

if (! function_exists('empresa_fondo_sidebar')) {
    /** null = "esta empresa no eligió uno propio" — el fallback al del estudio vive en layout/shell.php. */
    function empresa_fondo_sidebar(?array $empresa): ?string
    {
        return $empresa['color_fondo_sidebar'] ?? null;
    }
}

if (! function_exists('empresa_opacidad_sidebar')) {
    function empresa_opacidad_sidebar(?array $empresa): ?int
    {
        $valor = $empresa['opacidad_fondo_sidebar'] ?? null;

        return $valor === null ? null : max(20, min(100, (int) $valor));
    }
}

if (! function_exists('empresa_imagen_sidebar_url')) {
    function empresa_imagen_sidebar_url(?array $empresa): ?string
    {
        if (empty($empresa['imagen_fondo_sidebar'])) {
            return null;
        }

        return site_url('empresas/' . $empresa['id'] . '/fondo-sidebar');
    }
}

if (! function_exists('empresa_badge_css')) {
    /**
     * Valor CSS de `background` para un badge/avatar de esta empresa fuera
     * del shell (listados) — donde --accent/--accent-2 no están seteados a
     * esta empresa en particular. Degradé primario→secundario si eligió
     * los dos, o el color primario liso si el secundario quedó igual.
     */
    function empresa_badge_css(?array $empresa): string
    {
        $c1 = empresa_color($empresa);
        $c2 = empresa_color_secundario($empresa);

        return $c1 === $c2 ? $c1 : "linear-gradient(135deg, {$c1}, {$c2})";
    }
}

if (! function_exists('empresa_regimen_renta_label')) {
    /** Etiqueta corta para badge — null si la empresa no tiene régimen de renta cargado. */
    function empresa_regimen_renta_label(?string $regimen): ?string
    {
        return match ($regimen) {
            'ire_general'  => 'IRE General',
            'ire_simple'   => 'IRE SIMPLE',
            'ire_resimple' => 'IRE RESIMPLE',
            default        => null,
        };
    }
}

if (! function_exists('empresa_logo_url')) {
    function empresa_logo_url(?array $empresa): ?string
    {
        if (empty($empresa['logo_path'])) {
            return null;
        }

        return site_url('empresas/' . $empresa['id'] . '/logo');
    }
}

if (! function_exists('contador_fondo_sidebar')) {
    /** Color de fondo del panel lateral — siempre fue un negro fijo; ahora es elegible. */
    function contador_fondo_sidebar(?array $contador): string
    {
        return $contador['color_fondo_sidebar'] ?? '#151a21';
    }
}

if (! function_exists('contador_opacidad_sidebar')) {
    /** 0-100. null en la fila = 100 (sólido, el comportamiento de siempre). */
    function contador_opacidad_sidebar(?array $contador): int
    {
        $valor = $contador['opacidad_fondo_sidebar'] ?? null;

        return $valor === null ? 100 : max(20, min(100, (int) $valor));
    }
}

if (! function_exists('contador_imagen_sidebar_url')) {
    function contador_imagen_sidebar_url(?array $contador): ?string
    {
        if (empty($contador['imagen_fondo_sidebar'])) {
            return null;
        }

        return site_url('estudio/fondo-sidebar');
    }
}

if (! function_exists('color_es_oscuro')) {
    /** Luminancia percibida aproximada — decide si conviene texto claro u oscuro encima. */
    function color_es_oscuro(string $hex): bool
    {
        $hex = ltrim($hex, '#');

        if (strlen($hex) !== 6) {
            return true; // valor raro: preferir texto claro (comportamiento de siempre) antes que romper
        }

        $r = hexdec(substr($hex, 0, 2));
        $g = hexdec(substr($hex, 2, 2));
        $b = hexdec(substr($hex, 4, 2));

        return (0.299 * $r + 0.587 * $g + 0.114 * $b) / 255 < 0.55;
    }
}

if (! function_exists('sidebar_fg_para')) {
    /** Color de texto legible para un fondo de sidebar dado. */
    function sidebar_fg_para(string $fondoHex): string
    {
        return color_es_oscuro($fondoHex) ? '#eef1f5' : '#151a21';
    }
}

if (! function_exists('color_rgba')) {
    /** "#151a21" + 70 (%) -> "rgba(21,26,33,0.7)" — para el velo de color sobre la imagen de fondo del sidebar. */
    function color_rgba(string $hex, int $opacidadPct): string
    {
        $hex = ltrim($hex, '#');

        if (strlen($hex) !== 6) {
            $hex = '151a21';
        }

        $r = hexdec(substr($hex, 0, 2));
        $g = hexdec(substr($hex, 2, 2));
        $b = hexdec(substr($hex, 4, 2));
        $a = round(max(0, min(100, $opacidadPct)) / 100, 2);

        return "rgba({$r}, {$g}, {$b}, {$a})";
    }
}

if (! function_exists('fondo_sidebar_paleta')) {
    /**
     * Curada aparte de empresa_paleta(): un fondo de sidebar quiere
     * neutros bien oscuros o bien claros, no los tonos de marca
     * saturados de las empresas — esos no funcionan como fondo de panel.
     */
    function fondo_sidebar_paleta(): array
    {
        return [
            ['hex' => '#151a21', 'label' => 'Oscuro (default)'],
            ['hex' => '#0b0d11', 'label' => 'Negro'],
            ['hex' => '#101826', 'label' => 'Azul noche'],
            ['hex' => '#2b2f36', 'label' => 'Grafito'],
            ['hex' => '#f3f5f8', 'label' => 'Claro'],
            ['hex' => '#ffffff', 'label' => 'Blanco'],
        ];
    }
}

if (! function_exists('empresa_paleta')) {
    /**
     * Paleta curada de colores para empresas — mismos 8 tonos "sobrios"
     * del prototipo, elegidos para que cualquiera combine con el resto
     * del sistema (ver artifact-design: nunca dejar elegir un hex libre).
     */
    function empresa_paleta(): array
    {
        return ['#2c5f8a', '#a35339', '#2f6b4f', '#5b4b8a', '#9a6b1f', '#1f4d5c', '#7a2e3a', '#4a4f57'];
    }
}
