<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Home extends CI_Controller {

	public function index(){
		if( !isset($_SESSION['id_users']) ) redirect(URL.'account');
		if( $_SESSION['clientes_id'] == 1 ){
			$data['tables'] = [];
			$data['yield_data'] = $this->load->view('home/index',$data,true);
		}else{
			// ---- resumen x categoria
			$q = "
				SELECT
				format(SUM(c.total),0,0) as total,
				ct.nombre_tipo
				from
				comprobantes c
				join com_categoria cc on c.com_categoria_id=cc.id_com_categoria
				join com_categoria_tipo ct on cc.com_categoria_tipo_id=ct.id_com_categoria_tipo
				where 
				c.clientes_id=1001
				and substr(c.fecha_emision,1,7) = '2022-12'
				group by ct.id_com_categoria_tipo
			";
			$li = $this->db->query($q)->result_array();
			$data['resumen_x_categoria'] = listasimple($li,'');
			$data['tables'] = [];
			$data['yield_data'] = $this->load->view('client_area/index',$data,true);	
		}
		$this->load->view(LAYOUT.'index',$data);
	}
}
