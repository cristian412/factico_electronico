<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Vencimientos extends CI_Controller {

	private $tabla = 'cod_tipo_registros';

	public function index(){
		$q = "SELECT * FROM clientes where cliente_estado_id=2";
		$li = $this->db->query($q)->result();
		$data['clientes'] = $li;
		$data['yield_data'] = $this->load->view('vencimientos/index',$data,true);
		$this->load->view('layout/index',$data);
	}

}


