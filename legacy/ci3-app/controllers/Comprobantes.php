<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Comprobantes extends CI_Controller {

	private $tabla = 'comprobantes';
	private $openai_api_key = OPENAI_KEY;

	public function test(){
		echo 'comprobantes index';
		echo $_SERVER['SCRIPT_FILENAME'];
	}
	public function ruc($ruc='1591666'){
		$data['update'] = $this -> Request_model -> update();
		$q = "
		SELECT 
				c.id_comprobantes,
				cli.razon_social,
				ctr.name_cod_tipo_registros,
				cti.name_cod_tipoidentificador,
				ccv.name_cod_condicion_venta,
				u.username,
				ctc.nombre,
				cme.name_com_mon_extr,
				civ.name_com_imp_iva,
				cire.name_com_imp_ire,
				cirp.name_com_imp_irp,
				ces.name_com_estado,
				cni.name_com_no_imputa,
				cca.nombre_categoria,
				cmg.name_com_medio_generacion

		FROM comprobantes c
				LEFT JOIN clientes cli ON c.clientes_id = cli.id_clientes
				LEFT JOIN cod_tipo_registros ctr ON c.cod_tipo_registros_id = ctr.id_cod_tipo_registros
				LEFT JOIN cod_tipoidentificador cti ON c.cod_tipoidentificador_id = cti.id_cod_tipoidentificador
				LEFT JOIN cod_condicion_venta ccv ON c.cod_condicion_venta_id = ccv.id_cod_condicion_venta
				LEFT JOIN users u ON c.users_id = u.id_users
				LEFT JOIN cod_tipo_comprobante ctc ON c.cod_tipo_comprobante_id = ctc.id_cod_tipo_comprobante
				LEFT JOIN com_mon_extr cme ON c.com_mon_extr_id = cme.id_com_mon_extr
				LEFT JOIN com_imp_iva civ ON c.com_imp_iva_id = civ.id_com_imp_iva
				LEFT JOIN com_imp_ire cire ON c.com_imp_ire_id = cire.id_com_imp_ire
				LEFT JOIN com_imp_irp cirp ON c.com_imp_irp_id = cirp.id_com_imp_irp
				LEFT JOIN com_estado ces ON c.com_estado_id = ces.id_com_estado
				LEFT JOIN com_no_imputa cni ON c.com_no_imputa_id = cni.id_com_no_imputa
				LEFT JOIN com_categoria cca ON c.com_categoria_id = cca.id_com_categoria
				LEFT JOIN com_medio_generacion cmg  ON c.com_medio_generacion_id = cmg.id_com_medio_generacion;
		";
		$li = $this->db->query($q)->result_array();
		$data['li'] = listaSimple($li);
		$data['yield_data'] = $this->load->view($this->tabla.'/list',$data,true);
		$this->load->view('layout/index',$data);
	}
	public function index(){
		$data['update'] = $this -> Request_model -> update();
		$data['li'] = listaSimple($this -> Request_model -> grid($this->tabla));
		$data['modal'] = modal($this->formulario('new'),'modal_editar_item');
		$data['yield_data'] = $this->load->view($this->tabla.'/list',$data,true);
		$this->load->view('layout/index',$data);
	}
	public function show($id){
		$data['update'] = $this -> Request_model -> update();
		$data['modal'] = modal($this->formulario($id),'modal_editar_item');
		$data['lista']  = $this -> Request_model -> item($this->tabla,$id);
		$data['yield_data'] = $this->load->view($this->tabla.'/show',$data,true);
		$this->load->view('layout/index',$data);
	}
	public function editar($id='new'){
		$q = "SELECT * FROM comprobantes where id_comprobantes={$id}";
		$r = $this->db->query($q)->result();
		if( empty($r) or count($r) == 0 ){
			echo "<h2>No existe más comprobantes </h2>";
			return;
		}
		$data['update'] = $this -> Request_model -> update();
		$data['id_comprobantes'] = $id;
		$data['formulario'] = $this->formulario($id);
		$data['texto'] = '';
		$data['script'] = $this->load->view($this->tabla.'/formulario_script','',true);
		$this->load->view($this->tabla.'/edit',$data);
	}
	public function prueba(){
		$texto = "Cooperativa Colonias Unidas RUCI 80017198-5 Supersercado Avda Raspar Rodriquez de Francis Obligado Par aguay TEL 0712181187 TIMBRADO 15321362 VALIDO DESDE 01/01/2022 VALIDO HASTA 31/01/2023 FACTURA CONTADO 001-124-0053544 VION353010 *** IVA INCLUIDO #** CAJA 03 FECHA: 22/09/2022 CAJERO: RDICKELV HORA : 11:40:24 Codigo Detalle IVA PrecioTotal Total Factura Gs: 79600 Redondeo s/RES 347 Gs: TOTAL A PAGAR GS: 79600 Pago Tarjetas D Gs 79600 Total Gravadas 5X 6s 0 Total Gravadas 10% : Gs 79600 Total Exentas 6s 0 Total IVA 5% : 6s 0 Total IVA 10% Gs 7236 TOTAL IVA Gs 7236 CLIENTE: AMARILLA CLOSS, CRISTIAN RAMON LOCAL: X MATRIC: X CI:X RUC: 1591666-9 Cantidad";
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
		echo '<pre>';
		print_r($re);
	}
	public function hora(){
		echo date('y-m-d h-i-s');
		$q = "SELECT * from comprobantes";
		$li = $this->db->query($q)->result();
		//pre($li); return;
		$i=0;
		$re='<br>------- Inicia el Proceso <br>';
		foreach($li as $value):
			$texto = strip_tags($value->ocr);
			$montos = $this->obtener_montos( $texto );
			$factura = '';
			if( count($montos) > 0 ){
				$pos = strpos($texto, $montos[0]);
				$factura = substr($texto,$pos -8,15 );
			}
			$li_nros = implode(', ',$montos);
			echo '<br>'.$value->id_comprobantes.'-'.$li_nros.' | '.$factura;
		endforeach;
	}
	private function obtener_montos($texto){
		$texto = substr($texto,0,-200);
		$var = preg_replace('/[^0-9 ]/', '', $texto);
		$array = explode(' ', $var);
		$resultado = [];
		for($i=0;$i<count($array);$i++){
			$v = $array[$i];
			if($v!='' and $v[0]=='0' and strlen($v)==7 )
				$resultado[] = $v;
		}
		$re = array_unique($resultado);
		rsort($re);
		return $re;
	}
	public function ocr_all($id=''){
        $q = "select c.*, cl.razon_social from comprobantes as c 
        left join clientes as cl on c.clientes_id=cl.id_clientes
        where ocr='' limit 10";
        if( $id!='' )
			$q = "SELECT * from comprobantes where id_comprobantes={$id}";

		set_time_limit(0);
		$li = $this->db->query($q)->result_array();
		//pre($li); return;
		$i=0;
		$re='<br>------- Inicia el Proceso de Reconocimiento <br>';
		foreach($li as $value):
			$id = $value['id_comprobantes'];
			//$file = URL.'content/files/comprobantes/file_foto/'.$id.'.jpg';
			// 			$texto = ocr_space($file);
			// 			if( $texto == '' ){
			// 				$src = str_replace(URL,FCPATH,$file);
			// 				$target_file_web = str_replace('file_foto/','file_foto/web-',$src);
			// 				$this->load->library('utilities');
			// 				$this -> utilities -> make_thumb($src, $target_file_web, 2000);
			// 				$file2 = str_replace(FCPATH,URL,$target_file_web);
			// 				$texto = ocr_space($file2);
			// 			}
			//$valores = setear_comprobante($id,"OCR: ".$texto);
			$valores = $this->procesarFacturaConOpenAI($value);
			$valores['fecha_emision'] = implode('-', array_reverse(explode('/', $valores['fecha_emision'])));
			$valores = ['id_comprobantes' => $id] + $valores;
			$valores['ocr'] = "texto reconocido por IA";
			$this -> Request_model -> update('comprobantes',$valores);
			$data['id_comprobantes'] = $id;
			$re.='<br>'.$i.'- Cargado: '.$value['id_comprobantes'];
			$i++;
		endforeach;
		$re.='<br>------- FINALIZA el Proceso <br>';
		print $re;

	}
	private function procesarFacturaConOpenAI($value){

		// /home/factsqdm/public_html/contable/facturas/factura_1777994577.jpg
		$q = "select * from comprobantes where id_comprobantes={$value['clientes_id']}";

		$re = $this->db->query($q)->result_array();
		$item = $re[0];
		if( $item['foto_bot'] != '' )
			$local_file = str_replace(FCPATH,URL,$item['foto_bot']);
		else
			$local_file = FCPATH.'content/files/comprobantes/file_foto/'.$value['id_comprobantes'].'.jpg';

		$rucBase = $value['cliente_ruc'];
		$imageData = base64_encode(file_get_contents($local_file));
        $instruccionRuc = "El RUC correcto del cliente es: ".$rucBase;
        $instruccionRuc.= "y el cliente_razon es: ".$value['razon_social'];
        
        log_message('debug', 'rucBase: ' . print_r($rucBase, true));
        log_message('debug', 'razon_social: ' . print_r($value['razon_social'], true));
        log_message('debug', 'instruccionRuc: ' . print_r($instruccionRuc, true));
        log_message('debug', 'instruccionRuc: ' . $instruccionRuc );

        if( $rucBase == '1841145-2' ){
			$instruccionRuc.= "y el cliente_razon es JUAN CARLOS FRETES OCAMPOS";
		}
		if( $rucBase == '2074335-1' ){
			$instruccionRuc.= "y el cliente_razon es GILDA AZURINA RIVEROS GONZALEZ";
		}
		if( $rucBase == '1591666-9' ){
			$instruccionRuc.= "y el cliente_razon es CRISTIAN RAMON AMARILLA CLOSS";
		}
		if( $rucBase == '1555181-4' ){
			$instruccionRuc.= "y el cliente_razon es ANTIA ISABEL LOPEZ GOMEZ";
		}
		if( $rucBase == '5148738-1' ){
			$instruccionRuc.= "y el cliente_razon es GERARDO JOSE ANTONIO GONZALEZ";
		}
		if( $rucBase == '3801906-0' ){
			$instruccionRuc.= "y el cliente_razon es DAVID ACOSTA";
		}
        if( $rucBase == '3947147-0' ){
            $instruccionRuc.= "y el cliente_razon es LUIS GABRIEL IRRAZABAL MEDINA";
        }
		if($instruccionRuc){
			$instruccionRuc = "
			REGLA ESPECIAL CLIENTE_RUC:
			- $instruccionRuc
			- Si el RUC detectado es muy similar, corregilo automáticamente al RUC correcto.
			- Si solo cambia el dígito verificador, usar el dígito del RUC correcto.
			- No inventar un RUC diferente.
			- Solo devolver un RUC distinto si en la imagen es claramente otro número completamente diferente.
			";
		}

		$prompt = "
				Extraé los siguientes campos de esta factura.
				Devuelve SOLO un JSON válido.
				No expliques nada.
				No inventes datos.
				Usa null si no existe.

				Reglas obligatorias:
				- fecha_emision estrictamente en formato dd/mm/yyyy
				- periodo: derivar de fecha_emision en formato YYYY-MM (ej: 2026-03)
				- timbrado: debe tener 8 dígitos (ej. 12345678), es importante respetar el orden de los dígitos.
				- condicion_venta: 1 si CONTADO, 2 si CREDITO
				- numero_comprobante: número de comprobante completo (ej: 001-001-0001234)

				Reglas obligatorias para medio_generacion:
				- devolver 1 (AUTOIMPRESORES) si TODA la factura fue generada digitalmente e impresa en una sola impresión,
					con tipografía uniforme, alineación perfecta y sin indicios de escritura manual ni diferencias de tinta.
				- devolver 3 (PREIMPRESOS) si el documento fue preimpreso en imprenta (formato base ya impreso) y luego
					completado manualmente o con otra impresión distinta.
						Indicadores de PREIMPRESOS:
								* escritura a mano
								* diferencias claras de tipografía
								* diferencias de tamaño de letra
								* tinta distinta en algunas secciones
								* datos agregados posteriormente sobre un formato ya impreso
				- Si existen partes manuscritas o campos completados posteriormente sobre un formulario ya impreso, devolver 3.
				- Si no hay evidencia clara de preimpreso, devolver 1.

				Reglas obligatorias para identificador (RUC del proveedor):
				- El RUC debe respetar estrictamente el formato paraguayo: numero-digito_verificador.
				- Si el RUC empieza con 800 corresponde a Persona Jurídica y debe tener 8 dígitos.
					De otro modo corresponde a Persona Física y debe llevar 7 dígitos.
				- No devolver RUC con cantidad incorrecta de dígitos.
				- Calcular correctamente el dígito verificador (DV) utilizando el algoritmo oficial paraguayo.
				- Si el DV detectado en la imagen es incorrecto, recalcularlo y devolver el DV correcto.
				- No inventar RUC. Si no se puede leer con claridad, devolver null.
				- identificador: devolver el identificador completo (con dígito verificador).
					Ejemplo: RUC 5458616-0 → identificador: 5458616

				$instruccionRuc

				Reglas para montos (gravado_10, gravado_5, exento, total):
				- Devolver solo números enteros sin puntos, comas ni símbolos.
				- Ejemplo: 1.500.000 → 1500000

				Campos a extraer:
				- identificador           (RUC proveedor sin dígito verificador)
				- razon_social            (nombre/razón social del proveedor)
				- fecha_emision           (formato dd/mm/yyyy)
				- periodo                 (formato YYYY-MM, derivado de fecha_emision)
				- timbrado                (8 caracteres)
				- numero_comprobante      (número de comprobante completo)
				- cliente_ruc             (RUC del cliente con dígito verificador)
				- cliente_razon_social    (Nombre o razón social del cliente)
				- gravado_10              (entero sin formato)
				- gravado_5               (entero sin formato)
				- exento                  (entero sin formato)
				- total                   (entero sin formato)
				- condicion_venta         (1=CONTADO, 2=CREDITO)
				- medio_generacion        (1=AUTOIMPRESOR, 3=PREIMPRESO)
		";

		$payload = [
			"model"=>"gpt-4o",
			"messages"=>[
				["role"=>"user","content"=>[
					["type"=>"text","text"=>$prompt],
					["type"=>"image_url","image_url"=>
						["url"=>"data:image/jpeg;base64,$imageData"]
					]
				]]
			],
			"temperature"=>0,
			"response_format"=>["type"=>"json_object"]
		];

		$ch = curl_init("https://api.openai.com/v1/chat/completions");
		curl_setopt_array($ch,[
			CURLOPT_HTTPHEADER=>["Content-Type: application/json","Authorization: Bearer {$this->openai_api_key}"],
			CURLOPT_POST=>true,
			CURLOPT_RETURNTRANSFER=>true,
			CURLOPT_POSTFIELDS=>json_encode($payload)
		]);

		$response = curl_exec($ch);
		curl_close($ch);

		$jsonAI = json_decode($response,true);
		$content = $jsonAI['choices'][0]['message']['content'] ?? "{}";
		$parsed = json_decode($content,true);

		return is_array($parsed)?$parsed:[];
	}
	public function ocr($id){
		// /home/factsqdm/public_html/contable/facturas/factura_1777994577.jpg
		$q = "select * from comprobantes where id_comprobantes={$id}";
		$item = $this->db->query($q)->result_array();
		if( $item['file_foto'] != '' )
			$file = str_replace(FCPATH,URL,$file);
		else
			$file = URL.'content/files/comprobantes/file_foto/'.$id.'.jpg';
		$texto = ocr_space($file);
		if( $texto == '' ){
			$src = str_replace(URL,FCPATH,$file);
			$target_file_web = str_replace('file_foto/','file_foto/web-',$src);
			$this->load->library('utilities');
			$this -> utilities -> make_thumb($src, $target_file_web, 2000);
			$file2 = str_replace(FCPATH,URL,$target_file_web);
			$texto = ocr_space($file2);
		}
		$valores = setear_comprobante($id,$texto);
		$this -> Request_model -> update('comprobantes',$valores);
		$data['id_comprobantes'] = $id;
		// ------- formato a texto ocr
		$texto = str_ireplace('TIMBRADO','<b style="color:red;line-height:1em">TIMBRADO</b>',$texto);
		$texto = str_ireplace('001-','<b style="color:red;line-height:1em">001-</b>',$texto);
		$texto = str_ireplace('RUC','<b style="color:blue;line-height:1em">RUC</b>',$texto);
		$texto = '<p style="line-height:1em" id="texto_ocr">'.$texto.'</p>';
		// ------- UPDATE OCR
		$q = "UPDATE comprobantes set ocr='{$texto}' where id_comprobantes={$id}";
		$this->db->query($q);
		// identificador clientes frecuentes
		$item = $this->Request_model->item('comprobantes',$id);
		$q = "select 
		 identificador
		,razon_social
		,count(identificador) as cantidad
		from
		 comprobantes
		where 
		cod_tipo_registros_id = 1 
		and identificador!=0
		and clientes_id = {$item['clientes_id']}
		group by identificador
		limit 10";
		$r = $this->db->query($q)->result();
		$clientes_frecuentes = '<b>Clientes frecuentes:</b>';
		foreach($r as $v){
			$clientes_frecuentes.= '<br>'.$v->identificador. ' '.$v->razon_social;
		}
		$formulario = $this->formulario($id);
		$script = $this->load->view($this->tabla.'/formulario_script',$data,true);
		echo $texto.$formulario.$script;
	}
	public function edit($id='new'){
		$data['update'] = $this -> Request_model -> update();
		$data['formulario'] = $this->formulario($id);
		$data['id'] = $id;
		$data['yield_data'] = $this->load->view($this->tabla.'/edit',$data,true);
		$this->load->view('layout/index',$data);
	}
	public function update($data=[]){
		if ( ! $this->session->has_userdata('id_users') and !isset($_POST['action']) )
			redirect( URL.'users/sign_in' );
		if(isset($_POST['action'])){
			$action = $_POST['action'];
			$re = $this -> Update_model -> update();
		}else{
			if(!empty($data)){
				$action = $data['action'];
				$re = $this -> Update_model -> update($data);
			}
		}
		$this->session->set_flashdata('update', $re );
		redirect($action);
	}
	private function formulario($id='new'){
		$fields = $this -> Request_model -> form($this->tabla,$id);
		//pre($fields);return;
		$q = "SELECT * from clientes where id_clientes = '{$fields['clientes_id']['value']}'";
		$r = $this->db->query($q)->result();
		$q = "select
		c.id_com_categoria,
		CONCAT(ct.nombre_tipo,' ',c.nombre_categoria) as nombre_categoria
		from
		com_categoria c
		join com_categoria_tipo ct on c.com_categoria_tipo_id=ct.id_com_categoria_tipo
		";
		$categorias = $this->db->query($q)->result_array();
		$cliente = $r[0];
		$fields['clientes_id']['display'] = 'hidden';
		$fields['file_foto']['display'] = 'hidden';
		$fields['ocr']['display'] = 'hidden';
		$fields['cod_tipo_registros_id']['label'] = 'Tipo';
		$fields['cod_tipoidentificador_id']['label'] = 'Identif';
		$fields['cod_tipoidentificador_id']['col'] = '1';
		$fields['com_medio_generacion_id']['label'] = 'MedGen';
		$fields['com_medio_generacion_id']['col'] = '1';
		$fields['cod_tipo_comprobante_id']['label'] = 'Comprobante';
		$fields['fecha_emision']['label'] = 'fechaEmision';
		$fields['cod_condicion_venta_id']['label'] = 'Cond Venta';
		$fields['total']['attributes'] = 'readonly';
		$fields['identificador']['type'] = 'text';
		$fields['timbrado']['type'] = 'text';
		$fields['identificador']['attributes'] = ' autofocus="autofocus" ';
		$fields['gravado_10']['label'] = ' Gravado 10% <span class="text-info" onclick="vaciar(\'comprobantes_gravado_10\')">vaciar</span> ';
		$fields['gravado_5']['label']  = ' Gravado 5% <span class="text-info" onclick="vaciar(\'comprobantes_gravado_5\')">vaciar</span> ';
		$fields['com_imp_irp_id']['value']  = $cliente->cliente_irp_rsp_id;
		$fields['com_categoria_id']['element']  = 'datalist';
		$fields['com_categoria_id']['option']  = $categorias;
		$fields['com_categoria_id']['attributes']  = 'required';
		// ------ COL
		foreach( $fields as $key=>$value)
			$fields[$key]['col'] = 4;
		// ----- COL AND LABEL IVA, IRE, IRP
		$fields['com_mon_extr_id']['col'] = 2;
		$fields['com_mon_extr_id']['label'] = 'MonExt';
		$fields['com_imp_iva_id']['col'] = 2;
		$fields['com_imp_iva_id']['label'] = 'ImpIVA';
		$fields['com_imp_ire_id']['col'] = 2;
		$fields['com_imp_ire_id']['label'] = 'ImpIRE';
		$fields['com_imp_irp_id']['col'] = 2;
		$fields['com_imp_irp_id']['label'] = 'ImpIRP-RSP';
		// ----- COM CATEGORIA
		$fields['com_categoria_id']['col'] = '8';

		$id_comprobante = $fields['id_comprobantes']['value'];
		$ruc_cliente = '<input type="hidden" id="ruc_cliente" value="'.$cliente->ruc.'">'; 
		$dv_cliente = '<input type="hidden" id="dv_cliente" value="'.$cliente->dv.'">'; 
		$focus = '<script>document.getElementById("comprobantes_identificador").focus()</script>';
		$formu = formbasico($fields,'','open_modal('.($id_comprobante+1).')').$focus.$ruc_cliente.$dv_cliente;
		return '<details><button class="btn btn-info" >'.$id_comprobante.'</button><summary>OCR obtenido</summary>'.$fields['ocr']['value'].'</details>'.'<div id="message"></div>'.$formu;
	}

}


