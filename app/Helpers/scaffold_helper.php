<?php

/**
 * Generador de formularios y listados a partir de un array de
 * definición de campos — el reemplazo de `showhtml_helper.php` +
 * `Request_model::form()/grid()` de CI3. Misma idea (declarás los
 * campos una vez, te ahorrás escribir el HTML), pero:
 *  - sin SQL armado por concatenación de texto,
 *  - con CSRF y escapado de salida en cada valor,
 *  - agnóstico del modelo: recibe arrays simples, no introspecciona la
 *    base directamente (así funciona igual con datos ya filtrados por
 *    tenant, decrypted, etc.)
 *
 * Ver App\Controllers\Crud\CrudController para cómo se arma `$campos`.
 */

if (! function_exists('scaffold_campos')) {
    /**
     * Renderiza solo los campos (label + input), sin <form> ni submit —
     * para cuando una pantalla necesita armar su propio <form> alrededor
     * (ej. agregar un <input type="file"> o partir el layout en columnas,
     * como la pantalla de carga de comprobantes). `scaffold_form()` es
     * la envoltura simple para el caso común.
     *
     * @param array<string, array<string, mixed>> $campos  nombre => ['label'=>, 'tipo'=>, 'opciones'=>, ...]
     * @param array<string, mixed>                 $valores valores actuales (nuevo = [])
     */
    function scaffold_campos(array $campos, array $valores): string
    {
        $html = '';

        foreach ($campos as $nombre => $def) {
            $tipo  = $def['tipo'] ?? 'text';
            $label = esc($def['label'] ?? ucfirst(str_replace('_', ' ', $nombre)));
            $req   = ! empty($def['requerido']) ? 'required' : '';
            $id    = 'campo_' . $nombre;

            // tras una validación fallida con withInput(), lo que tipeó
            // la persona pisa el valor que venía del modelo
            if (old($nombre) !== null) {
                $valores[$nombre] = old($nombre);
            }

            // 'checkbox' se envuelve distinto (casilla + label en una fila,
            // ver .field-checkbox en app.src.css) — el resto usa el layout
            // label-arriba/input-abajo común a todo el sistema.
            $claseCampo = $tipo === 'checkbox' ? 'field field-checkbox' : 'field';
            $html      .= "<div class=\"{$claseCampo}\">";

            if ($tipo === 'checkbox') {
                $checked = ! empty($valores[$nombre]) ? 'checked' : '';
                $html   .= "<input type=\"checkbox\" id=\"{$id}\" name=\"{$nombre}\" value=\"1\" {$checked}>";
                $html   .= "<label for=\"{$id}\" style=\"margin:0\">{$label}</label>";
                $html   .= '</div>';

                continue;
            }

            $html .= "<label for=\"{$id}\">{$label}</label>";

            if ($tipo === 'select') {
                $actual = (string) ($valores[$nombre] ?? '');
                $html  .= "<select id=\"{$id}\" name=\"{$nombre}\" {$req}>";
                $html  .= '<option value="">Seleccioná...</option>';
                foreach (($def['opciones'] ?? []) as $valor => $texto) {
                    $sel    = ((string) $valor === $actual) ? 'selected' : '';
                    $html  .= '<option value="' . esc((string) $valor, 'attr') . "\" {$sel}>" . esc((string) $texto) . '</option>';
                }
                $html .= '</select>';
            } elseif ($tipo === 'datalist') {
                // Como un <select> pero buscable escribiendo — para catálogos
                // largos (ej. ~150 categorías) donde scrollear un dropdown es
                // lento. El <input> visible busca/muestra el NOMBRE; el value
                // real (el id) vive en un <input type=hidden> con el
                // `name` real del campo — un <datalist> nativo no separa
                // "lo que se ve" de "lo que se guarda" como un <select> sí
                // hace, así que hace falta este par. factico.wireDatalists()
                // en app.js sincroniza los dos cuando se escribe/elige algo.
                $opciones    = $def['opciones'] ?? [];
                $actualId    = (string) ($valores[$nombre] ?? '');
                $actualLabel = $opciones[$actualId] ?? '';
                $listId      = $id . '_lista';
                $html .= "<input type=\"text\" id=\"{$id}_texto\" list=\"{$listId}\" data-datalist-target=\"{$id}\" value=\"" . esc($actualLabel, 'attr') . '" autocomplete="off" placeholder="Buscar...">';
                $html .= "<input type=\"hidden\" id=\"{$id}\" name=\"{$nombre}\" value=\"" . esc($actualId, 'attr') . '">';
                $html .= "<datalist id=\"{$listId}\">";
                foreach ($opciones as $valor => $texto) {
                    $html .= '<option data-id="' . esc((string) $valor, 'attr') . '" value="' . esc((string) $texto, 'attr') . '"></option>';
                }
                $html .= '</datalist>';
            } elseif ($tipo === 'textarea') {
                $valor = esc((string) ($valores[$nombre] ?? ''));
                $html .= "<textarea id=\"{$id}\" name=\"{$nombre}\" {$req}>{$valor}</textarea>";
            } else {
                $valor       = esc((string) ($valores[$nombre] ?? ''), 'attr');
                $placeholder = isset($def['placeholder']) ? ' placeholder="' . esc($def['placeholder'], 'attr') . '"' : '';
                $html       .= "<input type=\"{$tipo}\" id=\"{$id}\" name=\"{$nombre}\" value=\"{$valor}\"{$placeholder} {$req}>";
            }

            if (! empty($def['hint'])) {
                $html .= '<span class="hint">' . esc($def['hint']) . '</span>';
            }

            $html .= '</div>';
        }

        return $html;
    }
}

if (! function_exists('scaffold_form')) {
    /**
     * Envoltura simple: <form> + CSRF + scaffold_campos() + botón submit.
     * El caso común de un CRUD sin necesidades especiales.
     */
    function scaffold_form(array $campos, array $valores, string $accion, string $submitLabel = 'Guardar'): string
    {
        $html  = '<form action="' . esc($accion) . '" method="post">';
        $html .= csrf_field();
        $html .= '<div class="form-panel"><div class="field-grid">';
        $html .= scaffold_campos($campos, $valores);
        $html .= '</div></div>';
        $html .= '<div class="form-actions"><button type="submit" class="btn btn-primary">' . esc($submitLabel) . '</button></div>';
        $html .= '</form>';

        return $html;
    }
}

if (! function_exists('scaffold_tabla')) {
    /**
     * @param array<string, string>        $columnas campo => label
     * @param list<array<string, mixed>>   $filas
     * @param null|callable(array): string $filaUrl  arma el link de cada fila (ej. editar)
     */
    function scaffold_tabla(array $columnas, array $filas, ?callable $filaUrl = null): string
    {
        if (empty($filas)) {
            return '<div class="empty-note"><b>Todavía no hay nada acá</b>Los elementos que cargues van a aparecer en esta lista.</div>';
        }

        $html = '<div class="table-wrap"><table class="tabla-scaffold"><thead><tr>';
        foreach ($columnas as $label) {
            $html .= '<th>' . esc($label) . '</th>';
        }
        $html .= '</tr></thead><tbody>';

        foreach ($filas as $fila) {
            $url    = $filaUrl ? $filaUrl($fila) : null;
            $click  = $url ? ' data-href="' . esc($url, 'attr') . '"' : '';
            $html  .= "<tr{$click}>";
            foreach (array_keys($columnas) as $campo) {
                $html .= '<td>' . esc((string) ($fila[$campo] ?? '')) . '</td>';
            }
            $html .= '</tr>';
        }

        $html .= '</tbody></table></div>';
        $html .= '<script>document.querySelectorAll(".tabla-scaffold tr[data-href]").forEach(function(tr){tr.addEventListener("click",function(){location.href=tr.dataset.href;});});</script>';

        return $html;
    }
}
