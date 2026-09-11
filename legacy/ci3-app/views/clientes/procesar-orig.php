<?php
/*
            [id_comprobantes] => 1
            [clientes] => CRISTIAN RAMON AMARILLA CLOSS
            [clientes_id] => 1001
            [cod_tipo_registros] => COMPRAS
            [cod_tipo_registros_id] => 2
            [cod_tipoidentificador] => RUC
            [cod_tipoidentificador_id] => 11
            [identificador] => 800992903
            [razon_social] => 01/10/2022|073354
            [cod_tipo_comprobante] => FACTURA
            [cod_tipo_comprobante_id] => 109
            [fecha_emision] => 31/10/2022
            [timbrado] => 15594337
            [comprobante] => 001-007-0013714
            [gravado_10] => 15000
            [gravado_5] => 0
            [exento] => 0
            [total] => 15000
*/

$li_procesados = '<label class="label label-success">&nbsp;PROCESADOS&nbsp;</label>';
$li_sin_procesar = '<label class="label label-danger">&nbsp;SIN PROCESAR&nbsp;</label>';
$i=1;
foreach($comprobantes as $value){
	$resaltar = '';
	if( $maximo == $value['timestamp'] ) $resaltar = 'class="bg-info" ';

	$text = 'danger';
	$estado = 'Sin Procesar';
	$valorvalor = 'li_sin_procesar';
	$procesado = 0;
	if ( $value['total'] != 0 and $value['com_estado_id'] == 1 ){
		$text = 'success';
		$estado = 'Procesado';
		$valorvalor = 'li_procesados';
		$procesado = 1;
	}
	if( $procesado == 0 ){
		$li_sin_procesar.='<br><font '.$resaltar.' >'.$i++.' <span class="text-'.$text.' lista_comprobantes" 
		onclick="open_modal('.$value['id_comprobantes'].')">'.$value['id_comprobantes'].'-'.$estado.'</span> '.$value['cod_tipo_registros'].' ';		
	}else{
		$li_procesados.='<br><font '.$resaltar.' >'.$i++.' <span class="text-'.$text.' lista_comprobantes" 
		onclick="open_modal('.$value['id_comprobantes'].')">'.$value['id_comprobantes'].'-'.$estado.'</span> '.$value['cod_tipo_registros'].' ';		
	}

	if( $value['razon_social'] == '' )$value['razon_social'] = '<b class="bg-danger">Vacío</b>';
	if( $value['com_estado_id'] == 1 ){
		$iva = ($value['com_imp_iva_id']=='1')?'<span class="label label-success">IVA</iva>':'';
		if( $procesado == 0 ){
			$li_sin_procesar.= substr($value['razon_social'],0,30).' ' .monton($value['total']).' | '.$value['fecha_emision'].' | '.$iva;
		}else{
			$li_procesados.= substr($value['razon_social'],0,30).' ' .monton($value['total']).' | '.$value['fecha_emision'].' | '.$iva;		
		}

	}else{
		if( $procesado == 0 ){
			$li_sin_procesar.= '<span class="text-danger">'.$value['id_comprobantes'].'-'.$value['com_estado'].'</span>';
		}else{
			$li_procesados.= '<span class="text-danger">'.$value['id_comprobantes'].'-'.$value['com_estado'].'</span>';
		}
	}
	if( $procesado == 0 ){
		$li_sin_procesar.= '</font>';
	}else{
		$li_procesados.= '</font>';
	}
}

// ------ Diferencia
$diferencia = '';
if( count($resumen_iva) >= 2  )
$diferencia = 
str_replace(',','',$resumen_iva[0]['monto_imponible_al_10']) + str_replace(',','',$resumen_iva[0]['monto_imponible_al_5']) - 
str_replace(',','',$resumen_iva[1]['monto_imponible_al_10']) + str_replace(',','',$resumen_iva[1]['monto_imponible_al_5']);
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
			<?= !isset($li_procesados) ? '' : $li_procesados ;?>	
		</div>
		<div class="col-md-6">
			<?= !isset($li_sin_procesar) ? '' : $li_sin_procesar ;?>	

		</div>
	</div>

<h2>Resultado</h2>
<?php 
$li = '';
foreach($comprobantes_iva['contenido'] as $v):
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