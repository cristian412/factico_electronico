<?php

function ocr_space($file){
	$ocr = 'vacio';
	try {
		$url  = 'https://api.ocr.space/parse/imageurl?apikey=481c278b0488957&OCREngine=5&language=spa&url='.$file;
		// IsErroredOnProcessing
		if( $re = file_get_contents($url) ){
		$re   = json_decode($re);
		if( !isset($re->ParsedResults[0]->ParsedText) )
			return;
		$ocr  = $re->ParsedResults[0]->ParsedText;
		$ocr  = preg_replace("[\n|\r|\n\r]", " ", $ocr);
		$ocr  = str_replace("'","",$ocr);
		$ocr = str_replace('  ',' ',$ocr);
		$ocr = str_replace('"','',$ocr);
		}
		$ocr = str_replace('.','',$ocr);
	} catch (SystemException $e) {
			return;
	}	
	return $ocr;
}
function obtener_montos($texto){
	$texto = substr($texto,0,-100);
	$var = preg_replace('/[^0-9 ]/', '', $texto);
	$array = explode(' ', $var);
	$resultado = [];
	for($i=0;$i<count($array);$i++){
		$v = $array[$i];
		$int = intval($v);
		if($v!='' and $v[0]!='0' and $int>10000 and $int<1000000)
			$resultado[] = $int;
	}
	$re = array_unique($resultado);
	rsort($re);
	return $re;
}
function extraer($string,$buscar,$largor){
	$posicion = stripos($string,$buscar);
	return substr($string,$posicion,$largor);
} 
function entero($string){
	return preg_replace('/[^0-9]/', '', $string);
}
function entero_guion($string){
	$valor = preg_replace('/[^0-9-]/', '', $string);
	$valor = str_replace(' ','-',$valor);
	if( strlen($valor) == 14 and $valor[3] == '-' and substr_count($valor, '-')==1){
		$valor = substr($valor,0,7).'-'.substr($valor,7,13);
	}
	return preg_replace('/[^0-9-]/', '', $valor);
}
function setear_comprobante($id,$texto){
	$ci = get_instance();
	$a = $ci -> Request_model -> item('comprobantes', $id);
	foreach($a as $key => $value) $$key = $value;
	$cliente = $ci -> Request_model -> item('clientes', $clientes_id);
	$cliente_ruc = $cliente['ruc'];
	$cliente_razon_social = $cliente['razon_social'];
		
	// ------ EXTREAR RUC
	$ruc = $razon_social = '';
	if( $cod_tipo_registros_id == 1 or $cod_tipo_registros_id == 3 ){
		$ruc = $cliente_ruc;
		$razon_social = $cliente_razon_social;
	}else{
		$ruc = extraer($texto,'RUC',15);
		$ruc = entero($ruc);
		$ruc = substr($ruc,0,-1);
		$re = $ci -> Request_model -> item("ruc", "ruc='{$ruc}'");
		if( !empty($re) )
			$razon_social = $re['nombre'];
	}

	// ------ EXTREAR COM_CATEGORIA_ID
	$com_categoria_id = 11;
	if( !empty($ruc) ){
		$q = "select com_categoria_id, com_medio_generacion_id from comprobantes where identificador='{$ruc}' 
		and com_categoria_id!=11 order by id_comprobantes desc limit 1";
		$re = $ci -> Request_model -> peticion($q);
		if( count($re) == 1 ){
			$com_categoria_id = $re[0]['com_categoria_id'];
			$com_medio_generacion_id = $re[0]['com_medio_generacion_id'];
		}
	}
  
		// ------ EXTREAR com_medio_generacion_id
	$com_categoria_id = 11;
	if( !empty($ruc) ){
		$q = "select com_categoria_id from comprobantes where identificador='{$ruc}' 
		and com_categoria_id!=11 order by id_comprobantes desc limit 1";
		$re = $ci -> Request_model -> peticion($q);
		if( count($re) == 1 ){
			$com_categoria_id = $re[0]['com_categoria_id'];
		}
	}
	// ------ EXTREAR TIMBRADO
	$timbrado = extraer($texto,'TIMBRADO',25);
	$timbrado = entero($timbrado);
	// ------ EXTREAR FACTURA NRO
	$factura_nro = '';
	for($i=0;$i<150;$i++){
		$sucursal = '';
		if( $i<150 ) $sucursal = $i;
		if( $i<100 ) $sucursal = '0'.$i;
		if( $i<10 )  $sucursal = '00'.$i;
		if( stripos($texto,$sucursal.'-0') ){
			$posicion = stripos($texto,$sucursal.'-0');
			$factura_nro = substr($texto,$posicion,15);
		}
	}
	$factura_nro = entero_guion($factura_nro);
	// ------ EXTREAR FECHA DE EMISION
	$b = explode('/',$fecha_emision);
	$fecha = $b[2].'-'.$b[1].'-'.$b[0];
	$periodo_ano = substr($fecha,0,4);
	$periodo_mes =  substr($fecha,5,2);
	$fecha_res = '';
	$fecha_a = 'fecha_a vacio'; 
	$periodo_mes_ano = $periodo_mes.'/'.$periodo_ano;
	if( stripos($texto,$periodo_mes_ano  ) ){
		for($i=1;$i<=31;$i++){
			if( stripos($texto, $i.'/'.$periodo_mes_ano) ){
				$dia = ($i<10)? '0'.$i: $i;
				$fecha = $periodo_ano.'-'.$periodo_mes.'-'.$dia;
			}
		}
	}
	// ------ OBTENER MONTOS
	$montos = obtener_montos($texto);
	$g10 = $g5 = '';
	if( count($montos) >= 1 ){
		$g10 = $montos[0];
	}

	// ------ ESTADO
	$com_estado_id = 1;
	$re = extraer($texto,'KUDE',4);
	if( $re == 'KUDE' ){
		$com_estado_id = 8;
	}
	// ACTUALIZAR
	$valores = [
		'id_comprobantes' => $id,
		'users_id' => 1,
		'identificador' => $ruc,
		'timbrado' => $timbrado,
		'comprobante' => $factura_nro,
		'fecha_emision' => $fecha,
		'gravado_10' => $g10,
		'com_categoria_id' => $com_categoria_id,
		'com_medio_generacion_id' => $com_medio_generacion_id,
		'com_estado_id' => $com_estado_id,
		'razon_social' => $razon_social
	];
	return $valores;
	
	
}