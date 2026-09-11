<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Ruc extends CI_Controller {

	private $tabla = 'cod_tipo_registros';

	public function consultar_timbrado(){
		$ruc = $this->uri->segment(3);
		$dv = $this->uri->segment(4);
		$timbrado = $this->uri->segment(5);
		$comprobante = $this->uri->segment(6);
		$dia = $this->uri->segment(7);
		$mes = $this->uri->segment(8);
		$ano = $this->uri->segment(9);
		$medio_generacion = $this->uri->segment(10);
		$fecha = $dia.'/'.$mes.'/'.$ano;
		$apiKey = '597c2a0bb86a5052f1dc9fd70479b293--ecf19272972cea151d4ccbbdc87250a548c9f123';
		$url = "https://servicios.set.gov.py/EsetApiWS/ApiWS/validezDocumentoTimbrado?";
		$url.= "apiKey={$apiKey}&ruc={$ruc}&dv={$dv}&numero_timbrado={$timbrado}&tipo_documento=1";
		$url.= "&numero_documento={$comprobante}&fecha_expedicion={$fecha}&medio_generacion={$medio_generacion}";
		$ch = curl_init();
		curl_setopt($ch, CURLOPT_URL, $url); 
		curl_setopt($ch, CURLOPT_RETURNTRANSFER, true); 
		curl_setopt($ch, CURLOPT_HEADER, 0); 
		$data = curl_exec($ch); 
		curl_close($ch);
		header("Content-type: application/json;charset=utf-8");
		print  $data;
	}
	public function consultar_ruc($ruc){
		$ruc_nro = $ruc;
		$dv_var = '';
		if( strstr($ruc,'-') ){
			$a = explode('-',$ruc);
			$ruc_nro = $a[0];
			$dv = $a[1];
			$dv_var = "and dv={$dv}";
		}
		$li = $this->db->query("select * from ruc where ruc = '{$ruc_nro}' {$dv_var} limit 1")->result();
		header("Content-type: application/json;charset=utf-8");
		print  json_encode($li, JSON_UNESCAPED_UNICODE );
	}
	public function importar(){
		/*
		set_time_limit(0);
		ini_set("memory_limit",-1);
		echo '- Se inicia el proceso<br> ';
		$archivo = file_get_contents( FCPATH.'content/ruc/rucpj.txt');
		$array = explode("\n",$archivo);
		echo '<br>Cantidad: '.count($array);
		$i = 0;
		foreach( $array as $value ){
			$row = explode("|",$value);
			if( count($row) > 0 ){
				$ruc = $row[0];
				$nombre = $row[1];
				$nombre = str_replace(["'"],["’"],$nombre);
				if( strpos($nombre,',') ){
					$a = explode(',',$nombre);
					$nombre = trim($a[1]).' '.trim($a[0]);
				} 
				$dv = $row[2];
				$anterior = preg_replace('/[^A-Za-z0-9]/', '', $row[3]);
				$estado = $row[4];
				$q = "INSERT INTO `ruc` (`ruc`, `nombre`, `dv`, `anterior`, `estado`) 
				VALUES ('{$ruc}', '{$nombre}', '{$dv}', '{$anterior}', '{$estado}');";
				$this->db->query($q);
				echo '<br>'.$i.' - Insertado';
				$i++;
			};
		}
		*/
		// 		$files = scandir(FCPATH.'content/ruc/');
		// 		foreach($files as $v):
		// 			if($v!='.' and $v!='..'){
		// 			}
		// 		endforeach;
	}
}


