<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Comprobantes_cargar extends CI_Controller {

	private $tabla = 'comprobantes';

	public function index($string){
		echo 'comprobantes index controller';
	}
	private function entero($string){
		return preg_replace('/[^0-9]/', '', $string);
	}	
	public function mostrar_pdf($archivo){
		echo '
		<embed
			src="'.URL.'content/cargar/'.$archivo.'.pdf?v='.date('H-i-s-u').'#toolbar=1&navpanes=1&scrollbar=1"
			type="application/pdf"
			frameBorder="0"
			scrolling="auto"
			height="1100"
			width="100%"
		></embed>
		';
	}
	public function separar_jpg($archivo){
		$filename = FCPATH.'content/cargar/'.$archivo.'.jpg';
		$src_im = imagecreatefromjpeg($filename);
		$dst_im = imagecreatetruecolor(850, 3512);
		$white = imagecolorallocate($dst_im, 255, 255, 255);
		imagefill($dst_im, 0, 0, $white);
		//imagecopy($dest, $src, $dst_x, $dst_y, $src_x, $src_y, $src_w, $src_h);
		imagecopy($dst_im, $src_im, 0, 0, 0, 0, 850, 3512);
		imagejpeg($dst_im, str_replace(".jpg", "_1.jpg", $filename));
		imagecopy($dst_im, $src_im, 0, 0, 850, 0, 850, 3512);
		imagejpeg($dst_im, str_replace(".jpg", "_2.jpg", $filename));
		imagecopy($dst_im, $src_im, 0, 0, 1700, 0, 850, 3512);
		imagejpeg($dst_im, str_replace(".jpg", "_3.jpg", $filename));
	}
	private function insertar($new,$id_cliente,$fecha,$periodo,$tipo){
		$com_categoria_id = 11;
		if( $tipo ==1 ) $com_categoria_id = 3606;
		$q = "INSERT INTO comprobantes (id_comprobantes,clientes_id,fecha_emision,periodo,cod_tipo_registros_id, com_categoria_id) 
		values ({$new},{$id_cliente},'{$fecha}','{$periodo}',{$tipo},{$com_categoria_id})";
		$this->db->query($q);
		return '<br>-- Nuevo comprobante: '.$new;
	}
	public function eliminar($archivo){
		set_time_limit(0);
		ini_set("memory_limit",-1);
		$pdfAbsolutePath = FCPATH.'content/cargar/'.$archivo.'.pdf';
		$re ='<br>-- Inicia el proceso<br>';
		unlink($pdfAbsolutePath);
		$re.='<br>-- Eliminado: '.$archivo.'<br>';
		$re.='<br>-- Finaliza el proceso<br>';
		print $re;
	}

	public function pdf($archivo) {
			// Solo si tienes GD instalado
			if (!extension_loaded('gd')) {
					die('GD no está disponible');
			}
			echo '<br>Inicio de proceso';
			// extraer partes 1001202607C
			$cliente = substr($archivo, 0, 4);
			$anio    = substr($archivo, 4, 4);
			$mes     = substr($archivo, 8, 2);
			$tipo    = substr($archivo, 10, 1);
			$fecha   = $anio.'-'.$mes.'-01';
            $periodo = $anio.'-'.$mes;
			$mapaTipos = ['V' => 1,'C' => 2,'I' => 3,'E' => 4 ];
			$tipoValor = $mapaTipos[$tipo] ?? null;

        log_message('debug', 'cliente: ' . print_r($cliente, true));
        log_message('debug', 'anio: ' . print_r($anio, true));
        log_message('debug', 'mes: ' . print_r($mes, true));
        log_message('debug', 'tipoValor: ' . $tipoValor );

			$pdfPath = FCPATH.'content/cargar/'.$archivo.'.pdf';
			// Usar imagick SOLO para contar páginas
			$im = new Imagick();
			$im->pingImage($pdfPath);
			$pages = $im->getNumberImages();
			$im->destroy();

			// Para convertir PDF a imagen, usar command line:
			for ($i = 0; $i < $pages; $i++) {
					$new = $this->_getNextId();
					$output = FCPATH.'content/files/comprobantes/file_foto/'.$new.'.jpg';
					// ImageMagick vía línea de comandos (más eficiente)
					$cmd = "convert -density 100 '{$pdfPath}[{$i}]' " .
								 "-quality 75 -resize 1500x1500 '{$output}'";
					exec($cmd, $output, $status);
					if ($status === 0) {
							$this->insertar($new, $cliente, $fecha, $periodo, $tipoValor);
							echo '<br>Creado: '.$new;
					}
			}
 			unlink($pdfPath);
			echo '<br>Fin de proceso';
	}
	/**
	 * 🔥 Obtener número de páginas de forma LIGERA
	 */
	private function _getPageCount($pdfPath) {
			try {
					$im = new Imagick();
					// ⚠️ IMPORTANTE: No cargar imágenes, solo metadata
					$im->pingImage($pdfPath);
					$count = $im->getNumberImages();
					$im->clear();
					$im->destroy();
					return $count;
			} catch (Exception $e) {
					log_message('error', 'Error contando páginas: ' . $e->getMessage());
					return 0;
			}
	}

	/**
	 * 🔥 Obtener siguiente ID de forma más eficiente
	 */
	private function _getNextId() {
			$result = $this->db->query("SELECT COALESCE(MAX(id_comprobantes), 0) + 1 as maximo FROM comprobantes LIMIT 1")
					->row();
			return $result->maximo ?? 1;
	}

	/**
	 * 🔥 FUNCIÓN CLAVE: Procesar UNA página PDF
	 */
	private function _procesarPagina($pdfPath, $pageNum, $newId) {
			$image = null;

			try {
					$image = new Imagick();

					// 🔥 CONFIGURACIÓN OPTIMIZADA PARA HOSTING COMPARTIDO
					$image->setResourceLimit(Imagick::RESOURCETYPE_MEMORY, 64);    // Reducido a 64MB
					$image->setResourceLimit(Imagick::RESOURCETYPE_MAP, 128);       // Reducido
					$image->setResourceLimit(Imagick::RESOURCETYPE_DISK, 512);      // Reducido

					// Resolución más baja (100 en lugar de 150)
					$image->setResolution(100, 100);

					// CLAVE: Leer solo la página especificada con índice
					$url = $pdfPath . '[' . $pageNum . ']';
					$image->readImage($url);

					// 🔥 OPERACIONES DE IMAGEN OPTIMIZADAS
					$image->setImageFormat("jpg");
					$image->setCompressionQuality(75); // Reducido de 80
					$image->setImageCompression(Imagick::COMPRESSION_JPEG);

					// Remover perfiles de color innecesarios
					$image->stripImage();

					// Redimensionar antes de recortar (más eficiente)
					$image->resizeImage(1500, 1500, Imagick::FILTER_TRIANGLE, 1, true); // Reducido y TRIANGLE es más rápido

					// Recorte opcional (comentar si es lento)
					// $image->trimImage(0);

					// Guardar imagen
					$outputPath = FCPATH . 'content/files/comprobantes/file_foto/' . $newId . '.jpg';

					// Crear carpeta si no existe
					if (!is_dir(dirname($outputPath))) {
							mkdir(dirname($outputPath), 0755, true);
					}

					$image->writeImage($outputPath);

					return true;

			} catch (Exception $e) {
					log_message('error', 'Error procesando página ' . $pageNum . ': ' . $e->getMessage());
					return false;

			} finally {
					// 🔥 SIEMPRE liberar recursos
					if ($image !== null) {
							try {
									$image->clear();
									$image->destroy();
							} catch (Exception $e) {
									// Ignorar errores en destrucción
							}
					}
			}
	}  

}