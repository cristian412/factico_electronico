<?php
###### SHOW ######
$li = '';
foreach ($lista as $key => $value){
	$$key = $value;
	$li.=' <span class="badge badge-light" style="width:200px" >'.ucwords(str_replace('_',' ',$key)).'</span>';
	$li.=' <input disabled value="'.strip_tags($value).'"  style="width:200px" ><br>';
}
$li.=' <span class="badge badge-light" style="width:200px" >Acceso Marangatu</span>';
$li.= 
	'<a href="https://marangatu.set.gov.py/eset/login?user='.$lista['ruc'].'" target="_BLANK" class="btn btn-info btn-sm" >link para abrir</a>';

//pre($comprobantes);return;
/*
[identificador_nro] => 0
[razon_social] => 
[cod_tipo_comprobante_id] => 109
[fecha_emision] => 2023-01-03
[nro_timbrado] => 0
[nro_comprobante] => 0
[monto_gravado_al_10] => 
[monto_gravado_al_5] => 
[monto_exento] => 
[monto_total] => 
*/
$li_comprobantes = '';
$i=1;
foreach($comprobantes as $value){
		if ( ( $value->identificador == 0 or $value->total==0 ) and $value->com_estado_id==1 ){
			$li_comprobantes.='<br>'.$i++.' <span class="text-danger" onclick="open_modal('.$value->id_comprobantes.')">Sin Procesar</span> '
				.monton($value->gravado_10).' | '.$value->timestamp;
		}else {
			$li_comprobantes.='<br>'.$i++.' <span class="text-success" onclick="open_modal('.$value->id_comprobantes.')">Procesado..</span> '
				.monton($value->gravado_10).' | '.$value->timestamp;
		}
}
######### COMPROBANTES ESCANEADOS ##########
$li_escaneados = '';
$files = scandir(FCPATH.'content/cargar/');
foreach($files as $v){
	if( !strstr($v,'.pdf' ) ) continue;
	// ------ selecciona el cliente.  Primeros 4 dígitos es el id_cliente
	if( substr($v,0,4) == $id_clientes ){
		$archivo = str_replace('.pdf','',$v);
		$li_escaneados.='<p id="'.$archivo.'">';
		$li_escaneados.='<span width="200px">'.$archivo.'.pdf</span>';
		$li_escaneados.=' <button class="btn btn-link" onclick="mostrar_modal(\''.$archivo.'\')">Mostrar</button>';
		$li_escaneados.=' <button class="btn btn-link" onclick="eliminar_modal(\''.$archivo.'\')">Eliminar</button>';
		$li_escaneados.=' <button class="btn btn-link" onclick="procesar_modal(\''.$archivo.'\')" >Procesar</button>';
		$li_escaneados.='</p>';
	}
}
?>
<?= !isset($update) ? '' : $update ;?>
<div class="row">
	<div class="col-md-6">
		<h1>Mostrar <?=ucwords(str_replace('_',' ', $this->uri->segment(1)))?>
			<a href='#' class='btn btn-success' data-toggle='modal' data-target='#modal_editar_item'>Editar</a>
		</h1>
		<?= !isset($li) ? '' : $li ;?>
		<h2>Agregar por PDF</h2>
		<form action="<?=URL?>clientes/show/<?=$id_clientes?>" method="post" enctype="multipart/form-data">
			<div class="col-md-3  d-inline-block "> 
				<div class="form-group form-group-sm" style="border: 2px solid gray; border-radius: 5px; padding: 3px">
				<label>Archivo pdf</label><br>
				<label for="agregar_file_pdf" class="btn btn-default">Seleccionar</label>
				<input type="file" id="agregar_file_pdf" style="display:none;" name="agregar_file_pdf" accept=".pdf">
				</div>
			</div>
			<div class="col-md-2  d-inline-block" > 
				<div class="form-group form-group-sm">
				 <label for="agregar_pdf_submit" id="add_comprobante_label_submit">Guardar</label><br>
					<button class="btn btn-primary" type="submit" id="agregar_pdf_submit">Guardar</button>
				</div> 
			</div>
		</form>
		<h2>Agregar por foto</h2>
		<?= !isset($add_comprobante) ? '' : $add_comprobante ;?>	
	</div>
	<div class="col-md-6">
		<h2>Resumen</h2>
		<?=listasimple($resumen,'')?>
		<h2>Comprobantes Escaneados</h2>
		<?=$li_escaneados?>	
		<hr>
		<button onclick="ocr_all()">Reconocer Texto (<?=$cantidad_ocr?>)</button>
	</div>

</div>

<?= !isset($modal) ? '' : $modal ;?>



<?=modalvacio()?>
<script>
	function open_modal(id) {
		var url = "<?=URL?>"+"comprobantes/editar/"+id;
		console.log(url);
		$.get(url, function(data, status){
			$('#modal_contenido').html('cargando...');
			setTimeout(function(){
				$('#modal_contenido').html(data);
			}, 200);
		});
		setTimeout(function(){
		$("#modal_expediente").modal();
		}, 500);
	};
	function mostrar_modal(archivo) {
		var url = "<?=URL?>"+"comprobantes_cargar/mostrar_pdf/"+archivo;
		console.log(url);
		$('#modal_contenido').html('cargando...');
		$.get(url, function(data, status){
			setTimeout(function(){
				$('#modal_contenido').html(data);
			}, 200);
		});
		setTimeout(function(){
		$("#modal_expediente").modal();
		}, 500);
	};
	
	function procesar_modal(archivo) {
		var url = "<?=URL?>"+"comprobantes_cargar/pdf/"+archivo;
		console.log(url);
		$('#modal_contenido').html('CARGAR COMPROBANTES. cargando...');
		$.get(url, function(data, status){
			setTimeout(function(){
				$('#modal_contenido').html(data);
					$('#'+archivo).html('');
			}, 200);
		});
		setTimeout(function(){
		$("#modal_expediente").modal();
		}, 500);
	};
	function eliminar_modal(archivo) {
		var mensaje;
		var opcion = confirm("Clicka en Aceptar o Cancelar");
		if (opcion == true) {
			var url = "<?=URL?>"+"comprobantes_cargar/eliminar/"+archivo;
			console.log(url);
			$('#modal_contenido').html('ELIMINAR ARCHIVO. cargando...');
			$.get(url, function(data, status){
				setTimeout(function(){
					$('#modal_contenido').html(data);
					$('#'+archivo).html('');
				}, 200);
			});
			setTimeout(function(){
			$("#modal_expediente").modal();
			}, 500);
		} else {
				mensaje = "Has clickado Cancelar";
		}
	};
	function ocr_all() {
		var url = "<?=URL?>"+"comprobantes/ocr_all/";
		$('#modal_contenido').html('PROCESO DE RECONOCIMIENTO. Cargando...');
		console.log(url);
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

