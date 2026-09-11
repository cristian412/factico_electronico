<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Clientes extends CI_Controller {

	private $tabla = 'clientes';

	public function index(){
		$data['update'] = $this -> Request_model -> update();
		$q = "SELECT
		 CONCAT('<a href=\"".URL."clientes/show/',c.id_clientes,'\">',c.id_clientes,'</a>') as abrir
		,c.id_clientes
		,c.razon_social
		,ruc
		,label_cliente_estado as estado
        ,c.cliente_estado_id
		,(select monto_pagado from cobros where clientes_id=c.id_clientes) as monto_pagado
		,(select fecha_pago from cobros where clientes_id=c.id_clientes) as fecha_cobro
		FROM
		clientes c 
		join cliente_estado e on c.cliente_estado_id=e.id_cliente_estado
		order by id_clientes
		";
		$li = $this->db->query($q)->result();
		//$data['li'] = listaSimple($li,'','','');
		$data['clientes'] = $li;
		$data['modal'] = modal($this->formulario('new'),'modal_editar_item');
		$data['yield_data'] = $this->load->view($this->tabla.'/list',$data,true);
		$this->load->view('layout/index',$data);
	}
	private function calcularDV_SET($numero, $basemax = 11) {
			$numero = strtoupper($numero);
			$numero_al = '';
			// Convertir letras a ASCII (igual que SET)
			for ($i = 0; $i < strlen($numero); $i++) {
					$char = $numero[$i];
					$ascii = ord($char);
					if ($ascii < 48 || $ascii > 57) {
							$numero_al .= $ascii;
					} else {
							$numero_al .= $char;
					}
			}
			// Cálculo del DV
			$k = 2;
			$total = 0;
			for ($i = strlen($numero_al) - 1; $i >= 0; $i--) {
					if ($k > $basemax) {
							$k = 2;
					}
					$num = intval($numero_al[$i]);
					$total += $num * $k;
					$k++;
			}
			$resto = $total % 11;
			if ($resto > 1) {
					$dv = 11 - $resto;
			} else {
					$dv = 0;
			}
			return $dv;
	}
	public function ruc($ruc, $s2 = null, $s3 = null, $s4 = null){
			$periodo = ($s2 && $s3) ? "{$s2}-{$s3}" : null;
			$tipo    = $s4;
			$dv = $this->calcularDV_SET($ruc);
			$rucDV = $ruc.'-'.$dv;
			$q = "SELECT * FROM comprobantes WHERE (identificador = {$ruc} OR cliente_ruc = '{$ruc}' OR cliente_ruc = '{$rucDV}')";
			if($periodo){
					$q .= " AND periodo = '{$periodo}'";
			}
			if($tipo){
					if($tipo == 'compras'){
							$q .= " AND cod_tipo_registros_id = 2";
					} elseif($tipo == 'ventas'){
							$q .= " AND cod_tipo_registros_id = 1";
					}
			}
		//echo $q; return;
		$li = $this->db->query($q)->result_array();

		$data['gravado_10'] = 0;
		$data['gravado_5'] = 0;
		$data['exento'] = 0;
		$data['total'] = 0;
		$data['cantidad'] = 0;
		foreach($li as $v){
			$data['gravado_10'] +=$v['gravado_10'];
			$data['gravado_5']  +=$v['gravado_5'];
			$data['exento'] +=$v['exento'];
			$data['total'] +=$v['total'];
            $data['cantidad'] = $data['cantidad']+1;
		}
		//pre($li); return;
		$data['q'] = $q;
		$data['ruc'] = $ruc;
		$data['anio']   = $s2;
		$data['mes']    = $s3;
		$data['tipo']   = $s4;
		$data['lista']  = $li;

		$data['yield_data'] = $this->load->view($this->tabla.'/ficha',$data,true);
		$this->load->view('layout/index',$data);    
	}
	public function periodo($ruc){

	}  
	public function show($id){
		$data['update'] = $this -> Request_model -> update();
		$data['modal'] = modal($this->formulario($id),'modal_editar_item');
		$re = $this->db->query("select * from clientes where id_clientes={$id}")->result();
        $data['cliente'] = $cliente = $re[0];
        $ruc = $cliente->ruc.'-'.$cliente->dv;
		$q = "UPDATE comprobantes set clientes_id={$id} where cliente_ruc='{$ruc}' and clientes_id=1  ";  
		$data['query'] = $q;
        $this->db->query($q);
        # MOVE UPLOADED FILE ############################3
		if( isset($_FILES) ){
			$folder = 'content/';
			foreach ($_FILES as $key => $value) {
				$path   = FCPATH.'content/cargar/';
				$target_file = $path.'/'.$_FILES[$key]["name"]; 
				if ( move_uploaded_file($_FILES[$key]["tmp_name"], $target_file) )
					$re ='<br>UPLOADED FILE: '.$target_file;
			} //END FOREACH
		}// END MOVE UPLOADED FILE ############################3
		// ------- Agregar comprobante
		$fields = $this->Request_model->form('comprobantes');
		$fields['clientes_id']['value'] = $id;
		$fields['fecha_emision']['value'] = date('Y-m-d');
		foreach ($fields as $key => $value) $fields[$key]['display'] = 'hidden';
		$fields['file_foto']['display'] = '';
		$fields['submit']['display'] = '';
		$fields['clientes_id']['value'] = $id;
		$data['add_comprobante'] = formbasico($fields,'add_comprobante');
		// ------- Listar comprobante resumen
		$q = "select
		 CONCAT( 
		 '<a href=\"".URL."clientes/procesar/',
		 clientes_id,'/',
		 substr(fecha_emision,1,7), 
		 '\"  >', substr(fecha_emision,1,7), '</a>' ) as periodo
		 ,if(total=0,count(id_comprobantes),'') as sin_procesar
		 ,if(total>0,count(id_comprobantes),'') as procesado
		 ,count(id_comprobantes) as cantidad
		from
		 comprobantes
		where clientes_id = {$id}
		group by substr(fecha_emision,1,7) 
        order by fecha_emision desc";
		$data['resumen'] = $this->db->query($q)->result_array();
		// ------- Listar comprobante
		$q = "SELECT * FROM comprobantes where clientes_id={$id}";
		$li = $this->db->query($q)->result();
		$data['comprobantes'] = $li;
		$data['lista']  = $this -> Request_model -> item($this->tabla,$id);
		// -------- cantidad comprobantes por reconocer OCR
		$q = "SELECT COUNT(*) as cantidad from comprobantes where ocr='' ";
		$li = $this->db->query($q)->result();
		$data['cantidad_ocr'] = $li[0]->cantidad;
		// -------- cargar la vista
		$data['yield_data'] = $this->load->view($this->tabla.'/show2',$data,true);
		$this->load->view('layout/index',$data);
	}
	public function procesar($id_cliente){
		$data['periodo_url'] = $periodo = $this->uri->segment(4);
		$re = $this->db->query("select * from clientes where id_clientes={$id_cliente}")->result();
    $cliente = $re[0];
		$data['cliente'] = $cliente;
		$data['id_cliente'] = $id_cliente;
		$data['ruc_cliente'] = $cliente->ruc;
		$data['periodo'] = substr($periodo,-2).substr($periodo,0,4); // 2022-01
		$ruc = $cliente->ruc.'-'.$cliente->dv;
		$q = "UPDATE comprobantes set clientes_id={$id_cliente} where cliente_ruc='{$ruc}' and clientes_id=1  ";
		$this->db->query($q);
		// ------- Agregar documento
		$fields = $this->Request_model->form('documentos');
		$fields['clientes_id']['value'] = $id_cliente;
		$fields['clientes_id']['display'] = 'hidden';
		$fields['clientes_id']['attributes'] = 'readonly';
		$fields['periodo']['col'] = 2;
		$fields['doc_tipo_id']['col'] = 5;
		$fields['doc_tipo_id']['value'] = 2;
		$fields['periodo']['value'] = $periodo;
		$data['add_declaracion_iva'] = formbasico($fields,'add_declaracion_iva');
		// ------- listar documento
		$q = "
				SELECT 
						'📁 ' AS abrir, 
						d.id_documentos, 
						c.razon_social AS clientes, 
						d.clientes_id, 
						d.periodo, 
						t.name_doc_tipo AS doc_tipo, 
						d.doc_tipo_id, 
						d.file_pdf_doc, 
						u.nombre_users AS users, 
						d.users_id, 
						d.timestamp 
				FROM documentos d
				JOIN clientes c ON c.id_clientes = d.clientes_id
				JOIN doc_tipo t ON t.id_doc_tipo = d.doc_tipo_id
				JOIN users u ON u.id_users = d.users_id
				WHERE d.periodo = '{$periodo}'
				AND d.clientes_id = '{$id_cliente}'
				ORDER BY d.id_documentos DESC;
				";
		$li = $this->db->query($q)->result_array();

		$data['li_documentos'] = listasimple($li,'');
		// ------- Listar comprobante
		$q = "
		SELECT 
				'📁 ' AS abrir, 
				c.*,  -- Seleccionamos todas las columnas de comprobantes
        DATE_FORMAT(c.fecha_emision, '%d/%m/%Y') AS fecha_emision,
				cl.razon_social AS clientes, 
				ctr.name_cod_tipo_registros AS cod_tipo_registros, 
				ctc.nombre AS cod_tipo_comprobante, 
				cti.name_cod_tipoidentificador AS cod_tipoidentificador, 
				cmg.name_com_medio_generacion AS com_medio_generacion, 
				cc.com_categoria_tipo_id AS com_categoria, 
				ccv.name_cod_condicion_venta AS cod_condicion_venta, 
				cme.name_com_mon_extr AS com_mon_extr, 
				cii.name_com_imp_iva AS com_imp_iva, 
				cii2.name_com_imp_ire AS com_imp_ire, 
				cii3.name_com_imp_irp AS com_imp_irp, 
				ce.name_com_estado AS com_estado, 
				cni.name_com_no_imputa AS com_no_imputa, 
				u.nombre_users AS users
		FROM comprobantes c
		JOIN clientes cl ON cl.id_clientes = c.clientes_id
		JOIN cod_tipo_registros ctr ON ctr.id_cod_tipo_registros = c.cod_tipo_registros_id
		JOIN cod_tipo_comprobante ctc ON ctc.id_cod_tipo_comprobante = c.cod_tipo_comprobante_id
		JOIN cod_tipoidentificador cti ON cti.id_cod_tipoidentificador = c.cod_tipoidentificador_id
		JOIN com_medio_generacion cmg ON cmg.id_com_medio_generacion = c.com_medio_generacion_id
		JOIN com_categoria cc ON cc.id_com_categoria = c.com_categoria_id
		JOIN cod_condicion_venta ccv ON ccv.id_cod_condicion_venta = c.cod_condicion_venta_id
		JOIN com_mon_extr cme ON cme.id_com_mon_extr = c.com_mon_extr_id
		JOIN com_imp_iva cii ON cii.id_com_imp_iva = c.com_imp_iva_id
		JOIN com_imp_ire cii2 ON cii2.id_com_imp_ire = c.com_imp_ire_id
		JOIN com_imp_irp cii3 ON cii3.id_com_imp_irp = c.com_imp_irp_id
		JOIN com_estado ce ON ce.id_com_estado = c.com_estado_id
		JOIN com_no_imputa cni ON cni.id_com_no_imputa = c.com_no_imputa_id
		JOIN users u ON u.id_users = c.users_id
		WHERE c.periodo = '{$periodo}' 
			and c.clientes_id={$id_cliente}
		";
		$li_iva = $this->db->query($q)->result_array();
// 		$where = "";  
// 				$li = $this->db->query($q)->result_array();
// 		    		pre($li); return;


// 		// ------- Listar comprobante IVA
// 		$fecha_inicio = $periodo . '-01';
// 		$fecha_fin = date("Y-m-d", strtotime($fecha_inicio . " +1 month"));

// 		$where = "
// 		fecha_emision >= '{$fecha_inicio}'
// 		AND fecha_emision < '{$fecha_fin}'
// 		AND (cod_tipo_registros_id=1 OR cod_tipo_registros_id=2)
// 		AND com_estado_id = 1
// 		AND comprobantes.clientes_id = {$id_cliente}
// 		";
// 		$inicio = microtime(true);
// 		// consulta
// 		$li_iva = $this->Request_model->grid('comprobantes',$where,'');
// 		// 		echo "Grid tardó: ".(microtime(true) - $inicio);    
// 		// 		return;

		// ------- Obtiene el último comprobante editado
		$q = "select max(timestamp) maximo from comprobantes where users_id = {$_SESSION['id_users']}";
		$re = $this->db->query($q)->result();
		$data['maximo'] = $re[0]->maximo;
		// ------- Resumen
		$q = "
		select
		 tr.name_cod_tipo_registros as tipo
		,format( sum(c.gravado_10), 0) as monto_imponible_al_10
		,format( sum(c.gravado_10)/1.1, 0) as iva_al_10
		,format( sum(c.gravado_5), 0)  as monto_imponible_al_5
		,format( sum(c.gravado_5)*20/21, 0)  as iva_al_5
		,format( sum(c.exento), 0)  as exento
		from
		 comprobantes c
		join cod_tipo_registros tr on c.cod_tipo_registros_id=tr.id_cod_tipo_registros
		where 1=1
		 and com_estado_id=1
		 and ( cod_tipo_registros_id=1 or cod_tipo_registros_id=2 )
		 and com_imp_iva_id=1
		 and substr(fecha_emision,1,7) = '{$periodo}'
		 and c.clientes_id = {$id_cliente}
		group by cod_tipo_registros_id";
		$data['resumen_iva'] = $this->db->query($q)->result_array();
		$data['comprobantes_iva'] = $li_iva;
		$data['comprobantes'] = $li;
		// ------ FRONT END
		$data['yield_data'] = $this->load->view($this->tabla.'/procesar',$data,true);
		//$data['yield_data'] = 'hola';
		$this->load->view('layout/index',$data);
	}
	public function edit($id='new'){
		$data['update'] = $this -> Request_model -> update();
		$data['formulario'] = $this->formulario($id);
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
		$fields['tabla']['action'] = URL.$this->tabla.'/show/'.$id;
		return formbasico($fields);
	}

}


