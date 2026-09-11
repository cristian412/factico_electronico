<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Account extends CI_Controller{

	function __construct(){
		parent::__construct();
		$this->load->model('Request_model');
		$this->load->library('session');
	}
	public function index(){
			session_destroy();
		$this->load->view('layout/login',[]);
	}
	public function prueba(){
		pre($_GET);
		$id        = '14';
		$timestamp = '2021-12-23 05:42:48';
		pre(['salt: ' => SALT]);
		$valor = sha1($id.$timestamp);
		pre(['hash id + timestamp sha 256: ' => URL.'account/validate?u=14&hash='.$valor]);
	}
	public function activate(){
		if( $this->input->get('v') and $this->input->get('hash') ):
			$usuario  = $this->db->escape($this->input->get('v'));
			$hash   = $this->db->escape($this->input->get('hash'));
			$q = "SELECT * from users where id_users={$usuario}";
			$r = $this->db->query($q)->result();
			if( count($r) == 1 ){
				$user = $r[0];
				$valor = sha1($user->id_users.$user->timestamp);
// 				pre($user);
// 				pre($valor);
// 				pre($hash);
				if( "'".$valor."'" == $hash ){
					$this->db->query("UPDATE users SET validate = 1 where id_users={$usuario}");
					foreach ($r[0] as $key => $value)
						$this->session->set_userdata($key, $value);
					//$tables = $this -> Tables_model -> table_name();
          $q = "SELECT table_name FROM information_schema.tables WHERE table_schema = '".DATABASE."'";
          $tables = $this->db->query($q)->result_array();
					$this->session->set_userdata('tables', $tables);
					$this->session->set_userdata('login',true);
					$this->session->set_userdata('inicio', ( date('Y-m-d G:i:s', strtotime('+2 hours')) ) );
					//pre($_SESSION); return;
					if( $this->input->get('reset_password') ){
						redirect( URL.'preferences/password_reset' );
					}else{
						redirect( URL.'?activated' );
					}
				}  
			}else{
				echo 'not set';
			}
		
		endif;
	}
	public function register(){
		$this->load->view('layout/register');
		
	}
	public function password_reset(){
		if( $this->input->get('message') ){
			if( $this->input->post('email') ):
				$email   = $this->db->escape($this->input->post('email'));
				$q = "SELECT * from users where email={$email}";
				$r = $this->db->query($q)->result();
				if( count($r) == 0 ){
					$data['message'] = 'Lo lamentamos. El email no existe.';
					$this->load->view('layout/reset',$data);
				}else{
					$q = "SELECT * FROM users where email= {$email}";
					$r = $this->db->query($q)->result();
					$valor = sha1($r[0]->id_users.$r[0]->timestamp);
					email_reset_password($r[0]->email, $r[0]->id_users, $valor );
				}
			endif;
			$this->load->view('layout/reset_message');
		}else{
			$this->load->view('layout/reset');
		}
		
	}

	public function register_check(){
		if( $this->input->post('nombre_usuario') and $this->input->post('user') and $this->input->post('pass') ):
			$nombre  = $this->db->escape($this->input->post('nombre_usuario'));
			$email   = $this->db->escape($this->input->post('user'));
			$celular    = $this->db->escape($this->input->post('celular'));
			$pass    = $this->db->escape($this->input->post('pass'));
			$pass_sha = sha1(SALT.$pass);
			$q = "SELECT * from users where email={$email} and password='{$pass_sha}'";
			$r = $this->db->query($q)->result();
			if( count($r)>0 ){
				$data['message'] = 'Lo lamentamos. El usuario ya está registrado.';
				$this->load-> view('layout/register',$data);
			}else{
				// --- insertar cliente nuevo
				$this->db->query("insert into clientes (razon_social) values ({$nombre})");
				$re = $this->db->query("select max(id_clientes) as maximo from clientes")->result();
				$max = $re[0]->maximo;
				$q = "INSERT INTO users (username, password, email, clientes_id) values ({$nombre},'{$pass_sha}', {$email}, {$max}) ";
				$data['insert'] = $this -> db->query($q);
				$q = "SELECT * FROM users where email= {$email}";
				$r = $this->db->query($q)->result();
				$valor = sha1($r[0]->id_users.$r[0]->timestamp);
				email_validate_user($r[0]->email, $r[0]->id_users, $valor );
				$this->load-> view('layout/thanks',$data);
			}
		endif;
	}
	public function thanks(){
		return view('layout/thanks');
	}
	public function check(){
		if( $this->input->post('email') and $this->input->post('pass') ):
			$usuario  = $this->db->escape($this->input->post('email'));
			$pass     = $this->db->escape($this->input->post('pass'));
			$pass_sha = sha1(SALT.$pass);
			$q = "SELECT * from users where email={$usuario} and ( password='{$pass_sha}' or password={$pass} )";
			//pre($q); return;
			$r = $this->db->query($q)->result();
			if( count($r) == 1 ){
				foreach ($r[0] as $key => $value) 
						$this->session->set_userdata($key, $value);
				$q = "SHOW TABLES";
				$re = $this -> db->query($q)->result_array();
				foreach( $re as $value) $tables[] = $value['Tables_in_'.DATABASE];
				$this->session->set_userdata('tables', $tables);
				$this->session->set_userdata('inicio', ( date('Y-m-d G:i:s', strtotime('+2 hours')) ) );
				redirect( URL );
			}else{
				// TODO:  insertar intentos
				$valores = [];
				$data['message'] = 'USUARIO O PASSWORD INCORRECTO.';
				$this->load->view('layout/login',$data);
			}
		endif;
	}
}
