<?php
###### EDIT ######
// /home/factsqdm/public_html/contable/facturas/factura_1777994577.jpg
$q = "select * from comprobantes where id_comprobantes={$id_comprobantes}";
$re = $this->db->query($q)->result_array();
$item = $re[0];
if( $item['foto_bot'] != '' )
  $src = str_replace(FCPATH,URL,$item['foto_bot']);
else
  $src = URL.'content/files/comprobantes/file_foto/'.$id_comprobantes.'.jpg';

//pre($item);

$target_file_thumb = FCPATH.'content/files/comprobantes/file_foto/thumb-'.$id_comprobantes.'.jpg';
$target_file_web   = FCPATH.'content/files/comprobantes/file_foto/web-'.$id_comprobantes.'.jpg';

if( ! file_exists($target_file_web) ){
	echo 'NO EXISTE WEB JPG';
	$this -> utilities -> make_thumb($src, $target_file_thumb, 100);
	$this -> utilities -> make_thumb($src, $target_file_web, 1000);	
}

$title = 'Editar '.ucwords( str_replace('_', ' ',$this->uri->segment(1)) );

?>

<div class="row">
	<div class="col-md-6">
    <fieldset class="form-group" id="parametros">
				<!--       <legend>Ranges</legend> -->
        <label for="contraste" class="form-label"> ContrasteX</label>
        <input type="range" class="form-range" min="0" max="2" step="0.01" id="contraste">
        <label for="brillo" class="form-label">Brillo</label>
        <input type="range" class="form-range" min="0" max="2" step="0.01" id="brillo">
				<button class="btn btn-secondary" id="btn_agrandar_imagen" onclick="agrandar_img(<?=$id_comprobantes?>)">Agrandar Img</button>
				<button class="btn btn-secondary" id="btn_mejorar_imagen" onclick="mejorar_img(<?=$id_comprobantes?>)">Mejorar Img</button>
				<button class="btn btn-primary" onclick="aplicar_ocr(<?=$id_comprobantes?>)">Aplicar OCR</button>
				<button class="btn btn-info pull-right" ><?=$id_comprobantes?></button>
			
		</fieldset>
		<div style="height: 500px;overflow-x: auto;overflow-y: auto;">
      <?php
        if( file_exists($target_file_web) ){
        echo ' EXISTE WEB JPG';
      }else{
          echo "No Existe file ";
        $this -> utilities -> make_thumb($src, $target_file_thumb, 100);
        $this -> utilities -> make_thumb($src, $target_file_web, 1000);	
        }
      ?>
			<img src="<?=$src?>" id="foto_comprobante" class="img-fluid"
					 onclick="agrandar_img(<?=$id_comprobantes?>)">
			<p id="siguiente_imagen">
			<button class="btn btn-link" onclick="mostrar_siguiente(<?=$id_comprobantes+1?>)">Mostrar siguiente imagen</button>
			</p>
		</div>
	</div>
	<div class="col-md-6">
		<div id="formulario">
			<?=$formulario?>
		</div>	
	</div>
</div>
<script>document.getElementById("comprobantes_identificador").focus()</script>
<?=$script?>

<script>
function mostrar_siguiente(id){
	var sgt = document.getElementById('siguiente_imagen');
	sgt.innerHTML = '<img src="<?=URL?>content/files/comprobantes/file_foto/'+id+'.jpg" class="img-fluid">';
}
</script>
<script>
function agrandar_img(id){
	var imagen = document.getElementById('foto_comprobante');
	imagen.src = '<?=URL?>content/loading_icon.gif';
	imagen.src = '<?=URL?>content/files/comprobantes/file_foto/'+id+'.jpg';
	var btn_agrandar_imagen = document.getElementById('btn_agrandar_imagen');
	btn_agrandar_imagen.innerHTML = 'Achicar img';
	imagen.classList.toggle("img-fluid"); //toggleClass img-fluid
}
function mejorar_img(id){
	var imagen = document.getElementById('foto_comprobante');
	imagen.src = '<?=URL?>content/loading_icon.gif';
	imagen.src = '<?=URL?>content/files/comprobantes/file_foto/'+id+'.jpg';
	var btn_mejorar_imagen = document.getElementById('btn_mejorar_imagen');
	btn_mejorar_imagen.innerHTML = 'Img mejorada';
}
</script>
<script>
	let foto_comprobante = document.getElementById("foto_comprobante");
	
	
	var contraste = document.getElementById('contraste');
	contraste.addEventListener("change", (event) => {
		var v_brillo = document.getElementById('brillo').value;
		var v_contraste = document.getElementById('contraste').value;
		document.getElementById("foto_comprobante").style.webkitFilter = "contrast("+v_contraste+")  brightness("+v_brillo+")";
	});
	var brillo = document.getElementById('brillo');
	brillo.addEventListener("change", (event) => {
		var v_brillo = document.getElementById('brillo').value;
		var v_contraste = document.getElementById('contraste').value;
		document.getElementById("foto_comprobante").style.webkitFilter = "contrast("+v_contraste+")  brightness("+v_brillo+")";
	});
</script>

<script>
	function aplicar_ocr(id) {
		var ini = Date.now();
    // 		status_ocr = document.getElementById("status_ocr")
    // 		status_ocr.innerHTML = "-- Inicia proceso OCR... ";
		var url = "<?=URL?>"+"comprobantes/ocr_all/"+id;
		console.log(url);
		$.get(url, function(data, status){
			$('#formulario').html('cargando...');
			setTimeout(function(){
				var fin = Date.now();
				var diff = ( fin-ini ) / 1000;
				//status_ocr.innerHTML = "-- Finaliza proceso OCR: "+diff+" segundos.";
				$('#formulario').html(data);
			}, 200);
		});
	};
</script>

