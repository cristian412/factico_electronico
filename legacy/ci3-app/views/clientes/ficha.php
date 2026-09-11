<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Comprobantes - SET</title>
<style>
  * { margin: 0; padding: 0; box-sizing: border-box; }
  body { background: #1a1a2e; color: #e0e0e0; font-size: 10px; }
  table {font-family: 'Courier New', monospace;}

  .header {
    background: linear-gradient(90deg, #0f3460, #16213e);
    padding: 8px 12px;
    display: flex;
    align-items: center;
    gap: 10px;
    border-bottom: 2px solid #e94560;
  }
  .header h1 { font-size: 13px; color: #e94560; letter-spacing: 2px; text-transform: uppercase; }
  .header span { font-size: 10px; color: #888; }

  .table-wrapper {
    overflow-x: auto;
    overflow-y: auto;
    max-height: calc(100vh - 45px);
    width: 100%;
  }

  table {
    border-collapse: collapse;
    white-space: nowrap;
    width: 100%;
  }

  thead tr {
    background: #0f3460;
    position: sticky;
    top: 0;
    z-index: 10;
  }

  thead th {
    padding: 4px 5px;
    text-align: center;
    color: #000;
    font-size: 8px;
    font-weight: bold;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    border: 1px solid #1a3a5c;
    max-width: 70px;
    overflow: hidden;
    text-overflow: ellipsis;
    line-height: 1.2;
  }

  tbody tr {
    border-bottom: 1px solid #1e2a3a;
    transition: background 0.1s;
  }
  tbody tr:nth-child(even) { background: #16213e; }
  tbody tr:nth-child(odd)  { background: #1a2744; }
  tbody tr:hover { background: #1e3a5f; }

  tbody td {
    padding: 2px 5px;
    border: 1px solid #1e2a3a;
    font-size: 9px;
    color: #cdd6f4;
    height: 20px;
    max-width: 120px;
    overflow: hidden;
    text-overflow: ellipsis;
  }

  td.num    { text-align: right; color: #a6e3a1; }
  td.center { text-align: center; }
  td.ruc    { color: #89b4fa; font-weight: bold; }
  td.monto  { text-align: right; color: #f9e2af; }
  td.total  { text-align: right; color: #fab387; font-weight: bold; }

  .badge {
    display: inline-block;
    padding: 1px 5px;
    border-radius: 3px;
    font-size: 8px;
    font-weight: bold;
  }
  .badge-1  { background: #1e4a2a; color: #a6e3a1; }
  .badge-2  { background: #4a1e1e; color: #f38ba8; }
  .badge-s  { background: #1e3a4a; color: #89dceb; }
  .badge-n  { background: #2a2a2a; color: #6c7086; }
  .badge-au { background: #2a1e4a; color: #cba6f7; }
  .badge-pr { background: #4a3a1e; color: #f9e2af; }

  ::-webkit-scrollbar { width: 6px; height: 6px; }
  ::-webkit-scrollbar-track { background: #16213e; }
  ::-webkit-scrollbar-thumb { background: #e94560; border-radius: 3px; }
</style>
</head>
<body>

<div class="header">
  <div style="width:8px;height:8px;background:#e94560;border-radius:50%"></div>
  <h1>SET — Registro de Comprobantes</h1>
</div>
<div style="display:flex;gap:8px;align-items:center;flex-wrap:wrap;padding:8px 12px;background:#16213e;border-bottom:1px solid #1e2a3a;">

  <select id="sel_anio" style="background:#0f3460;color:#a8d8ea;border:1px solid #1a3a5c;padding:3px 6px;font-size:11px;border-radius:3px;">
    <option value="2023">2023</option>
    <option value="2024">2024</option>
    <option value="2025">2025</option>
    <option value="2026" selected>2026</option>
  </select>

  <select id="sel_mes" style="background:#0f3460;color:#a8d8ea;border:1px solid #1a3a5c;padding:3px 6px;font-size:11px;border-radius:3px;">
    <option value="01">Enero</option>
    <option value="02">Febrero</option>
    <option value="03">Marzo</option>
    <option value="04">Abril</option>
    <option value="05">Mayo</option>
    <option value="06">Junio</option>
    <option value="07">Julio</option>
    <option value="08">Agosto</option>
    <option value="09">Septiembre</option>
    <option value="10">Octubre</option>
    <option value="11">Noviembre</option>
    <option value="12">Diciembre</option>
  </select>

  <select id="sel_tipo" style="background:#0f3460;color:#a8d8ea;border:1px solid #1a3a5c;padding:3px 6px;font-size:11px;border-radius:3px;">
    <option value="compras">Compras</option>
    <option value="ventas">Ventas</option>
    <option value="ingresos">Ingresos</option>
    <option value="egresos">Egresos</option>
  </select>

  <button onclick="irUrl()" style="background:#e94560;color:#fff;border:none;padding:4px 12px;font-size:11px;border-radius:3px;cursor:pointer;font-weight:bold;letter-spacing:1px;">
    ▶ FILTRAR
  </button>

</div>
    <p>Gravado 10% <?=$gravado_10?> | Gravado 5% <?=$gravado_5?> | Exento <?=$exento?> | Total <?=$total?> | Cant.Comprobantes <?=$cantidad?> |</p>
<script>
function irUrl(){
    const ruc   = '<?php echo $ruc ?? '' ?>';
    const anio  = document.getElementById('sel_anio').value;
    const mes   = document.getElementById('sel_mes').value;
    const tipo  = document.getElementById('sel_tipo').value;
    window.location.href = `<?=URL?>clientes/ruc/${ruc}/${anio}/${mes}/${tipo}`;
}
</script>
<div class="table-wrapper">
  <table>
    <thead>
      <tr>
        <th>#</th>
        <th>CÓD<br>TIPO<br>REGIST</th>
        <th>CÓD<br>TIPO<br>COMP</th>
        <th>CÓD<br>TIPO<br>IDENT</th>
        <th>MEDIO<br>GENER</th>
        <th>Identificador<br>(RUC)</th>
        <th>Razón Social</th>
        <th>Fecha<br>Emisión</th>
        <th>Periodo</th>
        <th>TIMBRADO</th>
        <th>COMPROBANTE</th>
        <th>GRAVADO<br>10%</th>
        <th>GRAVADO<br>5%</th>
        <th>EXENTO</th>
        <th>TOTAL</th>
        <th>CATEG</th>
        <th>COND<br>VENTA</th>
        <th>MON<br>EXT</th>
        <th>IMP<br>IVA</th>
        <th>IMP<br>IRE</th>
        <th>IMP<br>IRP</th>
      </tr>
    </thead>
    <tbody id="tbody"></tbody>
  </table>
</div>
  
<script>
const anio = "<?= $anio ?? '' ?>";
const mes  = "<?= $mes ?? '' ?>";
const tipo = "<?= $tipo ?? '' ?>";

if(anio){
    document.getElementById("sel_anio").value = anio;
}

if(mes){
    document.getElementById("sel_mes").value = mes;
}

if(tipo){
    document.getElementById("sel_tipo").value = tipo;
}

</script>
  
<script>
const raw  = <?php echo json_encode($lista); ?>;
const rows = Array.isArray(raw) ? raw : Object.values(raw);

const fmt = n => (n === null || n === '' || n === undefined)
    ? '<span style="color:#444">—</span>'
    : Number(n) === 0
        ? '<span style="color:#555">0</span>'
        : Number(n).toLocaleString('es-PY');

const esc = s => (s||'').toString().replace(/</g,'&lt;').replace(/>/g,'&gt;');

const condBadge = v => {
    if (v == 1) return '<span class="badge badge-1">CONTADO</span>';
    if (v == 2) return '<span class="badge badge-2">CRÉDITO</span>';
    return `<span class="badge badge-n">${v||'—'}</span>`;
};

const medBadge = v => {
    if (v == 1) return '<span class="badge badge-au">AUTO</span>';
    if (v == 3) return '<span class="badge badge-pr">PREIMP</span>';
    return `<span class="badge badge-n">${v||'—'}</span>`;
};

const imgCell = v => v
    ? `<a href="${esc(v)}" target="_blank" style="color:#89b4fa;text-decoration:none">📄 ver</a>`
    : '<span style="color:#444">—</span>';

const tbody = document.getElementById('tbody');

rows.forEach(r => {
    const tr = document.createElement('tr');
    tr.innerHTML = `
        <td class="center">${r.id_comprobantes}</td>
        <td class="center">${r.cod_tipo_registros_id}</td>
        <td class="center">${r.cod_tipo_comprobante_id}</td>
        <td class="center">${r.cod_tipoidentificador_id}</td>
        <td class="center">${medBadge(r.com_medio_generacion_id)}</td>
        <td class="ruc">${esc(r.identificador)||'—'}</td>
        <td style="max-width:150px">${esc(r.razon_social)||'—'}</td>
        <td class="center">${esc(r.fecha_emision)||'—'}</td>
        <td class="center" style="color:#888">${esc(r.periodo)||'—'}</td>
        <td class="center" style="color:#cba6f7">${esc(r.timbrado)||'—'}</td>
        <td class="center" style="color:#cba6f7">${esc(r.comprobante)||'—'}</td>
        <td class="monto">${fmt(r.gravado_10)}</td>
        <td class="monto">${fmt(r.gravado_5)}</td>
        <td class="monto">${fmt(r.exento)}</td>
        <td class="total">${fmt(r.total)}</td>
        <td class="center">${r.com_categoria_id||'—'}</td>
        <td class="center">${condBadge(r.cod_condicion_venta_id)}</td>
        <td class="center">${r.com_mon_extr_id||'—'}</td>
        <td class="center">${r.com_imp_iva_id||'—'}</td>
        <td class="center">${r.com_imp_ire_id||'—'}</td>
        <td class="center">${r.com_imp_irp_id||'—'}</td>
    `;
    tbody.appendChild(tr);
});
</script>
</body>
</html>