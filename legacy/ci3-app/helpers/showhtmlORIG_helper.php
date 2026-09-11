<?php
function enviarmail($mensaje='Vacio', $para='cristianamarillacloss@gmail.com'){
  //$para  = 'cristianamarillacloss@hotmail.com' . ', '; // atención a la coma
  //$para .= 'cristianamarillacloss@gmail.com';
  // Asunto
  $titulo = 'Oficial de Justicia - Notificación';
  // Cuerpo o mensaje
  $contenido = '
  <html><head><title>MOVIMIENTO</title>
  <style>h1{font-family: Arial; color: Gray}h2{font-family: Arial; color: Gray}p{font-family: Courier New}</style>
  </head><body>
  <h1>CRISTIAN AMARILLA. OFICIAL DE JUSTICIA</h1>
  <h2>Le comunica lo siguinte: </h2>
  <h3>Detalles: <small> </small></h3><hr>
  <p>'.$mensaje.' </p> <hr></body></html>';
  // Cabecera que especifica que es un HMTL
  $cabeceras  = 'MIME-Version: 1.0' . "\r\n";
  $cabeceras .= 'Content-type: text/html; charset=iso-8859-1' . "\r\n";
  // Cabeceras adicionales
  $cabeceras .= 'From: Cristian Amarilla Oficial de Justicia <cristianamarillacloss@gmail.com>' . "\r\n";
  $cabeceras .= 'Cc: cristianamarillacloss@gmail.com' . "\r\n";
  #$cabeceras .= 'Bcc: copiaoculta@example.com' . "\r\n";
  // enviamos el correo!
  $r = mail($para, $titulo, $contenido, $cabeceras); if($r===false){   $r = "NO se envió satisfactoriamente el mail.";  }  
  return $r;
}

function listaSimple($lista,$js='dataTables',$id_dom=''){
    if( isset($lista['contenido']) ){
      if($id_dom == ''){
        # id_dom
        next($lista['columna']); //llevamos el puntero del array al siguiente elmento
        $a = key($lista['columna']); //obtenemos el key que necesitamos ej. id_tabla
        $id_dom = str_replace('id_', '', $lista['columna'][$a]['name'] ); // guardamos el nombre de la tabla como $id_dom
      }
      // recorremos las columnas para guardar los titulos en la variable t
      $t = array();
      foreach ($lista['columna'] as $key => $value)
        $t[$key] = $value['label']; // se carga los labels
      // guardamos el contenido en la variable c
      $c = $lista['contenido'];
    }else{
        // Empty Message
        if( count($lista) == 0 ){
          $r = '<div class="alert alert-dismissible alert-warning">
                <button type="button" class="close" data-dismiss="alert">&times;</button>
                <h4>Atención!</h4>
                <p>No existen elementos para mostrar</p>
              </div>
              ';
            return $r;
            }
      $tvar = $lista[0];
      $t = array();
      $c = $lista['contenido'] = $lista;
      foreach ($tvar as $key => $value)  
        $t[$key] = ucwords( str_replace('_', ' ', $key) );
    }

    // empieza a crear la tabla  
    $r = '<div class="table-responsive"><table id="grid_'.$id_dom.'" class="table table-striped table-hover table-bordered table-responsive">';

    if($js==''):
      // Table head
      $r.= '<thead class="thead-inverse">';
      foreach ($t as $value) $r.= "<th>".$value."</th>";
      $r .= '</thead>';
      // Table Body
      $r .= '<tbody>';
      foreach ($c as $value):
        $r .= "<tr>";
        foreach ($t as $k => $v) $r.= "<td>".$value[$k]."</td>";
        $r.= "</tr>";
      endforeach;
    endif;

    $r .= '</tbody>';
    $r .= '</table></div>';

    // Script DataTables
    if($js=='dataTables' or $js=='dataTables-export'):
      // json para datatables
      // columns
      $columns = array();
      foreach ($t as $t_value) $columns[] = ["title" => $t_value];
      $columns = json_encode($columns);
      // data set
      $dataSet = array();
      foreach ($c as $key => $value):
        $cval = array();
        foreach ($t as $tkey => $cvalue) $cval[] = $value[$tkey];
        $dataSet[] = $cval;
      endforeach;
      $dataSet = json_encode($dataSet);

      $cdn = $buttons = '';
      if ($js=='dataTables-export') {
        $cdn = '
        <script type="text/javascript" src="https://cdn.datatables.net/buttons/1.5.2/js/dataTables.buttons.min.js"></script>
        <script type="text/javascript" src="https://cdnjs.cloudflare.com/ajax/libs/jszip/3.1.3/jszip.min.js"></script>
        <script type="text/javascript" src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.1.36/pdfmake.min.js"></script>
        <script type="text/javascript" src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.1.36/vfs_fonts.js"></script>
        <script type="text/javascript" src="https://cdn.datatables.net/buttons/1.5.2/js/buttons.html5.min.js"></script>
         ';
        $buttons = '
              "dom": "Bfrtip",
              "buttons": [
              "copyHtml5",
              "excelHtml5",
              "csvHtml5",
              "pdfHtml5"
              ],
        ';
       } 

      $r.= $cdn;

      $r.= '
        <script>
        // "language": { "url":     "http://cdn.datatables.net/plug-ins/9dcbecd42ad/i18n/Spanish.json" },
        $("#grid_'.$id_dom.'").DataTable( {
          "pageLength": 10,
          '.$buttons.'
          "data": '.$dataSet.',
          "columns": '.$columns.'
         } );
          $("table > tbody > tr").click(function(){
          $("table tbody tr").removeClass("bg-success");
          $(this).addClass("bg-success");
          });       
        </script>
        ';
    endif;

      $r.= '
        <script>
          $("table > tbody > tr").click(function(){
            $("table tbody tr").removeClass("bg-success");
            $(this).addClass("bg-success");
          });       
        </script>';
        
    // Empty Message
    if( count($lista['contenido']) == 0 )
      $r = '<div class="alert alert-dismissible alert-warning">
            <button type="button" class="close" data-dismiss="alert">&times;</button>
            <h4>Atención!</h4>
            <p>No existen elementos para mostrar</p>
          </div>
          ';

  return $r;
}

function consola($q){
  echo "<script>console.log('Mostrar en consola: ".$q."')</script>";
}
function console($q){
  echo "<script>console.log('Mostrar en consola: ".$q."')</script>";
}
function pre($v){
  echo "<div style='margin:20px;border:1px solid gray'><pre>";
  print_r($v);
  echo"</pre></div>";
}

function formbasico($fields,$id_dom='',$success = 'location.reload();'){
	if(empty($fields))
		return;
	$action = $fields['tabla']['action'];
	$tabla  = $fields['tabla']['value'];
	$id_tabla  = $fields['id_'.$tabla]['value'];
	if($id_dom == '') $id_dom = $tabla;
	$result = "<div class='row'>
	<form class='form' enctype='multipart/form-data' action='$action' method='post' id='{$id_dom}_form' >";
			foreach ($fields as $keyfields => $v):
				
				#### CREA LAS VARIABLES INDIVIDUALES 
				foreach ($v as $key => $var) $$key = $var;
					
					// ------ DISPLAY NONE ( no muestra el elemento )
					if( $keyfields == 'tabla' or $keyfields == 'id_'.$tabla ) 
						$display = 'hidden';
					
					if( $display == 'none' ) continue;
	
					// BACKGROUND & PRE POST
					// En el array $style['divbg'=>'','labelbg'=>'','pre'=>'','post'=>''];
					$divbg = $labelbg = $pre = $post = '';
					if( array_key_exists('divbg', $style) ) $divbg = ' style="background-color: '.$style['divbg'].';" ';
					if( array_key_exists('labelbg', $style) ) $labelbg = ' style="background-color: '.$style['labelbg'].';" ';
					if( array_key_exists('pre', $style) ) $pre = $style['pre'];
					if( array_key_exists('post', $style) ) $post = $style['post'];
					
					$displaycol = $display.' d-inline-block ';
					if ($display=='d-none' or $display=='hidden') {
						$displaycol = ' d-none ';
					}
					
					$abreDiv   = "<div class='col-$col $displaycol ' id='{$id_dom}_div_{$name}'  $divbg > $pre";
					$cierraDiv = "$post </div>";
					
					
					if( $type == 'hidden' ) $abreDiv   = '';
					if( $type == 'hidden' ) $cierraDiv   = '';
					$result .= $abreDiv;
					
					$value = str_ireplace("'", "`", $value);
					
				# INPUT METHOD XXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXX
				if($element=='input'):
					$addCommas = '';
					if($type=='number' and !stristr($atributes, 'step') ){
						$addCommas = " onkeyup=\"this.value=addCommas(this.value);\" ";
						$type = 'text';
					}
					if($type=='hidden')
						$result .= "<input type='hidden' id='{$id_dom}_{$name}' name='{$name}' value='$value' >"; 
						
					if($type!='hidden' and $element!='checkbox' and $type!='submit' and $type!='file'):
							$result .=
							"<div class='form-group form-group-sm' $labelbg >
								<label for='{$id_dom}_{$name}' id='{$id_dom}_label_{$name}'>$label</label>
								<input class='form-control inputGris'
									$addCommas
									id='{$id_dom}_{$name}'
									onFocus=\"this.style.backgroundColor='#FFFFBB'\"
									type='$type' 
									name='$name'
									value='$value'
									placeholder='$placeholder'
									$atributes
									 />
							</div>";
					endif;
					if($type == 'file'):
							$jpg = URL.'content/files/'.$tabla.'/'.$colName.'/thumb-'.$id_tabla.'.jpg?v='.date('hs');
							$png = URL.'content/files/'.$tabla.'/'.$colName.'/thumb-'.$id_tabla.'.png';
							$pdf = URL.'content/files/'.$tabla.'/'.$colName.'/'.$id_tabla.'.pdf';
							$Fjpg = FCPATH.'content/files/'.$tabla.'/'.$colName.'/'.$id_tabla.'.jpg';
							$Fpng = FCPATH.'content/files/'.$tabla.'/'.$colName.'/'.$id_tabla.'.png';
							$Fpdf = FCPATH.'content/files/'.$tabla.'/'.$colName.'/'.$id_tabla.'.pdf';
							$img = ' <img id="thumb'.$id_dom.'_'.$name.'" src="https://img.icons8.com/plasticine/100/000000/image.png" class="img-fluid" />';
							if( file_exists($Fjpg) ) $img = "<img src='$jpg' id='thumb{$id_dom}_{$name}' class='img-responsive' style='margin-top:5px;max-width:100px'>
								<div class='form-group' id='parent-del__$Fjpg'>
										<div class='custom-control custom-switch'>
										<input type='checkbox' class='custom-control-input' name='del__$Fjpg' id='{$id_dom}_del__$Fjpg'>
										<label class='custom-control-label' for='del__$Fjpg'>Borrar</label>
									</div>
								</div>";
							if( file_exists($Fpng) ) $img = "<img src='$png' class='img-responsive' style='margin-top:5px;'><input type='checkbox' name='del__$Fpng'>Delete";
							if( file_exists($Fpdf) ) $img = "<span  class='text-success'>EXISTE UN <a href='$pdf' target='_blank' class='btn btn-info'>PDF</a> </span><input type='checkbox' name='del__$Fpdf'>Delete";
							$btn_val = 'Select';
							if( file_exists($Fjpg) or file_exists($Fpng) or file_exists($Fpdf) ) $btn_val = "Cambiar...";
							$result .=
							"<div class='form-group form-group-sm' $labelbg >
								<label>$label </label><br>
							 <label for='{$id_dom}_{$name}' class='btn btn-default'>$btn_val</label>
								<input type='file' id='{$id_dom}_{$name}' style='display:none;' name='$name'>
								$img
							</div>
								
							<div class='progress d-none' id='parent-progress{$id_dom}_{$name}'>
								<div id='progress{$id_dom}_{$name}' class='progress-bar progress-bar-striped progress-bar-animated text-white' 
								role='progressbar' aria-valuenow='0' aria-valuemin='0' aria-valuemax='100' style='width: 0%'></div>
							</div>

							<script>
							document.querySelector('#{$id_dom}_{$name}').addEventListener('change', function(e) {
									ImageTools.resize(this.files[0], {
											width: 	 900, // maximum width
											height: 1600 // maximum height
									}, function(blob_{$name}, didItResize) {
											// didItResize will be true if it managed to resize it, otherwise false (and will return the original file as 'blob')
											document.getElementById('thumb{$id_dom}_{$name}').src = window.URL.createObjectURL(blob_{$name});

											// you can also now upload this blob using an XHR.
											var file = blob_{$name};
											var fd = new FormData();
											fd.append('{$name}', file);
											// These extra params aren't necessary but show that you can include other data.
											fd.append('tabla', '{$tabla}');
											fd.append('id_{$tabla}', '{$id_tabla}');
											fd.append('users_id', ".$_SESSION['id_users'].");
											var xhr = new XMLHttpRequest();
											xhr.open('POST', '".URL."{$tabla}/update', true);
											xhr.upload.onprogress = function(e) {
											document.getElementById('parent-progress{$id_dom}_{$name}').classList.remove('d-none');
											document.getElementById('parent-progress{$id_dom}_{$name}').classList.remove('hidden');
											document.getElementById('parent-del__$Fjpg').classList.add('d-none');
											document.getElementById('parent-del__$Fjpg').classList.add('hidden');
											if (e.lengthComputable) {
													var percentComplete = (e.loaded / e.total) * 100;
													console.log(percentComplete + '% uploaded');
													document.getElementById('progress{$id_dom}_{$name}').innerHTML = parseInt(percentComplete)+'%';
													document.getElementById('progress{$id_dom}_{$name}').setAttribute('aria-valuenow',percentComplete);
													document.getElementById('progress{$id_dom}_{$name}').setAttribute('style','width:'+Number(percentComplete)+'%');
												}
											};
											xhr.onload = function() {
												if (this.status == 200) {
													var resp = JSON.parse(this.response);
													console.log('Server got:', resp.id_{$tabla});
													console.log('Server got:', resp.result);
													//var image = document.createElement('img');
													//image.src = resp.dataUrl;
													//document.body.appendChild(image);
													//document.getElementById('preview2{$id_dom}_{$name}').src = resp.dataUrl;
													var mensaje = document.createElement('div');
													mensaje.innerHTML  = resp.result;
													document.body.appendChild(mensaje);
													document.getElementById('{$id_dom}_{$name}').type = 'text';
													document.getElementById('{$id_dom}_{$name}').value = 'jpg';
													document.getElementById('progress{$id_dom}_{$name}').classList.toggle('progress-bar-striped');
													document.getElementById('progress{$id_dom}_{$name}').classList.toggle('progress-bar-animated');
													document.getElementById('progress{$id_dom}_{$name}').classList.toggle('bg-success');
													if( document.getElementById('{$id_dom}_id_{$tabla}').value == 'new' ){
														document.getElementById('{$id_dom}_id_{$tabla}').value = resp.id_{$tabla};
													}
												};
											};
											xhr.send(fd);
									});
							});

							document.querySelectorAll(\"[type='file']\")
									.forEach(function(control){

									control.addEventListener('change',function(ev){
										console.log(ev.target.files[0].name);
										console.log(this.id);

										document.querySelector(\"[for='\"+this.id+\"']\")
											.innerHTML= 'Success ';
										document.querySelector(\"[for='\"+this.id+\"']\")
													.classList.add('btn-success').classList.add('text-white');                  
									});
								});
							</script>

							";
					endif;
					if($type == 'submit'):
							$result .=
							"<div class='form-group form-group-sm' $labelbg >
							 <label for='{$id_dom}_{$name}' id='{$id_dom}_label_{$name}' >$label</label><br>
								<button class='btn btn-primary' type='submit' id='{$id_dom}_{$name}'>$value</button>
							</div>";


					endif;
				endif; 

				# TEXT AREA METHOD XXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXX
				if($element == 'textarea'):
					$result .= "
						<div class='form-group form-group-sm' $labelbg >
							<label for='{$id_dom}_{$name}' id='{$id_dom}_label_{$name}'>$label </label>
							<textarea rows='4' cols='100' style='width:100%'
								id='{$id_dom}_{$name}'
								onFocus=\"this.style.backgroundColor='#FFFFBB'\"
								name='$name'
									$atributes
							>$value</textarea>
						</div>";
				endif;

				# CHECKBOX METHOD TRUE O FALSE XXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXX
				if($element == 'checkbox'):
					$ckd = '';
				if($value == 1) $ckd=' checked ';
					$result .= "<div class='form-group form-group-sm' $labelbg>";
			$result .= "<label for='{$name}'>$label</label>";
						$result .= "<input type='checkbox' class='form-control' name='$name' id='{$id_dom}_{$name}' value='1' $ckd/></div>";
				endif; 


				# SELECT METHOD XXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXX
				if($element == 'select'):
					$result .= "
						<div class='form-group form-group-sm' $labelbg>
							<label for='{$id_dom}_{$name}' id='{$id_dom}_label_{$name}'>$label</label>
							<select name='$name' class='form-control' id='{$id_dom}_{$name}' $atributes required
							onFocus=\"this.style.backgroundColor='#FFFFBB'\" >
								<option value=''>Seleccione</option>";

								$vt = str_ireplace('_id', '', $name);
								for ($i=0; $i < count($option); $i++): 
									$optionId = array_values($option[$i])[0]; // $option[$i]['id_'.$vt];
									$optionTx = array_values($option[$i])[1]; //$option[$i]['nombre_'.$vt];
									$selected = '';
									if( $optionId == $value ) $selected = ' selected ';
									$result .= "<option value='$optionId' $selected >$optionTx</option>";
								endfor;
							$result .= "</select></div>";
				endif;

				# DATALIST METHOD  XXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXX
				if($element == 'datalist'):
						$datalist = "
						<datalist id='{$name}_list'>
						<option value=''>Seleccione</option>";
						$vt = str_ireplace('_id', '', $name);
						for ($i=0; $i < count($option); $i++): 
							$optionId = array_values($option[$i])[0]; // $option[$i]['id_'.$vt];
							$optionTx = array_values($option[$i])[1]; //$option[$i]['nombre_'.$vt];
							$selected = '';
							if($value==1) $value = '';
							if( $optionId == $value ) $selected = ' selected ';
							if( $optionId == $value ) $value = "{$optionId}-{$optionTx}";
							$datalist.= "<option value='{$optionId}-{$optionTx}' {$selected} >{$optionId}-{$optionTx}</option>";
						endfor;
						$datalist.= "</datalist></div>";

						$result .= "
						<div class='form-group form-group-sm' $labelbg>
								<label for='{$id_dom}_{$name}' id='{$id_dom}_label_{$name}'>$label</label>
								<input class='form-control inputGris'
									id='{$id_dom}_{$name}'
									onFocus=\"this.style.backgroundColor='#FFFFBB'\"
									type='text' 
									name='$name'
									value='$value'
									placeholder='$placeholder'
									list='{$name}_list'
									$atributes
									 />";
						$result .= $datalist;
				endif;

				$result .= $cierraDiv;

			endforeach; # END FOREACH

		$result .= "
	</form></div>";

	$result .= '<script>function addCommas(x){
		//remove commas
		retVal = x ? parseFloat(x.replace(/,/g, "")) : 0;

		//apply formatting
		return retVal.toString().replace(/\B(?=(\d{3})+(?!\d))/g, ",");

}</script>';
	
 $result .= '
	<script>
		// Access the form element...
		const '.$id_dom.'_form = document.getElementById( "'.$id_dom.'_form" );
		// ...and take over its submit event.
		'.$id_dom.'_form.addEventListener( "submit", function ( event ) {
			event.preventDefault();
			// empieza a trabajar
			const XHR = new XMLHttpRequest();
			// Bind the FormData object and the form element
			const FD = new FormData( '.$id_dom.'_form );
			// Define what happens on successful data submission
			XHR.addEventListener( "load", function(event) {
				//alert( event.target.responseText );
				setTimeout(function() {
				$.bootstrapGrowl(
				"<span style=\"color:white;font-size:1.2em;\">UPDATE SUCCESSFULL</span><p>ACTUALIZADO</p>", 
				{ ele: "body", // which element to append to
					type: "warning",  
					offset: {from: "top", amount: 75}, 
					align: "center", 
					width: 250,  
					height: 350, 
					delay: 4000,  
					allow_dismiss: true  
				});
				}, 500);
				'.$success.'
			} );
			// Define what happens in case of error
			XHR.addEventListener( "error", function( event ) {
				alert( "Oops! Something went wrong." );
			} );
			// Set up our request
			XHR.open( "POST", "'.URL.'update/peticion" );
			// The data sent is what the user provided in the form
			XHR.send( FD );
		} );
	</script>
	';
	return $result;
}
function update($update){
    $update = str_replace(',', ', ', $update);
    $update = str_replace('"', '', $update);
    $update = str_replace('`', '', $update);
    $update = str_replace("'", "", $update);
    $sustituye = array("\r\n", "\n\r", "\n", "\r");
    $update = str_replace($sustituye, "", $update); 
    $update = ':)';
    $update = '
    <script>
    setTimeout(function() {
        $.bootstrapGrowl(
        "<span style=\"color:white;font-size:1.2em;\">UPDATE SUCCESSFULL</span><p>'.$update.'</p>", 
        { ele: "body", // which element to append to
          type: "success", // (null, "info", "danger", "success")
          offset: {from: "top", amount: 35}, // "top", or "bottom"
          align: "right", // ("left", "right", or "center")
          width: 250, // (integer, or "auto")
          height: 350, // (integer, or "auto")
          delay: 4000, // Time while the message will be displayed. It"s not equivalent to the *demo* timeOut!
          allow_dismiss: true // If true then will display a cross to close the popup.
        });
    }, 500);
    </script>
    ';
  return $update;
}
function modal($data,$title='modal_editar_item'){
  $titulo = ucwords( str_replace(['_','modal'], [' ',''], $title) );

  $html = '
  <div class="modal fade"  data-backdrop="static" data-keyboard="false" tabindex="-1" id="'.$title.'" role="dialog" aria-labelledby="myModalLabel">
    <div class="modal-dialog modal-full">
      <div class="modal-content">
        <div class="modal-header">
          
          <h4 class="modal-title">'.$titulo.'</h4>
          
          <button type="button" class="close" data-dismiss="modal" aria-hidden="true">&times;</button>

        </div>
        <div class="modal-body">'.
          $data.
        '</div>
        <div class="modal-footer">
        </div>
      </div>
    </div>
  </div>
  ';
  return $html;
}

function monton($monto){
  return number_format($monto, 0, '', ',');
}

function montol($monton){
  global $montol, $longitud;  $cadena=(string)$monton; //  17750000 => 
  $c = preg_split('//', $cadena, -1, PREG_SPLIT_NO_EMPTY); // 1 7 7 5 0 0 0
  $caracter = array_reverse($c);  $longitud = strlen($cadena);  // 0 0 0 5 7 7 1 LONGITUD = 7

  /* array CARACTER
  $CARACTER[0] = 0
  $CARACTER[1] = 0
  $CARACTER[2] = 0
  $CARACTER[3] = 5
  $CARACTER[4] = 7
  $CARACTER[5] = 7
  $CARACTER[6] = 1
  */
  $uni='';$decena='';$centena='';$unidaddemil='';$decenademil='';$centenademil=''; $unidaddemillon=''; $decenademillon='';$centenademillon='';

  //UNIDAD ------------------------------------------------------------------------------------------------------------   
  if ($longitud==1 || $longitud>1) {  $valor=$caracter[0]; 
  if ($valor=='1') {$unidad='un';};    if ($valor=='2') {$unidad='dos';};  if ($valor=='3') {$unidad='tres';};
  if ($valor=='4') {$unidad='cuatro';};if ($valor=='5') {$unidad='cinco';};if ($valor=='6') {$unidad='seis';};
  if ($valor=='7') {$unidad='siete';}; if ($valor=='8') {$unidad='ocho';}; if ($valor=='9') {$unidad='nueve';};
  if ($valor=='0') {$unidad='';}; $uni=$unidad; 
  if ($longitud==2 || $longitud>2){if($caracter[1]==1 || $caracter[1]==2) {$uni='';}; };
  if ($longitud==2 || $longitud>2){if(!$caracter[1]==0 & !$caracter[0]==0 & !$caracter[1]==1 & !$caracter[1]==2) {$uni=' y '. $unidad;};  };  };

  //DECENA ------------------------------------------------------------------------------------------------------------   
  if ($longitud==2 || $longitud>2) {  $valor=$caracter[1]; // DECENA
  if ($valor=='1') {$unidad='diez';};     if ($valor=='2') {$unidad='veinte';};   if ($valor=='3') {$unidad='treinta';};
  if ($valor=='4') {$unidad='cuarenta';}; if ($valor=='5') {$unidad='cincuenta';};if ($valor=='6') {$unidad='sesenta';};
  if ($valor=='7') {$unidad='setenta';};  if ($valor=='8') {$unidad='ochenta';};  if ($valor=='9') {$unidad='noventa';};
  if ($valor=='0') {$unidad='';};$decena=$unidad; 
  if($valor=='1' & $caracter[0]==0){$decena='diez';};         if($valor=='1' & $caracter[0]==1){$decena='once';};
  if($valor=='1' & $caracter[0]==2){$decena='doce';};         if($valor=='1' & $caracter[0]==3){$decena='trece';};
  if($valor=='1' & $caracter[0]==4){$decena='catorce';};      if($valor=='1' & $caracter[0]==5){$decena='quince';};
  if($valor=='1' & $caracter[0]==6){$decena='dieciséis';};    if($valor=='1' & $caracter[0]==7){$decena='diecisiete';};
  if($valor=='1' & $caracter[0]==8){$decena='dieciocho';};    if($valor=='1' & $caracter[0]==9){$decena='diecinueve';};
  if($valor=='2' & $caracter[0]==0){$decena='veinte';};       if($valor=='2' & $caracter[0]==1){$decena='veintiuno';};
  if($valor=='2' & $caracter[0]==2){$decena='veintidos';};    if($valor=='2' & $caracter[0]==3){$decena='veintitres';};
  if($valor=='2' & $caracter[0]==4){$decena='veinticuatro';}; if($valor=='2' & $caracter[0]==5){$decena='veinticinco';};
  if($valor=='2' & $caracter[0]==6){$decena='veintiséis';};   if($valor=='2' & $caracter[0]==7){$decena='veintisiete';};
  if($valor=='2' & $caracter[0]==8){$decena='veintiocho';};   if($valor=='2' & $caracter[0]==9){$decena='veintinueve';};      };

  // CENTENA ------------------------------------------------------------------------------------------------------------ 
  if ($longitud==3 || $longitud>3) {  $valor=$caracter[2]; // CENTENA
  if ($valor=='1') {$unidad='cien';};         if ($valor=='2') {$unidad='doscientos';};   if ($valor=='3') {$unidad='trescientos';};
  if ($valor=='4') {$unidad='cuatrocientos';};if ($valor=='5') {$unidad='quinientos';};   if ($valor=='6') {$unidad='seiscientos';};
  if ($valor=='7') {$unidad='setecientos';};  if ($valor=='8') {$unidad='ochocientos';};  if ($valor=='9') {$unidad='novecientos';};
  if ($valor=='0') {$unidad='';}; $centena=$unidad; if ($valor=='1') {if (!$caracter[0]==0 || !$caracter[1]==0) { $centena='ciento';} };      };

  //UNIDAD DE MIL------------------------------------------------------------------------------------------------------------ 
  if ($longitud==4 || $longitud>4) {  $valor=$caracter[3]; 
  if ($valor=='1') {$unidad='un';};    if ($valor=='2') {$unidad='dos';};  if ($valor=='3') {$unidad='tres';};
  if ($valor=='4') {$unidad='cuatro';};if ($valor=='5') {$unidad='cinco';};if ($valor=='6') {$unidad='seis';};
  if ($valor=='7') {$unidad='siete';}; if ($valor=='8') {$unidad='ocho';}; if ($valor=='9') {$unidad='nueve';};
  if ($valor=='0') {$unidad='';}; $unidaddemil=$unidad.' mil '; if($valor=='0'){$unidaddemil=$unidad;};
  if ($longitud==5 || $longitud>5)
  {if($caracter[4]==1 || $caracter[4]==2) {$unidaddemil=''.' mil ';}; };
  if ($longitud==5 || $longitud>5)
  {if(!$caracter[4]==0 & !$caracter[4]==1 &!$caracter[4]==2 & !$caracter[3]==0) {$unidaddemil=' y '. $unidad.' mil ';};   };  };

  //DECENA DE MIL------------------------------------------------------------------------------------------------------------ 
  if ($longitud==5 || $longitud>5) {  $valor=$caracter[4]; // DECENA
  if ($valor=='1') {$unidad='diez';};     if ($valor=='2') {$unidad='veinte';};   if ($valor=='3') {$unidad='treinta';};
  if ($valor=='4') {$unidad='cuarenta';}; if ($valor=='5') {$unidad='cincuenta';};if ($valor=='6') {$unidad='sesenta';};
  if ($valor=='7') {$unidad='setenta';};  if ($valor=='8') {$unidad='ochenta';};  if ($valor=='9') {$unidad='noventa';};
  if ($valor=='0') {$unidad='';};if($caracter[3]==0 ){$decenademil=$unidad.' mil ';}else{$decenademil=$unidad;};
  if($caracter[3]==0 & $caracter[4]==0 ){$decenademil=$unidad;}
  if($valor=='1' & $caracter[3]==0){$decenademil='diez';};        if($valor=='1' & $caracter[3]==1){$decenademil='once';};
  if($valor=='1' & $caracter[3]==2){$decenademil='doce';};        if($valor=='1' & $caracter[3]==3){$decenademil='trece';};
  if($valor=='1' & $caracter[3]==4){$decenademil='catorce';};     if($valor=='1' & $caracter[3]==5){$decenademil='quince';};
  if($valor=='1' & $caracter[3]==6){$decenademil='dieciséis';};   if($valor=='1' & $caracter[3]==7){$decenademil='diecisiete';};
  if($valor=='1' & $caracter[3]==8){$decenademil='dieciocho';};   if($valor=='1' & $caracter[3]==9){$decenademil='diecinueve';};
  if($valor=='2' & $caracter[3]==0){$decenademil='veinte';};      if($valor=='2' & $caracter[3]==1){$decenademil='veintiuno';};
  if($valor=='2' & $caracter[3]==2){$decenademil='veintidos';};   if($valor=='2' & $caracter[3]==3){$decenademil='veintitres';};
  if($valor=='2' & $caracter[3]==4){$decenademil='veinticuatro';};if($valor=='2' & $caracter[3]==5){$decenademil='veinticinco';};
  if($valor=='2' & $caracter[3]==6){$decenademil='veintiséis';};  if($valor=='2' & $caracter[3]==7){$decenademil='veintisiete';};
  if($valor=='2' & $caracter[3]==8){$decenademil='veintiocho';};  if($valor=='2' & $caracter[3]==9){$decenademil='veintinueve';};     };

  // CENTENA DE MIL------------------------------------------------------------------------------------------------------------   
  if ($longitud==6 || $longitud>6) {  $valor=$caracter[5]; // CENTENA
  if ($valor=='1') {$unidad='cien';};         if ($valor=='2') {$unidad='doscientos';};   if ($valor=='3') {$unidad='trescientos';};
  if ($valor=='4') {$unidad='cuatrocientos';};if ($valor=='5') {$unidad='quinientos';};   if ($valor=='6') {$unidad='seiscientos';};
  if ($valor=='7') {$unidad='setecientos';};  if ($valor=='8') {$unidad='ochocientos';};  if ($valor=='9') {$unidad='novecientos';};
  if ($valor=='0') {$unidad='';};if($caracter[3]==0 & $caracter[4]==0 ){$centenademil=$unidad.' mil ';}else{$centenademil=$unidad;}; 
  if ($valor=='1') {  if (!$caracter[3]==0 || !$caracter[4]==0) { $centenademil='ciento';} }; 
  if ($caracter[3]==0 & $caracter[4]==0 & $caracter[5]==0) {  $centenademil='';} };      

  //UNIDAD DE MILLON ------------------------------------------------------------------------------------------------------------ 
  if ($longitud==7 || $longitud>7) {  $valor=$caracter[6]; 
  if ($valor=='1') {$unidad='un';};    if ($valor=='2') {$unidad='dos';};  if ($valor=='3') {$unidad='tres';};
  if ($valor=='4') {$unidad='cuatro';};if ($valor=='5') {$unidad='cinco';};if ($valor=='6') {$unidad='seis';};
  if ($valor=='7') {$unidad='siete';}; if ($valor=='8') {$unidad='ocho';}; if ($valor=='9') {$unidad='nueve';};
  if ($valor=='0') {$unidad='';}; $unidaddemillon=$unidad.' millones '; 
  if ($longitud==8 || $longitud>8){if($caracter[7]==1 || $caracter[7]==2) {$unidaddemillon=''.' millones ';}; };
  if ($longitud==8 || $longitud>8){if(!$caracter[7]==0 & !$caracter[7]==1 &!$caracter[7]==2 & !$caracter[6]==0) {$unidaddemillon=' y '. $unidad.' millones ';};   };
  if ($longitud==7 & $caracter[6]==1 ){$unidaddemillon= $unidad.' millón ' ;};    };

  //DECENA DE MILLON------------------------------------------------------------------------------------------------------------  
  if ($longitud==8 || $longitud>8) {  $valor=$caracter[7]; // DECENA
  if ($valor=='1') {$unidad='diez';};     if ($valor=='2') {$unidad='veinte';};   if ($valor=='3') {$unidad='treinta';};
  if ($valor=='4') {$unidad='cuarenta';}; if ($valor=='5') {$unidad='cincuenta';};if ($valor=='6') {$unidad='sesenta';};
  if ($valor=='7') {$unidad='setenta';};  if ($valor=='8') {$unidad='ochenta';};  if ($valor=='9') {$unidad='noventa';};
  if ($valor=='0') {$unidad='';};if($caracter[6]==0){$decenademillon=$unidad.' millones ';}else{$decenademillon=$unidad;};
  if($valor=='1' & $caracter[6]==0){$decenademillon='diez';};         if($valor=='1' & $caracter[6]==1){$decenademillon='once';};
  if($valor=='1' & $caracter[6]==2){$decenademillon='doce';};         if($valor=='1' & $caracter[6]==3){$decenademillon='trece';};
  if($valor=='1' & $caracter[6]==4){$decenademillon='catorce';};      if($valor=='1' & $caracter[6]==5){$decenademillon='quince';};
  if($valor=='1' & $caracter[6]==6){$decenademillon='dieciséis';};    if($valor=='1' & $caracter[6]==7){$decenademillon='diecisiete';};
  if($valor=='1' & $caracter[6]==8){$decenademillon='dieciocho';};    if($valor=='1' & $caracter[6]==9){$decenademillon='diecinueve';};
  if($valor=='2' & $caracter[6]==0){$decenademillon='veinte';};       if($valor=='2' & $caracter[6]==1){$decenademillon='veintiuno';};
  if($valor=='2' & $caracter[6]==2){$decenademillon='veintidos';};    if($valor=='2' & $caracter[6]==3){$decenademillon='veintitres';};
  if($valor=='2' & $caracter[6]==4){$decenademillon='veinticuatro';}; if($valor=='2' & $caracter[6]==5){$decenademillon='veinticinco';};
  if($valor=='2' & $caracter[6]==6){$decenademillon='veintiséis';};   if($valor=='2' & $caracter[6]==7){$decenademillon='veintisiete';};
  if($valor=='2' & $caracter[6]==8){$decenademillon='veintiocho';};   if($valor=='2' & $caracter[6]==9){$decenademillon='veintinueve';};      };

  // CENTENA DE MILLON------------------------------------------------------------------------------------------------------------    
  if ($longitud==9 || $longitud>9) {  $valor=$caracter[8]; // CENTENA
  if ($valor=='1') {$unidad='cien';};         if ($valor=='2') {$unidad='doscientos';};   if ($valor=='3') {$unidad='trescientos';};
  if ($valor=='4') {$unidad='cuatrocientos';};if ($valor=='5') {$unidad='quinientos';};   if ($valor=='6') {$unidad='seiscientos';};
  if ($valor=='7') {$unidad='setecientos';};  if ($valor=='8') {$unidad='ochocientos';};  if ($valor=='9') {$unidad='novecientos';};
  if ($valor=='0') {$unidad='';};if($caracter[6]==0 & $caracter[7]==0 ){$centenademillon=$unidad.' millones ';}else{$centenademillon=$unidad;}; 
  if ($valor=='1') {  if (!$caracter[6]==0 || !$caracter[7]==0) { $centenademillon='ciento';} };      };

  $montol="$centenademillon $decenademillon $unidaddemillon $centenademil $decenademil $unidaddemil $centena $decena $uni";

  return($montol);

};
function letras ($num) { 
  $unidad = ['un','dos','tres','cuatro','cinco','seis','siete','ocho','nueve','diez','once','doce', 'trece','catorce','quince']; 
  $decena = ['dieci','veinti','treinta','cuarenta','cincuenta','sesenta','setenta','ochenta','noventa']; 
  $centena = ['ciento','doscientos','trescientos','cuatrocientos','quinientos','seiscientos','setecientos','ochocientos','novecientos']; 
  $linea = ""; 
  $cen = (int) ($num / 100); 
  $doble = $num - ($cen*100); 
  $dec = (int)($num / 10) - ($cen*10); 
  $uni = $num - ($dec*10) - ($cen*100); 
  if ($cen > 0) $linea = $centena[$cen-1].' '; 
  if ($doble>0): 
    if ($doble == 20) $linea .= " veinte"; 
    else{ 
      if ($doble < 16 ) $linea .= $unidad[$doble-1]; 
      else{ 
        $linea .=' '. $decena[$dec-1]; 
        if ($dec>2 and $uni<>0) $linea .=' y '; 
        if ($uni>0) $linea.=$unidad[$uni-1]; 
      } 
    } 
  endif; 
  return $linea; 
} 

function montolnew($monton){
  $cadena=(string)$monton; //  17750000 => 
  $c = preg_split('//', $cadena, -1, PREG_SPLIT_NO_EMPTY); // 1 7 7 5 0 0 0
  $caracter = array_reverse($c);  
  $longitud = strlen($cadena);  // 0 0 0 5 7 7 1 LONGITUD = 7

  /* array CARACTER
  $CARACTER[0] = 0
  $CARACTER[1] = 0
  $CARACTER[2] = 0
  $CARACTER[3] = 5
  $CARACTER[4] = 7
  $CARACTER[5] = 7
  $CARACTER[6] = 1
  */
  $a = ['uni','decena','centena','unidaddemil','decenademil','centenademil',
  'unidaddemillon','decenademillon','centenademillon'];
  foreach ($a as $v) $$v = '';
  $n = ['0','1','2','3','4','5','6','7','8','9'];
  $l = ['','un','dos','tres','cuatro','cinco','seis','siete','ocho','nueve'];
  //UNIDAD ------------------------------------------------------------------------------------------------------------   
  $v = $caracter[0];
  for ($i=0; $i < 10 ; $i++){
    if( $v==$i ) $unidad = $l[$i];
  }
  $uni=$unidad; 

  if ($longitud>=2){
    if($caracter[1]==1 || $caracter[1]==2) 
      $uni='';
    if(!$caracter[1]==0 & !$caracter[0]==0 & !$caracter[1]==1 & !$caracter[1]==2)
      $uni=' y '. $unidad;
  };
  //DECENA ------------------------------------------------------------------------------------------------------------   
  if ($longitud==2 || $longitud>2) {  $valor=$caracter[1]; // DECENA
  if ($valor=='1') {$unidad='diez';};     if ($valor=='2') {$unidad='veinte';};   if ($valor=='3') {$unidad='treinta';};
  if ($valor=='4') {$unidad='cuarenta';}; if ($valor=='5') {$unidad='cincuenta';};if ($valor=='6') {$unidad='sesenta';};
  if ($valor=='7') {$unidad='setenta';};  if ($valor=='8') {$unidad='ochenta';};  if ($valor=='9') {$unidad='noventa';};
  if ($valor=='0') {$unidad='';};$decena=$unidad; 
  if($valor=='1' & $caracter[0]==0){$decena='diez';};         if($valor=='1' & $caracter[0]==1){$decena='once';};
  if($valor=='1' & $caracter[0]==2){$decena='doce';};         if($valor=='1' & $caracter[0]==3){$decena='trece';};
  if($valor=='1' & $caracter[0]==4){$decena='catorce';};      if($valor=='1' & $caracter[0]==5){$decena='quince';};
  if($valor=='1' & $caracter[0]==6){$decena='dieciséis';};    if($valor=='1' & $caracter[0]==7){$decena='diecisiete';};
  if($valor=='1' & $caracter[0]==8){$decena='dieciocho';};    if($valor=='1' & $caracter[0]==9){$decena='diecinueve';};
  if($valor=='2' & $caracter[0]==0){$decena='veinte';};       if($valor=='2' & $caracter[0]==1){$decena='veintiuno';};
  if($valor=='2' & $caracter[0]==2){$decena='veintidos';};    if($valor=='2' & $caracter[0]==3){$decena='veintitres';};
  if($valor=='2' & $caracter[0]==4){$decena='veinticuatro';}; if($valor=='2' & $caracter[0]==5){$decena='veinticinco';};
  if($valor=='2' & $caracter[0]==6){$decena='veintiséis';};   if($valor=='2' & $caracter[0]==7){$decena='veintisiete';};
  if($valor=='2' & $caracter[0]==8){$decena='veintiocho';};   if($valor=='2' & $caracter[0]==9){$decena='veintinueve';};      };

  // CENTENA ------------------------------------------------------------------------------------------------------------ 
  if ($longitud==3 || $longitud>3) {  $valor=$caracter[2]; // CENTENA
  if ($valor=='1') {$unidad='cien';};         if ($valor=='2') {$unidad='doscientos';};   if ($valor=='3') {$unidad='trescientos';};
  if ($valor=='4') {$unidad='cuatrocientos';};if ($valor=='5') {$unidad='quinientos';};   if ($valor=='6') {$unidad='seiscientos';};
  if ($valor=='7') {$unidad='setecientos';};  if ($valor=='8') {$unidad='ochocientos';};  if ($valor=='9') {$unidad='novecientos';};
  if ($valor=='0') {$unidad='';}; $centena=$unidad; if ($valor=='1') {if (!$caracter[0]==0 || !$caracter[1]==0) { $centena='ciento';} };      };

  //UNIDAD DE MIL------------------------------------------------------------------------------------------------------------ 
  if ($longitud==4 || $longitud>4) {  $valor=$caracter[3]; 
  if ($valor=='1') {$unidad='un';};    if ($valor=='2') {$unidad='dos';};  if ($valor=='3') {$unidad='tres';};
  if ($valor=='4') {$unidad='cuatro';};if ($valor=='5') {$unidad='cinco';};if ($valor=='6') {$unidad='seis';};
  if ($valor=='7') {$unidad='siete';}; if ($valor=='8') {$unidad='ocho';}; if ($valor=='9') {$unidad='nueve';};
  if ($valor=='0') {$unidad='';}; $unidaddemil=$unidad.' mil '; if($valor=='0'){$unidaddemil=$unidad;};
  if ($longitud==5 || $longitud>5)
  {if($caracter[4]==1 || $caracter[4]==2) {$unidaddemil=''.' mil ';}; };
  if ($longitud==5 || $longitud>5)
  {if(!$caracter[4]==0 & !$caracter[4]==1 &!$caracter[4]==2 & !$caracter[3]==0) {$unidaddemil=' y '. $unidad.' mil ';};   };  };

  //DECENA DE MIL------------------------------------------------------------------------------------------------------------ 
  if ($longitud==5 || $longitud>5) {  $valor=$caracter[4]; // DECENA
  if ($valor=='1') {$unidad='diez';};     if ($valor=='2') {$unidad='veinte';};   if ($valor=='3') {$unidad='treinta';};
  if ($valor=='4') {$unidad='cuarenta';}; if ($valor=='5') {$unidad='cincuenta';};if ($valor=='6') {$unidad='sesenta';};
  if ($valor=='7') {$unidad='setenta';};  if ($valor=='8') {$unidad='ochenta';};  if ($valor=='9') {$unidad='noventa';};
  if ($valor=='0') {$unidad='';};if($caracter[3]==0 ){$decenademil=$unidad.' mil ';}else{$decenademil=$unidad;};
  if($caracter[3]==0 & $caracter[4]==0 ){$decenademil=$unidad;}
  if($valor=='1' & $caracter[3]==0){$decenademil='diez';};        if($valor=='1' & $caracter[3]==1){$decenademil='once';};
  if($valor=='1' & $caracter[3]==2){$decenademil='doce';};        if($valor=='1' & $caracter[3]==3){$decenademil='trece';};
  if($valor=='1' & $caracter[3]==4){$decenademil='catorce';};     if($valor=='1' & $caracter[3]==5){$decenademil='quince';};
  if($valor=='1' & $caracter[3]==6){$decenademil='dieciséis';};   if($valor=='1' & $caracter[3]==7){$decenademil='diecisiete';};
  if($valor=='1' & $caracter[3]==8){$decenademil='dieciocho';};   if($valor=='1' & $caracter[3]==9){$decenademil='diecinueve';};
  if($valor=='2' & $caracter[3]==0){$decenademil='veinte';};      if($valor=='2' & $caracter[3]==1){$decenademil='veintiuno';};
  if($valor=='2' & $caracter[3]==2){$decenademil='veintidos';};   if($valor=='2' & $caracter[3]==3){$decenademil='veintitres';};
  if($valor=='2' & $caracter[3]==4){$decenademil='veinticuatro';};if($valor=='2' & $caracter[3]==5){$decenademil='veinticinco';};
  if($valor=='2' & $caracter[3]==6){$decenademil='veintiséis';};  if($valor=='2' & $caracter[3]==7){$decenademil='veintisiete';};
  if($valor=='2' & $caracter[3]==8){$decenademil='veintiocho';};  if($valor=='2' & $caracter[3]==9){$decenademil='veintinueve';};     };

  // CENTENA DE MIL------------------------------------------------------------------------------------------------------------   
  if ($longitud==6 || $longitud>6) {  $valor=$caracter[5]; // CENTENA
  if ($valor=='1') {$unidad='cien';};         if ($valor=='2') {$unidad='doscientos';};   if ($valor=='3') {$unidad='trescientos';};
  if ($valor=='4') {$unidad='cuatrocientos';};if ($valor=='5') {$unidad='quinientos';};   if ($valor=='6') {$unidad='seiscientos';};
  if ($valor=='7') {$unidad='setecientos';};  if ($valor=='8') {$unidad='ochocientos';};  if ($valor=='9') {$unidad='novecientos';};
  if ($valor=='0') {$unidad='';};if($caracter[3]==0 & $caracter[4]==0 ){$centenademil=$unidad.' mil ';}else{$centenademil=$unidad;}; 
  if ($valor=='1') {  if (!$caracter[3]==0 || !$caracter[4]==0) { $centenademil='ciento';} }; 
  if ($caracter[3]==0 & $caracter[4]==0 & $caracter[5]==0) {  $centenademil='';} };      

  //UNIDAD DE MILLON ------------------------------------------------------------------------------------------------------------ 
  if ($longitud==7 || $longitud>7) {  $valor=$caracter[6]; 
  if ($valor=='1') {$unidad='un';};    if ($valor=='2') {$unidad='dos';};  if ($valor=='3') {$unidad='tres';};
  if ($valor=='4') {$unidad='cuatro';};if ($valor=='5') {$unidad='cinco';};if ($valor=='6') {$unidad='seis';};
  if ($valor=='7') {$unidad='siete';}; if ($valor=='8') {$unidad='ocho';}; if ($valor=='9') {$unidad='nueve';};
  if ($valor=='0') {$unidad='';}; $unidaddemillon=$unidad.' millones '; 
  if ($longitud==8 || $longitud>8){if($caracter[7]==1 || $caracter[7]==2) {$unidaddemillon=''.' millones ';}; };
  if ($longitud==8 || $longitud>8){if(!$caracter[7]==0 & !$caracter[7]==1 &!$caracter[7]==2 & !$caracter[6]==0) {$unidaddemillon=' y '. $unidad.' millones ';};   };
  if ($longitud==7 & $caracter[6]==1 ){$unidaddemillon= $unidad.' millón ' ;};    };

  //DECENA DE MILLON------------------------------------------------------------------------------------------------------------  
  if ($longitud==8 || $longitud>8) {  $valor=$caracter[7]; // DECENA
  if ($valor=='1') {$unidad='diez';};     if ($valor=='2') {$unidad='veinte';};   if ($valor=='3') {$unidad='treinta';};
  if ($valor=='4') {$unidad='cuarenta';}; if ($valor=='5') {$unidad='cincuenta';};if ($valor=='6') {$unidad='sesenta';};
  if ($valor=='7') {$unidad='setenta';};  if ($valor=='8') {$unidad='ochenta';};  if ($valor=='9') {$unidad='noventa';};
  if ($valor=='0') {$unidad='';};if($caracter[6]==0){$decenademillon=$unidad.' millones ';}else{$decenademillon=$unidad;};
  if($valor=='1' & $caracter[6]==0){$decenademillon='diez';};         if($valor=='1' & $caracter[6]==1){$decenademillon='once';};
  if($valor=='1' & $caracter[6]==2){$decenademillon='doce';};         if($valor=='1' & $caracter[6]==3){$decenademillon='trece';};
  if($valor=='1' & $caracter[6]==4){$decenademillon='catorce';};      if($valor=='1' & $caracter[6]==5){$decenademillon='quince';};
  if($valor=='1' & $caracter[6]==6){$decenademillon='dieciséis';};    if($valor=='1' & $caracter[6]==7){$decenademillon='diecisiete';};
  if($valor=='1' & $caracter[6]==8){$decenademillon='dieciocho';};    if($valor=='1' & $caracter[6]==9){$decenademillon='diecinueve';};
  if($valor=='2' & $caracter[6]==0){$decenademillon='veinte';};       if($valor=='2' & $caracter[6]==1){$decenademillon='veintiuno';};
  if($valor=='2' & $caracter[6]==2){$decenademillon='veintidos';};    if($valor=='2' & $caracter[6]==3){$decenademillon='veintitres';};
  if($valor=='2' & $caracter[6]==4){$decenademillon='veinticuatro';}; if($valor=='2' & $caracter[6]==5){$decenademillon='veinticinco';};
  if($valor=='2' & $caracter[6]==6){$decenademillon='veintiséis';};   if($valor=='2' & $caracter[6]==7){$decenademillon='veintisiete';};
  if($valor=='2' & $caracter[6]==8){$decenademillon='veintiocho';};   if($valor=='2' & $caracter[6]==9){$decenademillon='veintinueve';};      };

  // CENTENA DE MILLON------------------------------------------------------------------------------------------------------------    
  if ($longitud==9 || $longitud>9) {  $valor=$caracter[8]; // CENTENA
  if ($valor=='1') {$unidad='cien';};         if ($valor=='2') {$unidad='doscientos';};   if ($valor=='3') {$unidad='trescientos';};
  if ($valor=='4') {$unidad='cuatrocientos';};if ($valor=='5') {$unidad='quinientos';};   if ($valor=='6') {$unidad='seiscientos';};
  if ($valor=='7') {$unidad='setecientos';};  if ($valor=='8') {$unidad='ochocientos';};  if ($valor=='9') {$unidad='novecientos';};
  if ($valor=='0') {$unidad='';};if($caracter[6]==0 & $caracter[7]==0 ){$centenademillon=$unidad.' millones ';}else{$centenademillon=$unidad;}; 
  if ($valor=='1') {  if (!$caracter[6]==0 || !$caracter[7]==0) { $centenademillon='ciento';} };      };

  $montol="$centenademillon $decenademillon $unidaddemillon $centenademil $decenademil $unidaddemil $centena $decena $uni";

  return($montol);
};

  function ocrwebservice($file){

        /*
        
           Sample project for OCRWebService.com (REST API).
           Extract text from scanned images and convert into editable formats.
           Please create new account with ocrwebservice.com via http://www.ocrwebservice.com/account/signup and get license code

        */

        // Provide your user name and license code
        // $license_code = 'E6EF64AE-C7F2-4822-8E0B-C650EFB383EC';
        // $username =   'BUPOCENOBALAG'; //'bupocenobalag'; 
        // $vecimiento =  '01/11/2018';

           // alcidesmorelwachi@gmail.com
           // alci2018$

        $license_code = 'AF0FBEF8-26B0-4F05-B743-0266178EAFBD';
        $username =   'MARCELOCLOSS'; //'bupocenobalag'; 
        $vecimiento =  '01/08/2019';



        /*

           You should specify OCR settings. See full description http://www.ocrwebservice.com/service/restguide
         
           Input parameters:
         
     [language]     - Specifies the recognition language. 
            This parameter can contain several language names separated with commas. 
                            For example "language=english,german,spanish".
          Optional parameter. By default:english
        
     [pagerange]    - Enter page numbers and/or page ranges separated by commas. 
          For example "pagerange=1,3,5-12" or "pagerange=allpages".
                            Optional parameter. By default:allpages
         
           [tobw]   - Convert image to black and white (recommend for color image and photo). 
          For example "tobw=false"
                            Optional parameter. By default:false
         
           [zone]         - Specifies the region on the image for zonal OCR. 
          The coordinates in pixels relative to the left top corner in the following format: top:left:height:width. 
          This parameter can contain several zones separated with commas. 
                For example "zone=0:0:100:100,50:50:50:50"
                            Optional parameter.
          
           [outputformat] - Specifies the output file format.
                            Can be specified up to two output formats, separated with commas.
          For example "outputformat=pdf,txt"
                            Optional parameter. By default:doc

           [gettext]    - Specifies that extracted text will be returned.
          For example "tobw=true"
                            Optional parameter. By default:false
        
           [description]  - Specifies your task description. Will be returned in response.
                            Optional parameter. 


     !!!!  For getting result you must specify "gettext" or "outputformat" !!!!  

  */


        // Build your OCR:

        // Extraction text with English language
        $url = 'http://www.ocrwebservice.com/restservices/processDocument?gettext=true&language=spanish';

        // Extraction text with English and german language using zonal OCR
        // $url = 'http://www.ocrwebservice.com/restservices/processDocument?language=english,german&zone=0:0:600:400,500:1000:150:400';

        // Convert first 5 pages of multipage document into doc and txt
        // $url = 'http://www.ocrwebservice.com/restservices/processDocument?language=english&pagerange=1-5&outputformat=doc,txt';
      

        // Full path to uploaded document
        // $filePath = 'C:\Users\Cristian\Downloads\san_jose_arroyos.jpg';
        $filePath = $file;
  
        $fp = fopen($filePath, 'r');
        $session = curl_init();

        curl_setopt($session, CURLOPT_URL, $url);
        curl_setopt($session, CURLOPT_USERPWD, "$username:$license_code");

        curl_setopt($session, CURLOPT_UPLOAD, true);
        curl_setopt($session, CURLOPT_CUSTOMREQUEST, 'POST');
        curl_setopt($session, CURLOPT_RETURNTRANSFER, 1);
        curl_setopt($session, CURLOPT_TIMEOUT, 200);
        curl_setopt($session, CURLOPT_HEADER, false);


        // For SSL using
        //curl_setopt($session, CURLOPT_SSL_VERIFYPEER, true);

        // Specify Response format to JSON or XML (application/json or application/xml)
        curl_setopt($session, CURLOPT_HTTPHEADER, array('Content-Type: application/json'));
 
        curl_setopt($session, CURLOPT_INFILE, $fp);
        curl_setopt($session, CURLOPT_INFILESIZE, filesize($filePath));

        $result = curl_exec($session);

    $httpCode = curl_getinfo($session, CURLINFO_HTTP_CODE);
        curl_close($session);
        fclose($fp);
  
        if($httpCode == 401) 
    {
           // Please provide valid username and license code
           die('Unauthorized request');
        }

        // Output response
    $data = json_decode($result);

        if($httpCode != 200) 
    {
     // OCR error
           die($data->ErrorMessage);
        }

        // Task description
  // echo 'TaskDescription:'.$data->TaskDescription."\r\n";

        // Available pages 
  // echo 'AvailablePages:'.$data->AvailablePages."\r\n";

        // Extracted text
         return $data->OCRText[0][0];

        // For zonal OCR: OCRText[z][p]    z - zone, p - pages

        // Get First zone from each page 
        //echo 'OCRText[0][0]='.$data->OCRText[0][0]."\r\n";
        //echo 'OCRText[0][1]='.$data->OCRText[0][1]."\r\n";


        // Get second zone from each page
        //echo 'OCRText[1][0]='.$data->OCRText[1][0]."\r\n";
        //echo 'OCRText[1][1]='.$data->OCRText[1][1]."\r\n";


        // Download output file (if outputformat was specified)

        //$url = $data->OutputFileUrl;   
        //$content = file_get_contents($url);
        //file_put_contents('converted_document.doc', $content);

        // End recognition

  }



