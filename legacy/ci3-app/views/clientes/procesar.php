<?php
// Separar comprobantes en procesados y sin procesar de una sola pasada
$procesados = [];
$sin_procesar = [];
pre($comprobantes);

foreach($comprobantes_iva as $i => $value) {
    $item = [
        'numero' => $i + 1,
        'id' => $value['id_comprobantes'],
        'estado' => ($value['total'] != 0 && $value['com_estado_id'] == 1) ? 'Procesado' : 'Sin Procesar',
        'tipo' => $value['cod_tipo_registros'],
        'razon_social' => $value['razon_social'] ?: '<b class="bg-danger">Vacío</b>',
        'total' => monton($value['total']),
        'fecha' => $value['fecha_emision'],
        'iva' => ($value['com_estado_id'] == 1 && $value['com_imp_iva_id'] == '1') ? 'IVA' : '',
        'com_estado' => $value['com_estado'] ?? '',
        'resaltar' => ($maximo == $value['timestamp']) ? 'bg-info' : ''
    ];
    
    if ($value['total'] != 0 && $value['com_estado_id'] == 1) {
        $procesados[] = $item;
    } else {
        $sin_procesar[] = $item;
    }
}

// Renderizar en una función reutilizable
function renderItem($item, $tipo) {
    $color = ($tipo === 'procesados') ? 'success' : 'danger';
    $resaltar = $item['resaltar'] ? "class='{$item['resaltar']}'" : '';
    
    $html = "<br><font {$resaltar}>";
    $html .= "{$item['numero']} ";
    $html .= "<span class='text-{$color} lista_comprobantes' onclick=\"open_modal({$item['id']})\">";
    $html .= "{$item['id']}-{$item['estado']}</span> ";
    $html .= "{$item['tipo']} ";
    $html .= substr($item['razon_social'], 0, 30) . " ";
    $html .= "{$item['total']} | {$item['fecha']}";
    
    if ($item['iva']) {
        $html .= " <span class='label label-success'>IVA</span>";
    }
    
    if ($item['com_estado']) {
        $html .= " <span class='text-danger'>{$item['id']}-{$item['com_estado']}</span>";
    }
    
    $html .= "</font>";
    return $html;
}

// Generar HTML
$html_procesados = '<label class="label label-success">&nbsp;PROCESADOS&nbsp;</label>';
$html_sin_procesar = '<label class="label label-danger">&nbsp;SIN PROCESAR&nbsp;</label>';

foreach($sin_procesar as $item) {
    $html_sin_procesar .= renderItem($item, 'sin_procesar');
}

foreach($procesados as $item) {
    $html_procesados .= renderItem($item, 'procesados');
}

// Diferencia IVA (más simple)
$diferencia = 0;
if(count($resumen_iva) >= 2) {
    $val1_10 = (float)str_replace(',', '', $resumen_iva[0]['monto_imponible_al_10']);
    $val1_5 = (float)str_replace(',', '', $resumen_iva[0]['monto_imponible_al_5']);
    $val2_10 = (float)str_replace(',', '', $resumen_iva[1]['monto_imponible_al_10']);
    $val2_5 = (float)str_replace(',', '', $resumen_iva[1]['monto_imponible_al_5']);
    
    $diferencia = ($val1_10 + $val1_5) - ($val2_10 + $val2_5);
}
?>

<h2>
	Comprobantes 
	<a href="<?=URL?>clientes/show/<?=$id_cliente?>" class="btn btn-success btn-sm"><?=$cliente->razon_social?></a> 
	<small>➔</small>
	<button class="btn btn-info btn-sm"><?=$periodo_url?>
</h2>
<!-- 	<img src="<?//=URL?>assets/img/Spinner-1s-200px.gif" alt=""> -->
	<style>
		.lista_comprobantes:hover {
				cursor: pointer;
		}	
	</style>
	
	<div class="row">
		<div class="col-md-6">
			<div class="card border-secondary mb-3" style="max-width: 200rem;">
				<div class="card-header bg-info text-white">RESUMEN IVA</div>
				<div class="card-body">
					<?=listasimple($resumen_iva,'')?>
					<div class="alert alert-dismissible alert-warning">
					<p class="mb-0">Diferencia: <?=$diferencia?></p>
					</div>
				</div>
			</div>
		</div>
		<div class="col-md-6">
			<?=$add_declaracion_iva?>
			<h3>Lista de documentos</h3>
			<?=$li_documentos?>
		</div>
	</div>

	<div class="row">
		<div class="col-md-6">
			maximo: <?=$maximo?>
			<?= !isset($html_procesados) ? '' : $html_procesados ;?>	
		</div>
		<div class="col-md-6">
			<?= !isset($html_sin_procesar) ? '' : $html_sin_procesar ;?>	

		</div>
	</div>

<h2>Resultado</h2>
<?php 
$li = '';
foreach($comprobantes_iva as $v):
$array = [
$v['cod_tipo_registros_id'],
$v['cod_tipoidentificador_id'],
$v['identificador'],
$v['razon_social'],
$v['cod_tipo_comprobante_id'],
$v['fecha_emision'],
$v['timbrado'],
$v['comprobante'],
$v['gravado_10'],
$v['gravado_5'],
$v['exento'],
$v['total'],
$v['cod_condicion_venta_id'],
$v['com_mon_extr'],
$v['com_imp_iva'],
$v['com_imp_ire'],
$v['com_imp_irp'],
$v['com_no_imputa']."\n"
];
$li.= implode("	",$array);
endforeach;
$archivo = fopen(FCPATH.'content/archivo.csv','a');
fputs($archivo,$li);
fclose($archivo);
?>
<a href="#" id="link" download="<?=$ruc_cliente?>_REG_<?=$periodo?>_V0001.txt" class="btn btn-danger">
    Descargar el contenido filename: <?=$ruc_cliente?>_REG_<?=$periodo?>_V0001.txt
</a>

<div id="txt" class="d-none"><?=$li?></div>

<script>
	$(".lista_comprobantes").click(function(){
		$(".lista_comprobantes").removeClass("bg-info");
		$(this).addClass("bg-info");
	});       
</script>
	
<script>
    window.onload = function() {
      var txt = document.getElementById('txt');
      var texto = txt.innerHTML;
	   document.getElementById('link').onclick = function(code) {
        this.href = 'data:text/plain;charset=utf-8,'+encodeURIComponent(texto);
      };
    };    
    
</script>

<?=modalvacio()?>
<script>
	function open_modal(id) {
		var url = "<?=URL?>"+"comprobantes/editar/"+id;
		console.log(url);
		$('#modal_contenido').html('PROCESAR COMPROBANTE. cargando...');
		$.get(url, function(data, status){
			setTimeout(function(){
				$('#modal_contenido').html(data);
			}, 200);
		});
		setTimeout(function(){
		$("#modal_expediente").modal();
		}, 500);
	};
</script>