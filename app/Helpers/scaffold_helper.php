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

            if ($tipo === 'hidden') {
                // sin label ni wrapper .field — no ocupa lugar en el
                // layout, es un valor que viaja con el form pero no se
                // muestra (ej. cuenta_grav_10_id/5/exenta, ver
                // CamposComprobante: ahora solo los pisa "Cuenta" por
                // 'espejo', mostrarlos aparte ya no aportaba nada).
                $valor = esc((string) ($valores[$nombre] ?? ''), 'attr');
                $html .= "<input type=\"hidden\" id=\"{$id}\" name=\"{$nombre}\" value=\"{$valor}\">";

                continue;
            }

            // 'checkbox' se envuelve distinto (casilla + label en una fila,
            // ver .field-checkbox en app.src.css) — el resto usa el layout
            // label-arriba/input-abajo común a todo el sistema. 'radio'
            // también suma su propia clase (fila de opciones en vez de
            // un <select>, ver .field-radio) pero SÍ usa el <label> del
            // resto — ver más abajo.
            $claseCampo = $tipo === 'checkbox' ? 'field field-checkbox' : ($tipo === 'radio' ? 'field field-radio' : 'field');
            $html      .= "<div class=\"{$claseCampo}\">";

            if ($tipo === 'checkbox') {
                $checked = ! empty($valores[$nombre]) ? 'checked' : '';
                $html   .= "<input type=\"checkbox\" id=\"{$id}\" name=\"{$nombre}\" value=\"1\" {$checked}>";
                $html   .= "<label for=\"{$id}\" style=\"margin:0\">{$label}</label>";
                $html   .= '</div>';

                continue;
            }

            // title: si el label se trunca con ellipsis en un layout
            // angosto (ver .carga-entrada en app.src.css), queda el
            // texto completo en el tooltip nativo.
            $html .= "<label for=\"{$id}\" title=\"{$label}\">{$label}</label>";

            if ($tipo === 'select') {
                $actual = (string) ($valores[$nombre] ?? '');
                $html  .= "<select id=\"{$id}\" name=\"{$nombre}\" {$req}>";
                $html  .= '<option value="">Seleccioná...</option>';
                foreach (($def['opciones'] ?? []) as $valor => $texto) {
                    $sel    = ((string) $valor === $actual) ? 'selected' : '';
                    $html  .= '<option value="' . esc((string) $valor, 'attr') . "\" {$sel}>" . esc((string) $texto) . '</option>';
                }
                $html .= '</select>';
            } elseif ($tipo === 'radio') {
                // Medio de generación / Condición de venta (pedido
                // explícito, 2026-09-19): radiobutton EN FILA en vez de
                // <select>, para ganar espacio — ver .radio-row en
                // app.src.css. El PRIMER radio se queda con el id
                // "{$id}" de siempre (mismo id que ya usaba el <select>)
                // así que $('medio_generacion') en cargar.php lo sigue
                // encontrando sin cambios — foco inicial y Enter/Tab
                // (nombreDe() ya lee el .name nativo, común a los N
                // radios del grupo, sin casos especiales ahí). Los demás
                // radios van "{$id}_1", "{$id}_2"...
                $actual = (string) ($valores[$nombre] ?? '');
                $html  .= '<div class="radio-row">';
                $i = 0;
                foreach (($def['opciones'] ?? []) as $valor => $texto) {
                    $optId   = $i === 0 ? $id : $id . '_' . $i;
                    $checked = ((string) $valor === $actual) ? 'checked' : '';
                    $html   .= '<label class="radio-option"><input type="radio" id="' . $optId . '" name="' . esc($nombre, 'attr') . '" value="' . esc((string) $valor, 'attr') . "\" {$checked}> " . esc((string) $texto) . '</label>';
                    $i++;
                }
                $html .= '</div>';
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
            } elseif ($tipo === 'monto') {
                // Campo numérico con separador de miles EN VIVO (Gravado
                // 10%/5%, Exento, Retenciones, Monto inversión — sin
                // decimales, el Guaraní no los usa). Mismo par input-
                // visible + hidden que 'datalist'/'cuenta': el hidden (el
                // que se postea, `is_natural` sigue validando dígitos
                // crudos) guarda solo los dígitos; el visible muestra
                // "150.000" mientras se tipea. factico.formatearMonto()
                // + el wiring de [data-monto-target] en app.js sincronizan
                // los dos — mismo truco de cursor que numero_comprobante
                // en cargar.php, no una librería aparte.
                $crudo      = (string) ($valores[$nombre] ?? '');
                $formateado = $crudo !== '' ? number_format((float) $crudo, 0, '', '.') : '';
                $html .= "<input type=\"text\" id=\"{$id}_texto\" inputmode=\"numeric\" data-monto-target=\"{$id}\" value=\"" . esc($formateado, 'attr') . '" autocomplete="off">';
                $html .= "<input type=\"hidden\" id=\"{$id}\" name=\"{$nombre}\" value=\"" . esc($crudo, 'attr') . '">';
            } elseif ($tipo === 'cuenta') {
                // Selector de cuenta contable — mismo par input-visible +
                // hidden que 'datalist', pero con un modal buscable
                // (código o nombre, navegable con flechas) en vez de un
                // <datalist> nativo: el plan de cuentas puede tener
                // cientos de filas y un <datalist> no se navega bien a
                // teclado. Ver cuenta_picker() más abajo en este mismo
                // archivo y factico.wireCuentaPickers() en app.js.
                $html .= cuenta_picker($nombre, $valores[$nombre] ?? null, $def['opciones'] ?? [], $def['espejo'] ?? [], $def['readonly'] ?? false);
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

if (! function_exists('cuenta_picker')) {
    /**
     * El <input>+<script> de un selector de cuenta contable — separado
     * de scaffold_campos() (que lo llama para 'tipo' => 'cuenta') porque
     * configuracion_contable/index.php arma sus tablas Debe/Haber a mano,
     * campo por campo, sin pasar por scaffold_campos().
     *
     * El catálogo (id => "código — nombre") se imprime una sola vez por
     * request aunque esta función se llame muchas veces con el mismo
     * $opciones (misma empresa, muchos campos de cuenta en la misma
     * pantalla) — factico.wireCuentaPickers() en app.js lo busca por
     * data-catalogo. `static` acá es seguro: PHP reinicia el estado de
     * la función en cada request, no persiste entre requests aunque el
     * proceso de PHP-FPM sí lo haga.
     *
     * @param array<int|string, string> $opciones id => "código — nombre"
     * @param list<string> $espejo nombres de OTROS campos 'cuenta' que se
     *        actualizan solos (mismo id/texto) cuando se elige uno acá —
     *        ver el campo virtual "cuenta" de CamposComprobante::definicion():
     *        una sola elección clasifica el comprobante entero (Mercadería,
     *        Servicios, Alquiler...) y se refleja en los 3 baldes
     *        (10%/5%/exento) sin tener que elegir 3 veces lo mismo.
     * @param bool $readonly campo "invariable" (ver CamposComprobante):
     *        no se abre el modal ni tiene lupita, solo cambia cuando lo
     *        pisa otro campo por $espejo — pedido explícito para los 3
     *        baldes mientras se decide si terminan ocultos del todo.
     */
    function cuenta_picker(string $nombre, $valorActual, array $opciones, array $espejo = [], bool $readonly = false): string
    {
        static $catalogos = [];

        $id          = 'campo_' . $nombre;
        $actualId    = $valorActual !== null ? (string) $valorActual : '';
        $actualLabel = $opciones[$actualId] ?? '';

        $hash = md5(serialize($opciones));
        $html = '';

        if (! isset($catalogos[$hash])) {
            $catalogos[$hash] = 'cuentasCat' . (count($catalogos) + 1);
            $html .= '<script type="application/json" data-cuenta-catalogo="' . $catalogos[$hash] . '">'
                . json_encode($opciones, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT)
                . '</script>';
        }

        $idsEspejo = implode(',', array_map(static fn ($n) => 'campo_' . $n, $espejo));

        $html .= '<span class="cuenta-picker-wrap">';
        $html .= '<input type="text" id="' . $id . '_texto" class="input cuenta-picker" data-cuenta-target="' . $id . '" data-catalogo="' . $catalogos[$hash] . '"'
            . ($idsEspejo !== '' ? ' data-cuenta-espejo="' . esc($idsEspejo, 'attr') . '"' : '')
            . ($readonly ? ' readonly' : '')
            . ' value="' . esc($actualLabel, 'attr') . '" autocomplete="off" placeholder="Sin configurar">';
        if (! $readonly) {
            // tabindex="-1": la lupita es un atajo de mouse, no debe interrumpir
            // la navegación por Tab/Enter entre campos (ver ordenEntrada en
            // cargar.php) — factico.wireCuentaPickers() en app.js la escucha
            // por data-cuenta-abrir, mismo camino que el Enter en el input.
            $html .= '<button type="button" class="cuenta-picker-btn" data-cuenta-abrir="' . $id . '_texto" tabindex="-1" aria-label="Buscar cuenta">'
                . '<svg width="15" height="15" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="8.5" cy="8.5" r="5.5"/><path d="M16.2 16.2l-3.9-3.9"/></svg>'
                . '</button>';
        }
        $html .= '</span>';
        $html .= '<input type="hidden" id="' . $id . '" name="' . esc($nombre, 'attr') . '" value="' . esc($actualId, 'attr') . '">';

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
     * @param bool $abrirEnModal si true, el click de la fila llama a `window.abrirComprobanteModal(url)`
     *                           en vez de navegar la página entera — usado por el hub Empresa → Período
     *                           Fiscal para abrir el Super Formulario en un modal de pantalla completa
     *                           (ver periodo_fiscal/index.php). Si esa función global no existe en la
     *                           página (todo el resto del sistema), cae al comportamiento de siempre.
     */
    function scaffold_tabla(array $columnas, array $filas, ?callable $filaUrl = null, bool $abrirEnModal = false): string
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
            $modal  = $abrirEnModal ? ' data-modal="1"' : '';
            $click  = $url ? ' data-href="' . esc($url, 'attr') . '"' . $modal : '';
            $html  .= "<tr{$click}>";
            foreach (array_keys($columnas) as $campo) {
                $html .= '<td>' . esc((string) ($fila[$campo] ?? '')) . '</td>';
            }
            $html .= '</tr>';
        }

        $html .= '</tbody></table></div>';
        // ojo: este <script> se imprime UNA VEZ POR LLAMADA a scaffold_tabla()
        // pero el querySelectorAll de abajo es global a toda la página — una
        // pantalla con más de una tabla (ej. periodo_fiscal/index.php:
        // Pendientes + Aprobados, ambas con $abrirEnModal) hacía que la
        // SEGUNDA llamada volviera a encontrar las filas de la PRIMERA y les
        // agregara un SEGUNDO listener de click — un solo click terminaba
        // llamando abrirComprobanteModal() dos veces (bug real: se veía como
        // el modal duplicado). data-tabla-bound marca la fila ya cableada
        // para que una relectura posterior la salte.
        $html .= '<script>document.querySelectorAll(".tabla-scaffold tr[data-href]:not([data-tabla-bound])").forEach(function(tr){tr.dataset.tablaBound="1";tr.addEventListener("click",function(){'
            . 'if (tr.dataset.modal && window.abrirComprobanteModal) { window.abrirComprobanteModal(tr.dataset.href); } else { location.href = tr.dataset.href; }'
            . '});});</script>';

        return $html;
    }
}
