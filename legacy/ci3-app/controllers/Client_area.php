<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Client_area extends CI_Controller {

	private $tabla = 'clientes';

	public function index(){
		$data['update'] = $this -> Request_model -> update();
		$data['menu']   = $this -> load -> view('layout/menu_cliente',[],true);
		$data['yield_data'] = $this->load->view('account/index',$data,true);
		$this->load->view('layout/index',$data);
	}
	public function show($id){
		$data['update'] = $this -> Request_model -> update();
		$data['yield_data'] = $this->load->view($this->tabla.'/show',$data,true);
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
}


