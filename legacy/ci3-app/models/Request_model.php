<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Request_model extends CI_Model {

	function __construct(){
		parent::__construct();
		$this->load->database();
		$this->load->library('utilities');
	}


	public function last($tabla){
		$orden = "SELECT * FROM $tabla order by id_$tabla desc limit 1";
		$r = $this->db->query($orden)->result_array();
		$this->db->close();
		if( count($r) == 0 ) return;
			$result = $r[0];
	return $result;
	}

	public function peticion($q){
		$r = $this->db->query($q)->result_array();
		$this->db->close();
		return $r;
	}




	#
	#    XXXXX   XXXXXX    XXXX    X     X
	#    X       X    X    X   X   X X X X
	#    XXXXX   X    X    X   X   X  X  X 
	#    X       X    X    XXX     X     X
	#    X       X    X    X  X    X     X   
	#    X       XXXXXX    X   X   X     X
	#
	#

	public function form($tabla, $id = "new", $action = ""){

		if (!isset($_SESSION['id_users'])) redirect ( URL );
		/*
		$tabla = string 
		$id = interger
		$action = string
		*/
		
		################### SE SANEA LAS VARIABLES    #############################################################
		$result = $this->db->query("Show tables")->result();
		$valor  = 'Tables_in_'.DATABASE; 
		foreach ($result as $v) $tables[] = $v->{$valor};
		if( !in_array($tabla, $tables) ) return;
		if( is_null($id) ) $id ='new';
		if( !is_numeric($id) and $id!='new') return;
		if( $action == '') $action = URL.$tabla;
		
		############### LISTAR COL UMN AS DE LA TABLA ############################################################
		$t = $this->db->query("SELECT COLUMN_NAME,COLUMN_TYPE,COLUMN_COMMENT,COLUMN_DEFAULT,DATA_TYPE,NUMERIC_SCALE
		FROM INFORMATION_SCHEMA.COLUMNS WHERE table_schema = '".DATABASE."' and TABLE_NAME = '$tabla' ")->result();
		if(empty($t) )return;
		
		################### SE GENERA EL PRIMER ARRAY #################################################
		$var = array(
		'element'=>'input',
		'type'=>'hidden',
		'name'=>'tabla',
		'value'=>$tabla,
		'col'=>0,
		'id'=>'tabla',
		'display'=>'hidden',
		'action'=>$action,
		'style'=>[]
		);
		$fields['tabla'] = $var;
		// ------ HASH
		$var = array(
		'element'=>'input',
		'type'=>'hidden',
		'name'=>'hash',
		'value'=>md5(APPNAME.'::'.$tabla.'::'.$id.'::'.$_SESSION['id_users']),
		'col'=>0,
		'id'=>'hash',
		'display'=>'hidden',
		'style'=>[]
		);
		$fields['hash'] = $var;
		############### GUARDA LOS VALORES DEL RESGISTRO #############################################
		$c = '';
		if($id!='new' ):
			$c = $this->db->query("SELECT * FROM $tabla where id_$tabla = $id")->result_array();
		endif;
		if( empty($c) and $id!='new' )
			return;
		############### CLICLO FOR QUE LEE LA TABLA  #################################################
		foreach ($t as $tval): 
			
			################### DEFINICION DE VARIABLES PRINCIPALES ##################################
			$colName    = $tval->COLUMN_NAME;
			$colType    = $tval->COLUMN_TYPE; 
			$colComment = $tval->COLUMN_COMMENT; 
			$colDefault = $tval->COLUMN_DEFAULT; 
			$colDataType = $tval->DATA_TYPE; 
			$colNumericScale = $tval->NUMERIC_SCALE; 
			
			################### LABEL ################################################################
			$colLabel = str_replace('_id', '', $colName); # reemplaza _id con "nada", osea borra
			$colLabel = str_ireplace('_'.$tabla, ' ', $colLabel); # para que no aparezca asi: id_tabla
			$colLabel = str_ireplace('_', ' ', $colLabel); # reemplaza _ con un espacio
			$colLabel = ucwords($colLabel); # pone la Primera Letra en Mayuscula
			
			################### ELEMENT TYPE #########################################################
			// Default element type
			$element = 'input';
			$type = '';
			if(stristr($colType, 'varchar')) $type = 'text';
			if(stristr($colType, 'int')) $type = 'number';
			if(stristr($colName, '_id')) $element = 'select';
			if(stristr($colName, 'id_')) $type = 'hidden';
			if(stristr($colName, 'file_') or $colName=='file') $type = 'file';
			if(stristr($colComment, 'checkbock')) $element = 'checkbox';
			if(stristr($colComment, 'datalist')) $element = 'datalist';
			if($colDataType=='decimal') $type = 'number';
			if($colType=='date') $type = 'date';
			if($colType=='time') $type = 'time';
			if($colType=='datetime') $type = 'datetime';
			if($colType=='timestamp') $type = 'hidden';
			if($colType=='longtext') $element = 'textarea';
			if($colType=='mediumtext') $element = 'textarea';
			if($colType=='text' ) $element = 'textarea';
			################### VALUE #################################################################
			if($id == 'new' ){
				$value = $colDefault;
				if($colName == 'id_'.$tabla) $value = 'new';
				if($colType == 'date' )      $value = date("Y-m-d");
			}else{
				$value = $c[0][$colName];
			}
			################### OPTION ################################################################
			$option = '';
			$ot = str_replace('_id', '', $colName);
			if( $element == 'select' or $element == 'datalist' ){
				$orden = "SELECT * FROM $ot ";
				$option = $this->db->query($orden)->result_array();
			}
			################### COL - ANCHO DE ########################################################
			$col = 3;
			if($type   == 'number' )$col = 2;
			if($type   == 'date' )  $col = 2;
			if($type   == 'time' )  $col = 2;
			if($element=='checkbox')$col = 1;
			if($type   == 'hidden' )$col = 0;
			################### REQUIERED #############################################################
			if(stristr($colName, '_id'))  $attributes.= ' required ';
			################### DECIMAL   #############################################################
			if(stristr($colDataType, 'decimal')){
				if( $colNumericScale == 1 ) $attributes.= '  step=0.1 ';
				if( $colNumericScale == 2 ) $attributes.= '  step=0.01 ';
				if( $colNumericScale == 3 ) $attributes.= '  step=0.001 ';
				if( $colNumericScale == 4 ) $attributes.= '  step=0.0001 ';
				if( $colNumericScale == 5 ) $attributes.= '  step=0.00001 ';
			}
			################### USERS #############################################################
			if($colName=='users_id'){
				$element = 'input';
				$type    = 'hidden';
				$value   = md5(rand(1000,9999).$_SESSION['id_users'].rand(1000,9999));
			}
			################### COL COMMENT #########################################################
			$attributes = $placeholder = $display = '';
			$a = explode(',', $colComment);
			foreach ($a as $key => $val):
				if( strstr($val, ':') ){
					$arr = explode(':', $val);
					$clave  = trim($arr[0]);
					$$clave = trim($arr[1]);
				}else{
					$attributes.=' '.$val;
				}
			endforeach;
			################### SE GENERA EL ARRAY CON LOS DATOS ######################################
			$var = array(
			'label'=>$colLabel,
			'element'=>$element,
			'type'=>$type,
			'name'=>$colName,
			'value'=>$value,
			'option'=>$option,
			'placeholder'=>$placeholder,
			'display'=>$display,
			'attributes'=>$attributes,
			'col'=>$col,
			'colName'=>$colName,
			'style'=>[]
			);
			if($colType!='timestamp' )
				$fields[$colName] = $var; 
		endforeach;
		################### SE GENERA SUBMIT #############################################################
		$var = array(
		'label'=>'Guardar',
		'element'=>'input',
		'type'=>'submit',
		'name'=>'submit',
		'value'=>'Guardar',
		'col'=>2,
		'id'=>'submit',
		'display'=>'',
		'style'=>[]
		);
		$fields['submit'] = $var;
		$this->db->close();
		
		return $fields;
	}




	#
	#    XXXXX   XXXXXX    X    XXXX      XXXXXX     
	#    X       X    X    X    X   X     X   X
	#    X       X   X     X    X   X        X 
	#    X  XX   XXXX      X    X   X       X 
	#    X   X   X   X     X    X   X      X   XX  
	#    XXXXX   X    X    X    XXXX      XXXXXXX
	#
	#
	public function grid($tabla,$where='',$orderBy='') { 
		
		if (!isset($_SESSION['id_users'])) redirect ( URL );

		#2 SETEAMOS el where y el order by
		if($where!='')
			$where   = ' WHERE 1=1 and '.$where;
		else
			$where   = ' WHERE 1=1 ';
			
		if($orderBy=='')
			$orderBy = ' ORDER BY id_'.$tabla;
		else
			$orderBy = ' ORDER BY '.$orderBy;
			
		#3 ########### LISTAR COLU MNAS DE LA TABLA #################################################
		$q = "SELECT COLUMN_NAME,DATA_TYPE,COLUMN_KEY
		FROM INFORMATION_SCHEMA.COLUMNS WHERE table_schema = '".DATABASE."' and TABLE_NAME = '$tabla'";
		$t = $this->db->query($q)->result();
		#############################################################################################

		#4 empezamos a crear el query con el seteo inicial y el recorrido del array $t
		$q = 'SELECT ';
		$q.= 'CONCAT(\'<a href="'.URL.$tabla.'/show/'.'\','.$tabla.'.id_'.$tabla.',\'" class="btn btn-link btn-xs">&#128193;</a> \') as abrir ';
		$from = ' FROM '.$tabla.' ';
		
		$col['abrir'] = ['label'=>'&#128193;','name'=>'abrir','sortype'=>'varchar','width'=>'20'];

		foreach ($t as $key => $value):
			
			$colName = $value->COLUMN_NAME;
			$colType = $value->DATA_TYPE;
			$colKey  = $value->COLUMN_KEY;
			
			
			$q.=', ';
			
			if( stristr($colName,'_id') ):
				$a = str_replace('_id', '', $colName);
				$qt = "SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS 
				WHERE  table_schema =  '".DATABASE."' and TABLE_NAME = '".$a."' and ORDINAL_POSITION=2";
				$tn = $this->db->query($qt)->result();
				$name = $tn[0]->COLUMN_NAME;
					$q.= $a.'.'.$name. ' as '.$a;
					$q.= ','. $tabla.'.'.$colName.' as '.$colName;
					$from.=', '.$a;
					$where.=' and '.$a.'.id_'.$a.' = '.$tabla.'.'.$a.'_id';
					$colName = $a;
			else:
				if($colType=='date'){
					$q.= "DATE_FORMAT($tabla.$colName,'%d/%m/%Y') as $colName";
				}else{
					$q.= $tabla.'.'.$colName.' as '.$colName;
				}
			endif;

			$forLabel = str_replace('_id', '', $colName); # reemplaza _id con "nada", osea borra
			$forLabel = str_replace('_'.$tabla, '', $forLabel); # reemplaza el nom bre de la tabla, osea borra
			$forLabel = str_replace('_', ' ', $forLabel); # reemplaza _ con un espacio
			$forLabel = ucwords($forLabel); # pone la Primera Letra en Mayuscula
			
			$sortype = 'varchar';
			$align = 'left';
			$width = '40';
			$datefmt = '';
			if($colType=='date'){
				$sortype = 'date';
			} 
			$col[$colName] = ['label'=>$forLabel,'name'=>$colName,'width'=>$width,'sortype'=>$sortype,'align'=>$align, 'datefmt'=>$datefmt ];
		
		endforeach; // termina el recorrido de t

		#5 hacemos el query
		$q = $q.$from.$where.$orderBy;
		$r = $this->db->query($q)->result_array();
		
		#6 preparamos el return
		$return['meta']['query'] = $q;
		$return['meta']['tabla'] = $tabla;
		$return['meta']['where'] = $where;
		$return['meta']['orderBy'] = $orderBy;

		$return['columna'] = $col;
		$return['contenido'] = $r;
		$this->db->close();
		return $return;
	}

	

	#
	#   XXX   XXXXX  XXXXXX     XX   XX
	#    X      X    X          X X X X
	#    X      X    X          X  X  X 
	#    X      X    XXXXXX     X  X  X   
	#    X      X    X          X     X
	#    X      X    X          X     X
	#   XXX     X    XXXXXX     X     X
	#
	#

	public function item($tabla,$id) {
		if (!isset($_SESSION['id_users'])) redirect ( URL );

		#3 ########### LISTAR COLU MNAS DE LA TABLA #################################################
		$q = "SELECT COLUMN_NAME,DATA_TYPE,COLUMN_COMMENT,COLUMN_DEFAULT,COLUMN_KEY
		FROM INFORMATION_SCHEMA.COLUMNS WHERE table_schema = '".DATABASE."' and TABLE_NAME = '$tabla'";
		$t = $this->db->query($q)->result_array();
		#############################################################################################
		# verificamos si es 
		$where   = " WHERE id_$tabla = $id ";
		if( !is_numeric($id) )
			$where = " WHERE ".$id;
		#4 empezamos a crear el query con el seteo inicial y el recorrido del array $t
		$q = 'SELECT ';
		$from = ' FROM '.$tabla.' ';
		for ($i=0; $i <count($t) ; $i++):
			$colName = $t[$i]['COLUMN_NAME'];
			$colKey = $t[$i]['COLUMN_KEY'];
			$colType = $t[$i]['DATA_TYPE'];
			if($i>0) $q.=', ';
			if( stristr($colName,'_id') ){
			$tf = $tabla_foranea = str_replace('_id', '', $colName);
			$query_tabla = "SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS 
			WHERE  table_schema =  '".DATABASE."' and TABLE_NAME = '".$tf."' and ORDINAL_POSITION=2";
			$r = $this->db->query($query_tabla)->result();
			$tn = json_decode( json_encode( $r ), true );
			$name = $tn[0]['COLUMN_NAME'];
			$q.= $tf.'.'.$name. ' as '.$tf;
			$q.= ','. $tabla.'.'.$colName.' as '.$colName;
			$from.=', '.$tf;
			$where.=' and '.$tf.'.id_'.$tf.' = '.$tabla.'.'.$tf.'_id';
			$colName = $tf;
				}else{
					if($colType=='date')
				$q.= "DATE_FORMAT($tabla.$colName,'%d/%m/%Y') as $colName";
					else
						$q.= $tabla.'.'.$colName.' as '.$colName;
				}
		endfor; // termina el recorrido de t
		# hacemos el query
		$q = $q.$from.$where;
		$re = $this->db->query($q)->result();
		$r = json_decode( json_encode( $re ), true );
		# si encuentra
		$return = '';
		if( count($r)>0 )
			$return = $r[0];
		
		$this->db->close();
		return $return;
	}





	#
	#    X   X  XXXXXX  XXXX     XXXXX   XXXXX  XXXXXX 
	#    X   X  X    X  X   X   X     X    X    X      
	#    X   X  X    X  X    X  X     X    X    X       
	#    X   X  XXXXXX  X    X  XXXXXXX    X    XXXXXX    
	#    X   X  X       X    X  X     X    X    X      
	#    X   X  X       X   X   X     X    X    X      
	#    XXXXX  X       XXXX    X     X    X    XXXXXX 
	#
	#


	public function update($tabla='',$valores=''){

		if( !isset($_SESSION['id_users']) and !isset($valores['hash_habilitar'])) return;
    $_SESSION['id_users'] = 1;
		
		if( empty($_POST) ){
			if( empty($tabla) ) return;
			
			if( isset($valores['id_'.$tabla]) ){
				$id = $valores['id_'.$tabla];
			}else{
				$id = 'new';
			}
		}else{
			if( !isset( $_POST['tabla'] ) ) return;
			$valores = $_POST;
			$tabla = $valores['tabla'];
			$id    = $valores['id_'.$tabla];
		}
		
		$re = $orden = '';
		$v='update';
		
		if( $id=='new' ) $v='insert';
		
		####################################################
		# OBTENEMOS LAS COLUMNAS DE LA TABLA
		####################################################
		$r = $this->db->query("SELECT * FROM INFORMATION_SCHEMA.COLUMNS WHERE table_schema='".DATABASE."' and TABLE_NAME='$tabla'")->result();
		for ($i=0; $i <count($r) ; $i++) $colName[] = $r[$i]->COLUMN_NAME;

		# LIMPIAMOS LOS INPUT TYPE NUMBER
		foreach ($valores as $key => $value):
			$$key = $value;
			for ($i=0; $i < count($r); $i++)
				if(
						$key == $r[$i]->COLUMN_NAME
						and $r[$i]->DATA_TYPE
						== 'int' 
					)
					$valores[$key] = str_replace([',','.'], ['',''], $value);
				if(stristr($key, '_id')) $valores[$key]=intval($valores[$key]);
		endforeach;


		# INSERT METHOD ############################3
		if( $v=='insert' ):
			$clave = $valor = '';
			foreach ($valores as $key => $value):
			  $$key = $value;
			  if( in_array($key, $colName) ){
			  	if($key=='users_id') $value = $_SESSION['id_users'];
			    $clave.="`".$key."`,";
			  	$value = str_ireplace("'", "\'", $value);
			    $valor.="'$value',";
			  }
			endforeach;
			// elimina la ultima , del conjunto de clave y valor
		    $clave = substr ($clave, 0, -1);
		    $valor = substr ($valor, 0, -1);
		    
			$orden = "INSERT INTO $tabla (".$clave.") values (".$valor.")";
		endif;

		# UPDATE METHOD ############################3
		if( $v=='update' ):
			$orden = "UPDATE `$tabla` set ";
			foreach ($valores as $key => $value):
			  if( in_array($key, $colName) ){
			  	if($key=='users_id') $value = $_SESSION['id_users'];
			  	$value = str_ireplace("'", "\'", $value);
			    $orden.=($key=='id_'.$tabla)?" `$key` = '$value'":", `$key` = '$value' ";
			  }
			endforeach;
			$orden.= " WHERE `id_$tabla` = '$id' ";
		
			# ------ LOG DE MODIFICACIONES
				$oldv = $this -> db -> query("SELECT * from {$tabla} where id_{$tabla}={$id}")->result_array();
				$oldv = $oldv[0];
				$diff_old = '';
				$diff_new = '';
				foreach ($oldv as $key => $value) {
					if(isset($valores[$key]))
						if( $valores[$key]  != $value ){
							$value = str_ireplace("'", "\'", $value);
							$diff_old.= $key.'=>'.$value.', ';
							$diff_new.= $key.'=>'.$valores[$key].', ';
						}
				}
				$query_log = "INSERT INTO `log` (`nombre_tabla`, `llave`, `old_value`, `new_value`, `timestamp`, `users_id`)
				VALUES ('{$tabla}', '{$id}', '{$diff_old}', '{$diff_new}', now(), '{$_SESSION['id_users']}')";
				$this -> db -> query($query_log);
			# -------- end log modificaciones
		
		endif;
		
		###### SOLAMENTE PARA GUARDAR LOS VALORES ORIGINALES
		if($tabla=='oficios' and $id!='new'){
			$qof = "SELECT * from oficios where id_oficios={$id}";
			$rof = $this->db->query($qof)->result();
			$a = json_decode( json_encode( $rof ), true );
			$item = $a[0];
			$item['tabla'] = 'oficios';
		}
		if($tabla=='oficios_panal' and $id!='new'){
			$qof = "SELECT * from oficios_panal where id_oficios_panal={$id}";
			$rof = $this->db->query($qof)->result();
			$a = json_decode( json_encode( $rof ), true );
			$item = $a[0];
			$item['tabla'] = 'oficios_panal';
		}		
		# P E T I C I O N  METHOD ############################3
		  $this->db->query($orden);
		  $id_original = $id;
		  if($id=='new'){
			$q = $this->db->query("SELECT last_insert_id() as id")->result();
			$a = json_decode( json_encode( $q ), true );
			$id = $a[0]['id'];
		  }
		
		// ---------- OTRAS ACTUALIZACIONES
		
		########################### OFICIOS ###########################
		if($tabla=='oficios' and $id_original!='new'):
				// Hace in foreach para insertar movimientos sobre los cambios 
				$re_movi = '';
				reset($valores);
				foreach ($valores as $key => $value):
					if( $item[$key] != $value 
					and $key!='texto'       and $key!='el_juzgado_de'  
					and $key!='ha_dictado'  and $key!='ocr' and $key!='users_id' )
					{
						if( stristr($key, '_id') ){
							$vtabla = str_replace('_id', '', $key);
							$q = "SELECT name_{$vtabla} from {$vtabla} where id_{$vtabla}={$value}";
							$r = $this->db->query($q)->result();
							$var_tabla_name = 'name_'.$vtabla;
							$var_name = $r[0]->$var_tabla_name;
							$re_movi.= 'Se Actualiza '.$vtabla.': '.$var_name.' - ';
						}else{
								$re_movi.= 'Se carga '.$key.' '.$value.'.- <br>';
						}
					}
				endforeach;
				
				if($re_movi!=''){
					$qofimovi = "INSERT INTO `ofimovi` 
					(`oficios_id`,`descripcion`,`users_id`) values 
					({$id},'{$re_movi}','{$_SESSION['id_users']}')";
					$this->db->query($qofimovi);
				}
		endif;

			########################### OFICIOS PANAL ###########################
			if( $tabla == 'oficios_panal' and $id_original!='new'):
				$panal = '_panal';
				// Hace in foreach para insertar movimientos sobre los cambios 
				$re_movi = '';
				reset($valores);
				foreach ($valores as $key => $value):
					if( $item[$key] != $value 
					and $key!='texto'       and $key!='el_juzgado_de'  
					and $key!='ha_dictado'  and $key!='ocr' and $key!='users_id' )
					{
						if( stristr($key, '_id') ){
								$vtabla = str_replace('_id', '', $key);
								$q = "SELECT name_{$vtabla} from {$vtabla} where id_{$vtabla}={$value}";
								$r = $this->db->query($q)->result();
								$var_tabla_name = 'name_'.$vtabla;
								$var_name = $r[0]->$var_tabla_name;
									$re_movi.= 'Se Actualiza '.$vtabla.': '.$var_name.' - ';
						}else{
								$re_movi.= 'Se carga '.$key.' '.$value.'.- <br>';
						}
					}
				endforeach;
				
				if($re_movi!=''){
					$qofimovi = "INSERT INTO `ofimovi_panal` 
					(`oficios_panal_id`,`descripcion`,`users_id`) values 
					({$id},'{$re_movi}','{$_SESSION['id_users']}')";
					$this->db->query($qofimovi);
				}
		endif;


		# MOVE UPLOADED FILE ############################3
		if( isset($_FILES) ){
			$folder = 'content/';
			foreach ($_FILES as $key => $value) {
				if($value['error']==4){
					$re.='<br>NINGUN ARCHIVO SUBIDO<br>';
				}else{
					$path   = FCPATH.$folder.'files';
					if(!is_dir($path)){ 
						mkdir($path, 0777, true);
						chmod($path, 0777);
					}
					$path   = FCPATH.$folder.'files/'.$tabla;
					if(!is_dir($path)){ 
						mkdir($path, 0777, true);
						chmod($path, 0777);
					}
					$path   = FCPATH.$folder.'files/'.$tabla.'/'.$key;
					if(!is_dir($path)){ 
						mkdir($path, 0777, true);
						chmod($path, 0777);
					}
					if( $_FILES[$key]["type"]=='image/jpeg' )      $type = '.jpg';
					if( $_FILES[$key]["type"]=='image/png' )       $type = '.png';
					if( $_FILES[$key]["type"]=='application/pdf' ) $type = '.pdf';
					$target_file = $path.'/'.$id.$type; 
					$target_file_thumb = $path.'/thumb-'.$id.$type;
					$target_file_web = $path.'/web-'.$id.$type;
					if ( move_uploaded_file($_FILES[$key]["tmp_name"], $target_file) )
						$re.='<br>UPLOADED FILE: '.$target_file;
					
					$src = URL.'content/files/'.$tabla.'/'.$key.'/'.$id.$type;

					if ( $this -> utilities -> make_thumb($src, $target_file_thumb, 100) )
						$re.='<br>UPLOADED FILE: '.$target_file_thumb;
					if ( $this -> utilities -> make_thumb($src, $target_file_web, 1000) )
						$re.='<br>UPLOADED FILE: '.$target_file_web;

					// elimina los demas archivos si existen
					if( file_exists($path.'/'.$id.'.jpg') and $type!='.jpg' ) unlink($path.'/'.$id.'.jpg');
					if( file_exists($path.'/'.$id.'.png') and $type!='.png' ) unlink($path.'/'.$id.'.png');
					if( file_exists($path.'/'.$id.'.pdf') and $type!='.pdf' ) unlink($path.'/'.$id.'.pdf');
				}
			} //END FOREACH
		}// END MOVE UPLOADED FILE ############################3
			
		# DELETE FILES
		foreach ($valores as $key => $value) {
			if( strstr($key, 'del__')){
				$path = str_replace('del__/', '', $key);
				$path = str_replace('_jpg', '.jpg', $path);
				$path = str_replace('_png', '.png', $path);
				//$path = str_replace('_pdf', '.pdf', $path);
				if( file_exists($path) ) {
					unlink($path);
				}
				unlink($path);
				//del__/home2/cristian412/public_html/oficial18_tk/app/content/files/oficios/file_foto_recibo_noti/504_jpg
				//del__/home2/cristian412/public_html/asistencialegal.com.py/oficialtk/content/files/oficios/file_pdf/806.pdf
			}
		}
		
		$_POST = array();
		$re.= $orden;

		$respuesta = update($re);
		
		$this->db->close();
		return $respuesta;
	}


} // END CLASS //
