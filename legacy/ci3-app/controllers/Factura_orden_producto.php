<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Factura_orden_producto extends CI_Controller {

	private $tabla = 'factura_orden_producto';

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


