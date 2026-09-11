<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Preferences extends CI_Controller {

	private $tabla = 'clientes';

	public function index(){
		$data['content'] = $this->load->view('preferences/index');
		$data['menu']   = $this -> load -> view('layout/menu_cliente',[],true);
		$this->load->view('layout/index', $data);
	}
	public function password_reset(){
		if( !isset($_SESSION['id_users']) ) {
			header('location:'.URL.'account?v=session_expired');
			exit;
		}
		if( $this->input->post('pass') ):
			$pass    = $this->db->escape($this->input->post('pass'));
			$valor = sha1(SALT.$pass);
			$q = "UPDATE users SET password = '{$valor}' where id_users = '{$_SESSION['id_users']}' ";
			$this -> db->query($q);
			$data['content'] = '<p>password actualizado con éxito</p>';
			$data['menu']   = $this -> load -> view('layout/menu_cliente',[],true);
			$this->load->view('layout/index', $data);
		else:
			$data['content'] = $this->load->view('preferences/password_reset',[],true);
			$data['menu']   = $this -> load -> view('layout/menu_cliente',[],true);
			$this->load->view('layout/index', $data);
		endif;
	}
	public function edit($id='new'){
		$data['formulario'] = $this->formulario($id);
		$data['content'] = $this->load->view($this->tabla.'/edit',$data);
		$this->load->view('layout/index', $data);
	}
	private function formulario($id='new'){
		$fields = $this->model->form($this->tabla,$id);
		$fields['texto_cpc']['col'] = 12;
		return formbasico($fields,'','',1);
	}
}

