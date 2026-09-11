<?php

function setear_oficio($lista){
	
	foreach($lista as $key => $value) $$key = $value;
	
	$panal = '';
	if( isset($id_oficios_panal) ){
		$panal = '_panal';
		$id_oficios = $id_oficios_panal;		
	}
	// PDF Y JPG
// 	$file_qr     = FCPATH.'content/files/oficios/file_qr/'.$id_oficios.'.pdf';
// 	$file_oficio = FCPATH.'content/files/oficios/file_foto_oficio/web-'.$id_oficios.'.jpg';

// 	$url = $pdfAbsolutePath.'['.$i.']'; // se usa 0 para la primera página
// 	$image = new Imagick();
// 	$image->setResolution(300,300);
// 	$image->readImage($url);
// 	$image->setImageFormat("jpg"); 
// 	$image->setImageCompression(imagick::COMPRESSION_JPEG); 
// 	$image->setCompressionQuality(100);; 
// 	$image->writeImage(FCPATH.'content/grupo2jpgc/'.$credito_nro.'/'.($i+1).'-'.rand().'.jpg'); 
	
	$file = URL.'content/files/oficios'.$panal.'/file_foto_oficio/web-'.$id_oficios.'.jpg';
	$file2 = FCPATH.'content/files/oficios'.$panal.'/file_foto_oficio/web-'.$id_oficios.'.jpg';
// 	if( !file_exists($file) ) return;
// 	if( !file_exists($file2) ) return;
	
  $url  = 'https://api.ocr.space/parse/imageurl?apikey=481c278b0488957&language=spa&url='.$file;
	// 	if( file_get_contents($url) ){
	// 	  $re   = json_decode(file_get_contents($url)); 
	// 	}else{
	// 		return;
	// 	}
	$re   = json_decode(file_get_contents($url));
	$ocr = '';
	if( isset($re->ParsedResults[0]->ParsedText) ){
		$ocr  = $re->ParsedResults[0]->ParsedText;
		$ocr  = preg_replace("[\n|\r|\n\r]", " ", $ocr);
		$ocr  = str_replace("'","",$ocr);
		$ocr = str_replace('  ',' ',$ocr);
		$ocr = str_replace('"','',$ocr);
	}
  // mejoras generales
	$ocr = str_ireplace(' BO ',' Bº ',$ocr);
	
  $imagen = getimagesize($file);    //Sacamos la información
  $ancho  = $imagen[0];              //Ancho
  $alto   = $imagen[1];             // Alto

  $tipo_res = 1;
  // PRIMERA PROVIDENCIA
  if( stristr($ocr,'A mérito') OR stristr($ocr,'A merito') OR stristr($ocr,'reconócese') OR stristr($ocr,'reconocese')  )
    $tipo_res = 2;
  // A.I. APER
  if( stristr($ocr,'HACER EFECTIVO') OR stristr($ocr,'intimación de pago') OR stristr($ocr,'el apercibimiento') )
    $tipo_res = 3;
  // CITACION
  if( stristr($ocr,'cinco días') OR stristr($ocr,'cinco dias') OR stristr($ocr,'oponga')  OR stristr($ocr,'excepciones')  )
    $tipo_res = 4;
  // S.D.
  if( stristr($ocr,'S.D.') OR stristr($ocr,'S.D') OR stristr($ocr,'LLEVAR')  OR stristr($ocr,'ADELANTE')  )
    $tipo_res = 5;
  // LIQUIDACION
  if( stristr($ocr,'proyecto') OR stristr($ocr,'de la liqui')  )
    $tipo_res = 6;

  # CARATULA
	$caratulados = ''; // 130
	if( stristr($ocr, 'caratulados') ){
		$pos = strpos($ocr,'caratulados');
		$caratulados = substr($ocr,$pos+11,200);
		$caratulados = str_ireplace('"','',$caratulados);
		$pos = stripos($caratulados,'EJECUTIV');
		$caratulados = substr($caratulados,0,$pos+9);
		$caratulados = str_replace(': ','',$caratulados);
		$caratulados = str_replace(':','',$caratulados);
		$caratulados = str_ireplace(' Cl ',' C/ ',$caratulados);
		$caratulados = str_ireplace(' C1 ',' C/ ',$caratulados);
		$caratulados = str_ireplace(' C! ',' C/ ',$caratulados);
		$caratulados = str_ireplace(' CI ',' C/ ',$caratulados);
		$caratulados = str_ireplace(' S1 ',' S/ ',$caratulados);
		$caratulados = str_ireplace(' Sl ',' S/ ',$caratulados);
		$caratulados = str_ireplace(' SI ',' S/ ',$caratulados);
  }
	// BUSCAMOS LA CIUDAD
	$of =& get_instance();
	$ciudades = $of -> db -> query("SELECT * FROM ciudad")->result();
	$ciudad_id = 251;
	$acapite = substr($ocr,0,150);
	$acapite = str_ireplace('LA ENCAR','',$acapite);
	echo $acapite;
	foreach($ciudades as $value):
		$namec1 = $value->name_ciudad;
		$namec2 = str_ireplace(['á','é','í','ó','ú'],['a','e','i','o','u'],$namec1);
		if(  stristr($acapite, $namec1) or stristr($acapite, $namec2) ){
			if( $value->id_ciudad != 10 ){
				$ciudad_id = $value->id_ciudad;
				$ciudad    = $value->name_ciudad;
			}
		}
	endforeach;
	
	# DICCIONARIO
	$diccionario = $of -> db -> query("SELECT * FROM diccionario")->result();
	
  # DOMICILIO
  $domi = ''; // 130
	if( stristr($ocr, 'domicili') ){
		$pos = strpos($ocr,'domicili');
		$ini = $pos+8;
		$domi = substr($ocr,$ini,130);
		// mejoras al comienzo
		$domi = str_ireplace(' NO ',' Nº ',$domi);
		$domi = str_ireplace('domiciliado en ','',$domi);
		$domi = str_ireplace('omiciliado en ','',$domi);
		$domi = str_ireplace('miciliado en ','',$domi);
		$domi = str_ireplace('iciliado en ','',$domi);
		$domi = str_ireplace('ciliado en ','',$domi);
		$domi = str_ireplace('iliado en ','',$domi);
		$domi = str_ireplace('liado en ','',$domi);
		$domi = str_ireplace('iado en ','',$domi);
		$domi = str_ireplace('ado en ','',$domi);
		$domi = str_ireplace('do en ','',$domi);
		$domi = str_ireplace('domiciliada en ','',$domi);
		$domi = str_ireplace('omiciliada en ','',$domi);
		$domi = str_ireplace('miciliada en ','',$domi);
		$domi = str_ireplace('iciliada en ','',$domi);
		$domi = str_ireplace('ciliada en ','',$domi);
		$domi = str_ireplace('iliada en ','',$domi);
		$domi = str_ireplace('liada en ','',$domi);
		$domi = str_ireplace('iada en ','',$domi);
		$domi = str_ireplace('ada en ','',$domi);
		$domi = str_ireplace('do en ','',$domi);
		$domi = str_ireplace('do en ','',$domi);
		$domi = str_ireplace('ado/a en ','',$domi);
		
		// mejoras en domicilio
		$aux = '';
		$arr = [
			'de la prov',
			'de la S.',
			'del A.', 
			'ciudad', 
			'ciudad de',
			'de '.$ciudad,
			'de la ciudad',
			'de la localidad',
			'de dicha locali',
			'de esa jurisdicc',
			'de dicha jurisdicc'
		];
		$i = 0;
		foreach($arr as $value):
			$pos = stripos($domi, $value);
			if( $pos !== false ){
				$aux = substr($domi, 0, $pos );
			}
		endforeach;
		$domi = $aux;
		
		// mejoras al final de domicilio
		$domi = trim($domi);
		if(substr($domi, -1, 1) == ',')
			$domi = substr($domi,0,-1);
  }

  # DEMANDADO
		$dem = ''; // 130
		if( stristr($ocr, 'demandad') ){
			$pos = strpos($ocr,'demandad');
			$ini = $pos+10;
			$dem = substr($ocr,$ini,50);
		}
		if( stristr($ocr, 'notificar') ){
			$pos = strpos($ocr,'notificar');
			$ini = $pos+10;
			$dem = substr($ocr,$ini,50);
		}

		// mejoras en demandado
		if( stristr($dem, ' con ') ){
			$aux = explode(' con ',$dem);
			$dem = $aux[0];
		}
		// mejoras al inicio de demandado
		if( substr($dem,0,2) == 'a ')
			$dem = substr($dem,2);
			
		// mejoras al final de demandado
		$dem = trim($dem);
		if(substr($dem, -1, 1) == ',')
			$dem = substr($dem,0,-1);
		// stristr en demandado
		$dem = str_ireplace('la parte demandada ', '', $dem);
		$dem = str_ireplace(', domic', '', $dem);
		$dem = str_ireplace(', domi', '', $dem);
		$dem = str_ireplace(', dom', '', $dem);
		$dem = str_ireplace('Señor ', '', $dem);
		$dem = str_ireplace('Señora ', '', $dem);
		$dem = str_ireplace('Sr./Sra. ', '', $dem);
		$dem = str_ireplace('Sr. ', '', $dem);
		$dem = str_ireplace('Sra. ', '', $dem);
		$dem = str_ireplace('la demandada ', '', $dem);
		$dem = str_ireplace('o real en ', '', $dem);
		$dem = str_ireplace('la parte demandada, ', '', $dem);
		$dem = str_ireplace('los demandados: ', '', $dem);
		$dem = str_ireplace('los demandados:', '', $dem);
		$dem = str_ireplace('los demandad ', '', $dem);
		$dem = str_ireplace('los demand os: ', '', $dem);

  # PROVIDENCIA
		$providencia = ''; // 130
		if( stristr($ocr, 'fecha') ){
			$pos = strpos($ocr,'fecha');
			$providencia = substr($ocr,$pos-20);
		}
		if( stristr($ocr, 'providencia') ){
			$pos = strpos($ocr,'providencia');
			$providencia = substr($ocr,$pos-14);
		}
		// mejoras en providencia
		$aux = '';
		$arr = [
			'SALÚDALE MUY ATENTAMENTE',
			'diligenciado que',
			'Una vez diligenciado',
			'cumplida la',
			'sin otro particular'
		];
		$i = 0;
		foreach($arr as $value):
			$pos = stripos($providencia, $value);
			if( $pos !== false ){
				$aux = substr($providencia, 0, $pos );
				$providencia = $aux;
				continue;
			}
		endforeach;
		// mejoras con el diccionario
		foreach($diccionario as $value){
			$providencia = str_replace($value->buscar,$value->reemplazar,$providencia);
		}
		
	# JUZGADO
		$aux = explode('fecha',$ocr);
		$texto = $ocr;
		if(count($aux)>1)
			$texto = $aux[0];
		$eljuezde = ''; // 130
		if( stristr($texto, 'EL JUEZ') ){
			$pos = strpos($texto,'EL JUEZ');
			$eljuezde = substr($texto,$pos+8,100);
		}
		if( stristr($texto, 'EZA DE') ){
			$pos = strpos($texto,'EZA DE');
			$eljuezde = substr($texto,$pos+7,100);
		}
		if( stristr($texto, 'ACTUARI') ){
			$pos = strpos($texto,'ACTUARI');
			$eljuezde = substr($texto,$pos+21,100);
		}
		// mejoras en el juzgado
		$eljuezde = str_ireplace('JUZGADO DE ','',$eljuezde);
		$eljuezde = str_ireplace('DE PRIMERA','PRIMERA',$eljuezde);

	if ( !isset($ciudad_id) ) $ciudad_id = 1;
	if ( !isset($abogados_id) ) $abogados_id = 1;
	if ( !isset($tipo_res) ) $tipo_res = '';
	if ( !isset($dem) ) $dem = '';
	if ( !isset($caratulados) ) $caratulados = '';
	if ( !isset($eljuezde) ) $eljuezde = '';
	if ( !isset($providencia) ) $providencia = '';
	if ( !isset($domi) ) $domi = '';
	if ( !isset($ocru) ) $ocru = '';

  // ACTUALIZAR
  $valores = [
    'id_oficios'.$panal => $id_oficios,
   'ciudad_id' => $ciudad_id,
   'abogados_id' => $abogados_id,
    'oficio_tipo_res_id' => $tipo_res,
    'demandado' => $dem,
    'caratula' => $caratulados,
    'el_juzgado_de' => $eljuezde,
    'ha_dictado' => $providencia,
    'domicilio' => $domi,
    'ocr' => $ocr   
  ];
  return $valores;
	
	
}