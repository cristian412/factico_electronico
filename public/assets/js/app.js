/* FACTICO — shell interactivo: sidebar, acordeón, pestañas de formulario,
 * sparklines y logo con detección de color dominante.
 * Mismo comportamiento que el prototipo aprobado, portado a vanilla JS
 * sin build step (no es parte del bundle de Tailwind). */
(function () {
  'use strict';

  /* ---------- sidebar: colapsar/expandir (recordado por viewer) ---------- */
  const shell = document.getElementById('shell');
  const toggleSb = document.getElementById('toggleSb');
  if (shell && toggleSb) {
    if (localStorage.getItem('factico:sidebar') === 'collapsed') {
      shell.classList.add('collapsed');
    }
    // en pantallas angostas el sidebar es un cajón (ver @media en
    // app.src.css): el mismo botón lo abre/cierra sin tocar la
    // preferencia de colapsado de escritorio.
    const esAngosto = () => window.matchMedia('(max-width:860px)').matches;
    const backdrop = document.createElement('div');
    backdrop.className = 'sb-backdrop';
    shell.appendChild(backdrop);
    backdrop.addEventListener('click', () => shell.classList.remove('sb-open'));
    document.addEventListener('keydown', (e) => { if (e.key === 'Escape') shell.classList.remove('sb-open'); });
    shell.querySelectorAll('.sidebar a.nav-item, .sidebar a.empresa-card').forEach(a => {
      a.addEventListener('click', () => shell.classList.remove('sb-open'));
    });
    toggleSb.addEventListener('click', () => {
      if (esAngosto()) { shell.classList.toggle('sb-open'); return; }
      shell.classList.toggle('collapsed');
      localStorage.setItem('factico:sidebar', shell.classList.contains('collapsed') ? 'collapsed' : 'open');
    });
  }

  /* ---------- datalist buscable (categoría, etc.) — ver scaffold_helper::datalist ----------
   * El <input> visible (data-datalist-target="<id del hidden>") busca por
   * nombre contra su <datalist>; cuando lo tipeado matchea EXACTO el
   * value de una <option>, el <input type=hidden> real (el que se
   * postea) toma el data-id de esa option. Si no matchea nada, el
   * hidden se vacía — mejor "no elegiste nada" que guardar un id viejo
   * que ya no corresponde a lo que se ve en el campo. */
  function sincronizarDatalist(input) {
    const hidden = document.getElementById(input.dataset.datalistTarget);
    if (!hidden) return;
    const listEl = document.getElementById(input.getAttribute('list'));
    const opcion = listEl && [...listEl.options].find(o => o.value === input.value);
    hidden.value = opcion ? opcion.dataset.id : '';
  }
  document.querySelectorAll('[data-datalist-target]').forEach(input => {
    input.addEventListener('input', () => sincronizarDatalist(input));
    input.addEventListener('change', () => sincronizarDatalist(input));
  });

  /* ---------- montos con separador de miles en vivo (Gravado 10%/5%,
   * Exento, Retenciones, Monto inversión — ver scaffold_helper, tipo
   * 'monto') ----------
   * Mismo par visible+hidden que el datalist de arriba: el <input>
   * visible muestra "150.000" mientras se tipea (Guaraníes, sin
   * decimales), el <input type=hidden> (el que se postea) guarda solo
   * los dígitos. factico.formatearMonto() queda expuesta porque
   * cargar.php la reusa en su cascada de montos (gravado_10 → gravado_5
   * → exento) en vez de reimplementar el mismo regex ahí. */
  window.factico = window.factico || {};
  factico.formatearMonto = function (digitos) {
    return digitos.replace(/\B(?=(\d{3})+(?!\d))/g, '.');
  };
  document.querySelectorAll('[data-monto-target]').forEach(input => {
    const hidden = document.getElementById(input.dataset.montoTarget);
    if (! hidden) return;

    input.addEventListener('input', () => {
      const digitos = input.value.replace(/\D/g, '');
      // conserva la posición del cursor contando dígitos desde la
      // izquierda (mismo truco que formatearNumeroComprobante en
      // cargar.php) — si no, escribir en el medio de "150.000" siempre
      // mandaba el cursor al final.
      const digitosAntes = (input.value.slice(0, input.selectionStart).match(/\d/g) || []).length;
      input.value = factico.formatearMonto(digitos);
      let vistos = 0, pos = input.value.length;
      if (digitosAntes === 0) {
        pos = 0;
      } else {
        for (let i = 0; i < input.value.length; i++) {
          if (/\d/.test(input.value[i])) vistos++;
          if (vistos === digitosAntes) { pos = i + 1; break; }
        }
      }
      input.setSelectionRange(pos, pos);

      hidden.value = digitos;
      hidden.dispatchEvent(new Event('input', { bubbles: true }));
    });
  });

  /* ---------- selector de cuenta contable (modal buscable) ----------
   * Reemplaza el <select> nativo para elegir una cuenta del plan de
   * cuentas — ver scaffold_helper::cuenta_picker(). El <input> visible
   * (data-cuenta-target="<id del hidden>") muestra "código — nombre";
   * al borrarlo (o dejar lo que haya) y apretar Enter se abre un modal
   * con buscador + navegación por flechas contra el catálogo completo
   * (data-catalogo="<id>", el <script type=application/json> que
   * imprimió cuenta_picker() — puede ser cientos de filas, por eso un
   * modal en vez de un <datalist> nativo, que no navega bien a teclado). */
  (function () {
    const pickers = document.querySelectorAll('[data-cuenta-target]');
    if (! pickers.length) return;

    let modal, buscador, lista, inputActivo, valorOriginal, filas = [], indiceActivo = -1;

    function catalogoDe(input) {
      const el = document.querySelector('script[data-cuenta-catalogo="' + input.dataset.catalogo + '"]');
      if (! el) return {};
      try { return JSON.parse(el.textContent); } catch (e) { return {}; }
    }

    function construirModal() {
      if (modal) return;
      modal = document.createElement('div');
      modal.className = 'cuenta-modal-backdrop';
      modal.hidden = true;
      modal.innerHTML = '<div class="cuenta-modal" role="dialog" aria-label="Buscar cuenta">'
        + '<input type="text" class="cuenta-modal-buscador" placeholder="Buscar por código o nombre...">'
        + '<div class="cuenta-modal-lista"></div>'
        + '</div>';
      document.body.appendChild(modal);
      buscador = modal.querySelector('.cuenta-modal-buscador');
      lista    = modal.querySelector('.cuenta-modal-lista');

      modal.addEventListener('mousedown', (e) => { if (e.target === modal) cerrar(true); });
      buscador.addEventListener('input', () => filtrar(buscador.value));
      buscador.addEventListener('keydown', (e) => {
        if (e.key === 'ArrowDown') { e.preventDefault(); mover(1); }
        else if (e.key === 'ArrowUp') { e.preventDefault(); mover(-1); }
        else if (e.key === 'Enter') { e.preventDefault(); elegirActiva(); }
        else if (e.key === 'Escape') { e.preventDefault(); cerrar(true); }
      });
    }

    function filtrar(query) {
      const q = query.trim().toLowerCase();
      filas = Object.entries(inputActivo._cuentaCatalogo).filter(([, texto]) => ! q || texto.toLowerCase().includes(q));
      pintar();
    }

    function pintar() {
      if (! filas.length) {
        lista.innerHTML = '<div class="cuenta-modal-vacio">Sin resultados</div>';
        indiceActivo = -1;
        return;
      }
      lista.innerHTML = filas.map(([id, texto], i) =>
        '<div class="cuenta-modal-fila' + (i === 0 ? ' activa' : '') + '" data-i="' + i + '">' + texto.replace(/[&<>]/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;' }[c])) + '</div>'
      ).join('');
      indiceActivo = 0;
      lista.querySelectorAll('.cuenta-modal-fila').forEach((fila) => {
        fila.addEventListener('mouseenter', () => resaltar(Number(fila.dataset.i)));
        fila.addEventListener('click', () => elegir(Number(fila.dataset.i)));
      });
    }

    function resaltar(i) {
      const filasEl = lista.querySelectorAll('.cuenta-modal-fila');
      filasEl.forEach((f) => f.classList.remove('activa'));
      if (filasEl[i]) { filasEl[i].classList.add('activa'); filasEl[i].scrollIntoView({ block: 'nearest' }); }
      indiceActivo = i;
    }

    function mover(delta) {
      if (! filas.length) return;
      resaltar(Math.max(0, Math.min(filas.length - 1, indiceActivo + delta)));
    }

    function elegirActiva() {
      if (indiceActivo >= 0) elegir(indiceActivo);
    }

    function elegir(i) {
      const [id, texto] = filas[i];
      const hidden = document.getElementById(inputActivo.dataset.cuentaTarget);
      if (hidden) hidden.value = id;
      inputActivo.value = texto;
      espejarCuenta(inputActivo, id, texto);
      cerrar(false);
      inputActivo.focus();
    }

    // campo "Cuenta" único de la carga de comprobantes (ver
    // CamposComprobante::definicion(), data-cuenta-espejo) — elegir ahí
    // clasifica el comprobante entero, así que se refleja solo en los
    // 3 baldes (gravado 10%/5%/exento) sin volver a elegir 3 veces.
    function espejarCuenta(input, id, texto) {
      const espejo = input.dataset.cuentaEspejo;
      if (! espejo) return;
      espejo.split(',').forEach((destId) => {
        const hidden = document.getElementById(destId);
        const visible = document.getElementById(destId + '_texto');
        if (hidden) hidden.value = id;
        if (visible) visible.value = texto;
      });
    }

    function cerrar(restaurar) {
      modal.hidden = true;
      if (restaurar && inputActivo) inputActivo.value = valorOriginal;
    }

    function abrir(input) {
      construirModal();
      inputActivo   = input;
      valorOriginal = input.value;
      modal.hidden  = false;
      buscador.value = input.value;
      filtrar(buscador.value);
      buscador.focus();
      buscador.select();
    }

    pickers.forEach((input) => {
      // readonly (ver scaffold_helper::cuenta_picker) = invariable a
      // mano: no tiene lupita (no se imprime) y tampoco se abre con
      // Enter — solo cambia cuando lo pisa otro campo por 'espejo'.
      if (input.readOnly) return;
      input._cuentaCatalogo = catalogoDe(input);
      input.addEventListener('keydown', (e) => {
        if (e.key !== 'Enter') return;
        // el campo ya tiene algo (default precargado, o esta misma
        // pantalla usa Enter para pasar al siguiente campo — ver
        // ordenEntrada en cargar.php): dejar que ese Enter siga su
        // curso normal, no abrir el modal. Solo se abre si está vacío
        // (el usuario lo borró a propósito) — la lupita sigue abriendo
        // siempre, tenga valor o no.
        if (input.value.trim() !== '') return;
        e.preventDefault(); // si no, Enter en un <input> vacío dispara el submit del form
        e.stopPropagation(); // si no, cargar.php lo toma como "avanzar al siguiente campo" y le roba el foco al buscador recién abierto
        abrir(input);
      });
    });

    // lupita pegada al input (ver scaffold_helper::cuenta_picker) — mismo
    // camino que el Enter, un atajo de mouse nada más.
    document.querySelectorAll('[data-cuenta-abrir]').forEach((btn) => {
      btn.addEventListener('click', (e) => {
        e.preventDefault();
        const input = document.getElementById(btn.dataset.cuentaAbrir);
        if (input) abrir(input);
      });
    });
  })();

  /* ---------- acordeón del sidebar (Contabilidad) ---------- */
  document.querySelectorAll('.accordion').forEach(acc => {
    const body = document.getElementById(acc.dataset.target);
    if (!body) return;
    acc.addEventListener('click', () => {
      const willOpen = body.hasAttribute('hidden');
      body.toggleAttribute('hidden', !willOpen);
      acc.classList.toggle('open', willOpen);
    });
  });

  /* ---------- pestañas de formulario, con scope por form-card ---------- */
  document.querySelectorAll('.tabs').forEach(tabsEl => {
    const card = tabsEl.closest('.form-card');
    tabsEl.querySelectorAll('.tab').forEach(tab => {
      tab.addEventListener('click', () => {
        tabsEl.querySelectorAll('.tab').forEach(t => t.classList.remove('active'));
        card.querySelectorAll('.tab-panel').forEach(p => p.classList.remove('active'));
        tab.classList.add('active');
        card.querySelector('#' + tab.dataset.tab).classList.add('active');
      });
    });
  });

  /* ---------- sparkline (SVG, sin ejes — solo tendencia) ---------- */
  window.factico = window.factico || {};

  factico.sparkline = function (data, grad) {
    const w = 100, h = 34, pad = 2;
    const min = Math.min(...data), max = Math.max(...data), range = (max - min) || 1;
    const stepX = (w - 2 * pad) / (data.length - 1);
    const pts = data.map((v, i) => [pad + i * stepX, h - pad - ((v - min) / range) * (h - 2 * pad)]);
    const line = pts.map((p, i) => (i === 0 ? 'M' : 'L') + p[0].toFixed(1) + ',' + p[1].toFixed(1)).join(' ');
    const area = line + ` L${pts[pts.length - 1][0].toFixed(1)},${h - pad} L${pts[0][0].toFixed(1)},${h - pad} Z`;
    const strokeVar = grad === 'gradWarn' ? 'var(--warn-600)' : 'var(--accent)';
    const last = pts[pts.length - 1];
    return `<svg viewBox="0 0 ${w} ${h}" preserveAspectRatio="none" width="100%" height="100%">
      <path d="${area}" fill="url(#${grad})"/>
      <path class="line" d="${line}" stroke="${strokeVar}"/>
      <circle class="end" cx="${last[0]}" cy="${last[1]}" r="2.6" fill="${strokeVar}"/>
    </svg>`;
  };

  factico.paintSpark = function (id, data, grad) {
    const el = document.getElementById(id);
    if (el) el.innerHTML = factico.sparkline(data, grad);
  };

  document.querySelectorAll('[data-spark]').forEach(el => {
    try {
      const cfg = JSON.parse(el.dataset.spark);
      el.innerHTML = factico.sparkline(cfg.data, cfg.grad || 'gradAccent');
    } catch (e) { /* dato mal formado: no romper la página por un sparkline */ }
  });

  /* ---------- logo: preview + color dominante ---------- */
  function rgbToHex(r, g, b) { return '#' + [r, g, b].map(v => Math.max(0, Math.min(255, v)).toString(16).padStart(2, '0')).join(''); }
  function hexToRgb(hex) { const n = parseInt(hex.replace('#', ''), 16); return [(n >> 16) & 255, (n >> 8) & 255, n & 255]; }

  function extractDominantColor(imgEl) {
    const canvas = document.createElement('canvas');
    const w = canvas.width = 48, h = canvas.height = 48;
    const ctx = canvas.getContext('2d');
    ctx.drawImage(imgEl, 0, 0, w, h);
    let data;
    try { data = ctx.getImageData(0, 0, w, h).data; } catch (e) { return null; }

    const scan = (requireSaturation) => {
      let r = 0, g = 0, b = 0, count = 0;
      for (let i = 0; i < data.length; i += 4) {
        if (data[i + 3] < 128) continue;
        const rr = data[i], gg = data[i + 1], bb = data[i + 2];
        const max = Math.max(rr, gg, bb), min = Math.min(rr, gg, bb);
        const lum = (rr + gg + bb) / 3;
        const sat = max === 0 ? 0 : (max - min) / max;
        if (lum > 242 || lum < 12) continue;
        if (requireSaturation && sat < 0.15) continue;
        r += rr; g += gg; b += bb; count++;
      }
      return count ? [Math.round(r / count), Math.round(g / count), Math.round(b / count)] : null;
    };

    return scan(true) || scan(false);
  }

  /**
   * El color "sugerido del logo" no es el promedio de píxeles tal cual:
   * es el color de la paleta curada más parecido a ese promedio. La
   * paleta sigue siendo el acceso rápido recomendado (para que combine
   * con el resto del sistema), pero desde que hay selector nativo el
   * servidor ya acepta cualquier hex — ver EmpresasController.
   */
  function colorMasParecidoDeLaPaleta(rgb, paletteHexes) {
    let mejor = paletteHexes[0], mejorDist = Infinity;
    for (const hex of paletteHexes) {
      const [pr, pg, pb] = hexToRgb(hex);
      const dist = (rgb[0] - pr) ** 2 + (rgb[1] - pg) ** 2 + (rgb[2] - pb) ** 2;
      if (dist < mejorDist) { mejorDist = dist; mejor = hex; }
    }
    return mejor;
  }

  /**
   * Aplica un color a un campo de identidad visual ('color' primario o
   * 'color_secundario') — desde un swatch de la paleta o desde el
   * selector nativo. `name` es el mismo `name` del input hidden real
   * (id = name + '_input'); cada campo vive en su propio contenedor
   * (id = name + '_row') para que seleccionar uno no afecte al otro.
   */
  window.factico.setColor = function (name, color, swatchEl) {
    const input = document.getElementById(name + '_input');
    if (input) input.value = color;

    const row = document.getElementById(name + '_row');
    if (row) row.querySelectorAll('.swatch').forEach(s => s.classList.remove('selected'));
    if (swatchEl) swatchEl.classList.add('selected');

    const native = row && row.querySelector('.color-native');
    if (native) native.value = color;

    if (name === 'color') {
      const prev = document.getElementById('logoPrev');
      if (prev) {
        prev.style.borderColor = color;
        if (prev.dataset.hasPhoto !== '1') prev.style.background = color;
      }
    }

    factico.updateGradientPreview();
    factico.updateSidebarPreview();
  };

  factico.updateGradientPreview = function () {
    const preview = document.getElementById('gradientPreview');
    if (!preview) return;
    const c1 = document.getElementById('color_input')?.value || '#1f4d5c';
    const c2 = document.getElementById('color_secundario_input')?.value || c1;
    preview.style.background = `linear-gradient(90deg, ${c1}, ${c2 || c1})`;
  };

  /* ---------- fondo del sidebar: color + opacidad + imagen opcional ---------- */
  function esOscuro(hex) {
    const [r, g, b] = hexToRgb(hex);
    return (0.299 * r + 0.587 * g + 0.114 * b) / 255 < 0.55;
  }

  window.factico.updateOpacidadLabel = function (val) {
    const label = document.getElementById('opacidadLabel');
    if (label) label.textContent = val + '%';
    factico.updateSidebarPreview();
  };

  factico.updateSidebarPreview = function () {
    const preview = document.getElementById('sidebarPreview');
    if (!preview) return;
    const hex = document.getElementById('color_fondo_sidebar_input')?.value || '#151a21';
    const pct = document.getElementById('opacidad_fondo_sidebar_input')?.value ?? 100;
    const [r, g, b] = hexToRgb(hex);
    const velo = `rgba(${r}, ${g}, ${b}, ${pct / 100})`;
    const fg = esOscuro(hex) ? '#eef1f5' : '#151a21';

    if (preview.dataset.imgUrl) {
      preview.style.backgroundImage = `linear-gradient(${velo}, ${velo}), url(${preview.dataset.imgUrl})`;
      preview.style.backgroundSize = 'cover, cover';
      preview.style.backgroundPosition = 'center, center';
    } else {
      preview.style.backgroundImage = 'none';
      preview.style.background = velo;
    }
    preview.style.color = fg;
    preview.querySelectorAll('[data-preview-fg]').forEach(el => { el.style.color = fg; });
    preview.querySelectorAll('[data-preview-active]').forEach(el => {
      const c1 = document.getElementById('color_input')?.value || '#1f4d5c';
      const c2 = document.getElementById('color_secundario_input')?.value || c1;
      el.style.background = `linear-gradient(135deg, ${c1}, ${c2})`;
    });
  };

  /**
   * Empresas: el fondo del sidebar es opcional — por defecto hereda el
   * del estudio. Este toggle muestra/oculta los controles y, al
   * apagarlo, vacía los hidden inputs para que el servidor guarde NULL
   * (así vuelve a heredar en vez de quedar "trabado" en el último valor).
   */
  window.factico.toggleFondoSidebarEmpresa = function (checked) {
    const block = document.getElementById('fondoSidebarEmpresaBlock');
    // display:contents (no display:none) para que sus .field hijos sigan
    // participando directo del .field-grid del padre en vez de romper el
    // layout en 2 columnas con un contenedor extra.
    if (block) block.style.display = checked ? 'contents' : 'none';

    const colorInput = document.getElementById('color_fondo_sidebar_input');
    const opacInput  = document.getElementById('opacidad_fondo_sidebar_input');

    if (!checked) {
      if (colorInput) colorInput.value = '';
      if (opacInput) opacInput.value = '';
    } else {
      if (colorInput && !colorInput.value) colorInput.value = '#151a21';
      if (opacInput && !opacInput.value) opacInput.value = '100';
    }
    factico.updateSidebarPreview();
  };

  window.factico.wireFondoSidebarUpload = function (fileId) {
    const fileInput = document.getElementById(fileId);
    if (!fileInput) return;
    fileInput.addEventListener('change', function (e) {
      const file = e.target.files[0];
      if (!file) return;
      const reader = new FileReader();
      reader.onload = function (ev) {
        const preview = document.getElementById('sidebarPreview');
        if (preview) {
          preview.dataset.imgUrl = ev.target.result;
          factico.updateSidebarPreview();
        }
      };
      reader.readAsDataURL(file);
    });
  };

  window.factico.wireLogoUpload = function (ids) {
    const fileInput = document.getElementById(ids.file);
    if (!fileInput) return;
    fileInput.addEventListener('change', function (e) {
      const file = e.target.files[0];
      if (!file) return;
      const reader = new FileReader();
      reader.onload = function (ev) {
        const dataUrl = ev.target.result;
        const img = new Image();
        img.onload = function () {
          const prev = document.getElementById(ids.prev);
          prev.style.backgroundImage = `url(${dataUrl})`;
          prev.textContent = '';
          prev.dataset.hasPhoto = '1';
          const rgb      = extractDominantColor(img);
          const hint      = document.getElementById(ids.hint);
          const wrap      = document.getElementById(ids.suggestedWrap);
          const rowId     = ids.colorField || 'color_row';
          const row       = document.getElementById(rowId);
          const fieldName = rowId.replace(/_row$/, '');
          // la paleta sale del propio form (los swatches ya renderizados),
          // nunca hardcodeada acá — así queda sincronizada con empresa_paleta()
          const paleta = [...row.querySelectorAll('.swatches .swatch[data-color]')].map(s => s.dataset.color);

          if (rgb && paleta.length) {
            const color = colorMasParecidoDeLaPaleta(rgb, paleta);
            const sw    = document.getElementById(ids.suggestedSwatch);
            wrap.hidden = false;
            sw.style.background = color;
            sw.dataset.color = color;
            sw.onclick = () => factico.setColor(fieldName, color, sw);
            factico.setColor(fieldName, color, sw);
            if (hint) hint.textContent = 'El color de la paleta más parecido a tu logo es este. Podés confirmarlo o elegir otro.';
          } else if (hint) {
            hint.textContent = 'Logo cargado. No se pudo sugerir un color — elegí uno de la paleta.';
          }
        };
        img.src = dataUrl;
      };
      reader.readAsDataURL(file);
    });
  };

  document.querySelectorAll('[data-logo-upload]').forEach(el => {
    factico.wireLogoUpload(JSON.parse(el.dataset.logoUpload));
  });

  factico.updateGradientPreview();
  factico.updateSidebarPreview();
})();

/* ---------- claves de portales fiscales: mostrar/copiar ---------- */
(function () {
  window.factico = window.factico || {};

  window.factico.togglePassword = function (inputId, btnEl) {
    const input = document.getElementById(inputId);
    if (!input) return;
    const oculto = input.type === 'password';
    input.type = oculto ? 'text' : 'password';
    btnEl.setAttribute('aria-pressed', oculto ? 'true' : 'false');
    btnEl.title = oculto ? 'Ocultar' : 'Mostrar';
  };

  function marcarCopiado(btnEl) {
    const original = btnEl.innerHTML;
    btnEl.classList.add('copied');
    btnEl.innerHTML = '<svg width="15" height="15" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 10.5l4 4 8-9"/></svg>';
    setTimeout(function () {
      btnEl.classList.remove('copied');
      btnEl.innerHTML = original;
    }, 1200);
  }

  // navigator.clipboard.writeText puede fallar (permiso denegado, contexto
  // no seguro, navegador viejo) — ahí cae a la forma vieja de seleccionar
  // el input y document.execCommand('copy'), que casi siempre funciona
  // porque corre dentro del mismo click del usuario.
  function copiarConFallback(input) {
    const tipoOriginal = input.type;
    input.type = 'text';
    input.focus();
    input.select();
    input.setSelectionRange(0, input.value.length);
    const ok = document.execCommand('copy');
    input.type = tipoOriginal;
    return ok;
  }

  window.factico.copyPassword = function (inputId, btnEl) {
    const input = document.getElementById(inputId);
    if (!input || !input.value) return;

    if (navigator.clipboard && window.isSecureContext) {
      navigator.clipboard.writeText(input.value).then(function () {
        marcarCopiado(btnEl);
      }, function () {
        if (copiarConFallback(input)) marcarCopiado(btnEl);
      });
    } else if (copiarConFallback(input)) {
      marcarCopiado(btnEl);
    }
  };
})();
