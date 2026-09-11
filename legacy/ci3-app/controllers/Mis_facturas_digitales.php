<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Mis_facturas_digitales extends CI_Controller {

	private $tabla = 'comprobantes';

	public function index(){
		$q = "
		select
		substr(fecha_emision,1,7) as periodo,
		substr(fecha_emision,1,4) as anho,
		CASE
				WHEN substr(fecha_emision,6,2) = 01 THEN 'Enero'
				WHEN substr(fecha_emision,6,2) = 02 THEN 'Febrero'
				WHEN substr(fecha_emision,6,2) = 03 THEN 'Marzo'
				WHEN substr(fecha_emision,6,2) = 04 THEN 'Abril'
				WHEN substr(fecha_emision,6,2) = 05 THEN 'Mayo'
				WHEN substr(fecha_emision,6,2) = 06 THEN 'Junio'
				WHEN substr(fecha_emision,6,2) = 07 THEN 'Julio'
				WHEN substr(fecha_emision,6,2) = 08 THEN 'Agosto'
				WHEN substr(fecha_emision,6,2) = 09 THEN 'Setiembre'
				WHEN substr(fecha_emision,6,2) = 10 THEN 'Octubre'
				WHEN substr(fecha_emision,6,2) = 11 THEN 'Noviembre'
				WHEN substr(fecha_emision,6,2) = 12 THEN 'Diciembre'
		END AS mes,
		count(*) as cantidad
		from
		comprobantes
		where 1=1
		and clientes_id={$_SESSION['clientes_id']}
		group by substr(fecha_emision,1,7)
		order by substr(fecha_emision,1,7)
		";
		$data['periodos'] = $this->db->query($q)->result();
		$data['yield_data'] = $this->load->view('mis_facturas_digitales/index',$data,true);
		$this->load->view('layout/index',$data);
	}
	public function periodo($id='2023-01'){
		$where = "comprobantes.clientes_id={$_SESSION['clientes_id']} and substr(comprobantes.fecha_emision,1,7) = '{$id}'";
		$lista = $this -> Request_model -> grid($this->tabla,$where);
		unset($lista['columna']['ocr']);
		unset($lista['columna']['id_comprobantes']);
		unset($lista['columna']['cod_tipo_comprobante']);
		unset($lista['columna']['cod_tipoidentificador']);
		unset($lista['columna']['gravado_5']);
		unset($lista['columna']['gravado_10']);
		unset($lista['columna']['exento']);
		unset($lista['columna']['timbrado']);
		unset($lista['columna']['cod_tipoidentificador']);
		unset($lista['columna']['clientes']);
		unset($lista['columna']['com_mon_extr']);
		unset($lista['columna']['com_imp_iva']);
		unset($lista['columna']['com_imp_ire']);
		unset($lista['columna']['com_imp_irp']);
		unset($lista['columna']['com_no_imputa']);
		unset($lista['columna']['file_foto']);
		unset($lista['columna']['timestamp']);
		unset($lista['columna']['users']);
		$lista['columna']['cod_tipo_registros']['label'] = 'Tipo';
		$lista['columna']['identificador']['label'] = 'RUC';
		$lista['columna']['cod_condicion_venta']['label'] = 'CondVenta';
		$data['lista']  = listasimple($lista);
		$data['yield_data'] = $this->load->view('mis_facturas_digitales/periodo',$data,true);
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
		return formbasico($fields);
	}

}


