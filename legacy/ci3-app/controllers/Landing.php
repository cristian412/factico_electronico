<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Landing extends CI_Controller {

	private $tabla = 'ciudades';

	public function index(){
		$data = [];
		$this->load->view('landing/index',$data);
	}

}


