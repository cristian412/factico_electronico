<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Bot_telegram extends CI_Controller {

		private $token = TELEGRAM_TOKEN; 
		private $openai_api_key = OPENAI_KEY;
		private $apikey_set = APIKEY_SET;

		public function print_url_webhook(){
				$url = "https://api.telegram.org/bot".$this->token."/setWebhook?url=".URL."bot_telegram/webhook";
		}

		public function webhook(){
				$json = file_get_contents('php://input');
				$update = json_decode($json, true);
				file_put_contents(FCPATH . "telegram_log.txt", $json . PHP_EOL, FILE_APPEND);
				$this->procesar_update($update);
		}

		private function procesar_update($update){
				if (isset($update['callback_query'])) {
						$this->procesar_callback($update['callback_query']);
						return;
				}
				if (!isset($update['message'])) return;

				$message = $update['message'];
				if (isset($message['from']['is_bot']) && $message['from']['is_bot']) return;

				$chat_id = $message['chat']['id'];

				// 🔹 FOTO
				if (isset($message['photo'])) {

						$ruc   = $this->obtenerRucBase($chat_id);
						$libro = $this->obtenerLibro($chat_id);

						if(!$ruc){
								$this->send_message($chat_id, "⚠️ Primero registrá tu RUC.\nUsá /ruc 1234567-8");
								return;
						}

						if(!$libro){
								$this->send_message($chat_id, "⚠️ Primero seleccioná el libro.");
								return;
						}

						$file_id = end($message['photo'])['file_id'];
						$cache_file = FCPATH . "facturas/last_file_id_$chat_id.txt";
						if (file_exists($cache_file) && file_get_contents($cache_file) == $file_id) return;
						file_put_contents($cache_file, $file_id);
						$this->procesarFoto($chat_id, $file_id);
						return;
				}

				// 🔹 TEXTO
				if (isset($message['text'])) {
						$texto = trim($message['text']);
						if ($texto == "/start") {
								$this->send_message($chat_id, "Hola 👋 Enviame una foto de tu factura.");
								return;
						}

						// 🔹 Guardar RUC base
						if (stripos($texto, "/ruc") === 0) {

								$partes = explode(" ", $texto);
								if (!isset($partes[1])) {
										$this->send_message($chat_id, "Usá el formato:\n/ruc 1841145-2");
										return;
								}

								$ruc = trim($partes[1]);
								if (!preg_match('/^\d{5,8}-\d$/', $ruc)) {
										$this->send_message($chat_id, "❌ Formato inválido.\nEjemplo válido: 1841145-2");
										return;
								}

								file_put_contents(FCPATH . "facturas/ruc_base_$chat_id.txt", $ruc);

								// 🔹 Pide selección de libro
								$keyboard = [
										"inline_keyboard" => [
												[["text"=>"📘 Compras","callback_data"=>"libro_compras"]],
												[["text"=>"📗 Ventas","callback_data"=>"libro_ventas"]],
												[["text"=>"📥 Ingresos","callback_data"=>"libro_ingresos"]],
												[["text"=>"📤 Egresos","callback_data"=>"libro_egresos"]]
										]
								];

								$this->send_message_inline(
										$chat_id,
										"✅ RUC guardado:\n$ruc\n\nSeleccioná el libro:",
										$keyboard
								);

								return;
						}

						// 🔹 Cambiar libro vía comando
						if (stripos($texto, "/libro") === 0) {
								$partes = explode(" ", $texto);
								if (!isset($partes[1])) {
										$this->send_message($chat_id, "Usá:\n/libro compras|ventas|ingresos|egresos");
										return;
								}
								$libro = strtolower(trim($partes[1]));
								if (!in_array($libro, ["compras","ventas","ingresos","egresos"])) {
										$this->send_message($chat_id, "❌ Libro inválido.");
										return;
								}
								$this->guardarLibro($chat_id, $libro);
								$this->send_message($chat_id, "✅ Libro actualizado: " . strtoupper($libro));
								return;
						}

						// 🔹 Verifico si estoy editando un campo
						$edit_file = FCPATH . "facturas/editando_$chat_id.txt";
						if (file_exists($edit_file)) {

								$campo = file_get_contents($edit_file);
								unlink($edit_file);

								$temp_file = FCPATH . "facturas/temp/temp_$chat_id.json";
								if (!file_exists($temp_file)) {
										$this->send_message($chat_id, "No hay datos activos para editar.");
										return;
								}

								$datos = json_decode(file_get_contents($temp_file), true);

								$resultadoSET = $this->validarTimbradoSET($datos);
								$estadoSET = $resultadoSET['estado'] ?? 'ERROR';
								$montos = ["gravado_10","gravado_5","exento","total"];
								if ($estadoSET === "VALIDO" && !in_array($campo, $montos)) {
										$this->send_message($chat_id, "🟢 Timbrado válido, solo podés editar los montos.");
										return;
								}

								if (in_array($campo, $montos)) {
										$datos[$campo] = preg_replace('/[^0-9]/', '', $texto);
								} else {
										$datos[$campo] = $texto;
								}

								file_put_contents($temp_file, json_encode($datos));

								$mensajeSET = $resultadoSET['mensaje'] ?? 'Sin mensaje';
								$estadoSET  = $resultadoSET['estado'] ?? 'ERROR';
								$icono = $estadoSET==="VALIDO"?"🟢":($estadoSET==="INVALIDO"?"🔴":"🟡");
								$this->send_message($chat_id,"🔄 Campo actualizado.\n\n{$icono} Resultado SET: Estado: {$estadoSET} Mensaje: {$mensajeSET}");

								$this->mostrarResumenEditable($chat_id, $datos);
								return;
						}

						$this->send_message($chat_id, "Enviame una foto de factura 📸");
				}
		}

		private function guardarLibro($chat_id, $libro){
				file_put_contents(FCPATH . "facturas/libro_$chat_id.txt", $libro);
		}

		private function obtenerLibro($chat_id){
				$file = FCPATH . "facturas/libro_$chat_id.txt";
				if(file_exists($file)){
						return trim(file_get_contents($file));
				}
				return null;
		}

		private function obtenerRucBase($chat_id){
				$file = FCPATH . "facturas/ruc_base_$chat_id.txt";
				if(file_exists($file)){
						return trim(file_get_contents($file));
				}
				return null;
		}

		private function procesar_callback($callback){
				$chat_id = $callback['message']['chat']['id'];
				$data = $callback['data'];

				// 🔹 Selección de libro
				if (strpos($data, "libro_") === 0){
						$libro = str_replace("libro_","",$data);
						$this->guardarLibro($chat_id, $libro);
						$this->send_message($chat_id, "✅ Libro seleccionado: " . strtoupper($libro));
						$this->send_message($chat_id, "Ahora enviame la foto de la factura 📸");
						return;
				}

				$temp_file = FCPATH . "facturas/temp/temp_$chat_id.json";
				if (!file_exists($temp_file)) {
						$this->send_message($chat_id, "No hay datos activos.");
						return;
				}

				$json = file_get_contents($temp_file);
				$datos = json_decode($json, true);
        //$this->send_message($chat_id, "json:".$json);
      
				if ($data == "confirmar") {
						$resultadoSET = $this->validarTimbradoSET($datos);
						if (($resultadoSET['estado'] ?? '') !== "VALIDO") {
								$this->send_message($chat_id, "🔴 No se puede guardar. El timbrado no es válido en SET.");
								return;
						}
						$datos['fecha_emision'] = implode('-', array_reverse(explode('/', $datos['fecha_emision'] )));
						//$this->send_message($chat_id, "datos: ". $json);
						unset($datos['libro']);
						$update = $this->Request_model->update('comprobantes', $datos);
            
						unlink($temp_file);
						$this->send_message($chat_id, "✅ Factura guardada correctamente.");
						return;
				}

				if ($data == "cancelar") {
						unlink($temp_file);
						$this->send_message($chat_id, "❌ Cancelado.");
						return;
				}

				if ($data == "editar") {
						$resultadoSET = $this->validarTimbradoSET($datos);
						$estadoSET = $resultadoSET['estado'] ?? '';

						if ($estadoSET === "VALIDO") {
								$campos_editables = ["gravado_10", "gravado_5", "exento", "total"];
								$mensaje = "🟢 Timbrado VÁLIDO. Solo podés editar los montos:";
						} else {
								$campos_editables = array_diff(array_keys($datos), ["chatid","ruta_imagen","hash_habilitar"]);
								$mensaje = "🔴 Timbrado NO válido. Podés editar todos los campos:";
						}

						$keyboard = ["inline_keyboard"=>[]];
						foreach ($campos_editables as $key) {
								$keyboard["inline_keyboard"][] = [["text"=>"$key ($datos[$key])","callback_data"=>"campo_$key"]];
						}

						$this->send_message_inline($chat_id,$mensaje,$keyboard);
						return;
				}

				if (strpos($data, "campo_") === 0){
						$campo = str_replace("campo_","",$data);
						file_put_contents(FCPATH . "facturas/editando_$chat_id.txt",$campo);
						$this->send_message($chat_id,"Enviá el nuevo valor para: $campo");
						return;
				}
		}

		private function send_message($chat_id, $text){
				$url = "https://api.telegram.org/bot{$this->token}/sendMessage";
				$post = ["chat_id"=>$chat_id,"text"=>$text];
				file_get_contents($url . "?" . http_build_query($post));
		}

		private function send_message_inline($chat_id, $text, $keyboard){
				$url = "https://api.telegram.org/bot{$this->token}/sendMessage";
				$post = [
						"chat_id"=>$chat_id,
						"text"=>$text,
						"parse_mode"=>"Markdown",
						"reply_markup"=>json_encode($keyboard)
				];
				$options = ['http'=>['header'=>"Content-type: application/x-www-form-urlencoded\r\n",'method'=>'POST','content'=>http_build_query($post)]];
				file_get_contents($url,false,stream_context_create($options));
		}

		private function mostrarResumenEditable($chat_id, $datos){
				$texto = "🧾 *Factura detectada*\n\n";
				foreach ($datos as $key => $value) {
						if (in_array($key, ["chatid","ruta_imagen","hash_habilitar"])) continue;
						$texto .= "*$key:* " . ($value ?: 'null') . "\n";
				}
				$keyboard = [
						"inline_keyboard"=>[
								[["text"=>"✏️ Editar","callback_data"=>"editar"]],
								[["text"=>"✅ Confirmar","callback_data"=>"confirmar"],["text"=>"❌ Cancelar","callback_data"=>"cancelar"]]
						]
				];
				$this->send_message_inline($chat_id, $texto, $keyboard);
		}

		private function procesarFoto($chat_id, $file_id){
				$this->send_message($chat_id, "📥 Descargando imagen...");
				$info_url = "https://api.telegram.org/bot{$this->token}/getFile?file_id=$file_id";
				$info = json_decode(file_get_contents($info_url), true);
				if (!isset($info['ok']) || !$info['ok']) {
						$this->send_message($chat_id, "Error obteniendo imagen.");
						return;
				}

				$file_path = $info['result']['file_path'];
				$download_url = "https://api.telegram.org/file/bot{$this->token}/$file_path";
				$folder = FCPATH . "facturas/";
				if (!file_exists($folder)) mkdir($folder,0777,true);
				$local_file = $folder . "factura_" . time() . ".jpg";
				file_put_contents($local_file, file_get_contents($download_url));

				$this->send_message($chat_id, "🤖 Analizando con IA...");
				$datosIA = $this->procesarFacturaConOpenAI($local_file, $chat_id);
				if (!$datosIA || isset($datosIA['error'])) {
						$this->send_message($chat_id, "Error procesando con IA.");
						return;
				}

				$valores = [
						"chatid"=>$chat_id,
						"file_foto"=>$local_file,
						"identificador"=>$datosIA['identificador'] ?? '',
						"razon_social"=>$datosIA['razon_social'] ?? '',
						"fecha_emision"=>$datosIA['fecha_emision'] ?? '',
						"periodo"=>$datosIA['periodo'] ?? '',
						"timbrado"=>$datosIA['timbrado'] ?? '',
						"comprobante"=>$datosIA['numero_comprobante'] ?? '',
						"cliente_ruc"=>$datosIA['cliente_ruc'] ?? '',
						"cliente_razon_social"=>$datosIA['cliente_razon_social'] ?? '',
						"gravado_10"=>$datosIA['gravado_10'] ?? '0',
						"gravado_5"=>$datosIA['gravado_5'] ?? '0',
						"exento"=>$datosIA['exento'] ?? '0',
						"total"=>$datosIA['total'] ?? '0',
						"cod_condicion_venta_id"=>$datosIA['condicion_venta'] ?? '',
						"com_medio_generacion_id"=>$datosIA['medio_generacion'] ?? '',
						"hash_habilitar"=>"SI",
						"libro"=>$this->obtenerLibro($chat_id),
				];
				$valores['cod_tipo_registros_id'] = '2'; // default si es Compras
				// 🔹 Invertir proveedor/cliente si es VENTA
				if($valores['libro'] === 'ventas'){
						$temp_id   = $valores['identificador'];
						$temp_rs   = $valores['razon_social'];

						$valores['identificador'] = $valores['cliente_ruc'] ?? '';
						$valores['razon_social'] = $valores['cliente_razon_social'] ?? '';

						$valores['cliente_ruc'] = $temp_id;
						$valores['cliente_razon_social'] = $temp_rs;
						// default si es Compras
						$valores['cod_tipo_registros_id'] = '1'; 
				}
				$resultadoSET = $this->validarTimbradoSET($valores);
				$mensaje = $resultadoSET['mensaje'] ?? 'Sin mensaje';
				$estado  = $resultadoSET['estado'] ?? 'ERROR';
				$icono = $estado==="VALIDO"?"🟢":($estado==="INVALIDO"?"🔴":"🟡");
				$this->send_message($chat_id,"{$icono} Resultado SET: Estado: {$estado} Mensaje: {$mensaje}");

				file_put_contents(FCPATH . "facturas/temp/temp_$chat_id.json", json_encode($valores));
				$this->mostrarResumenEditable($chat_id, $valores);
		}
		private function procesarFacturaConOpenAI($local_file, $chat_id){
				if (!file_exists($local_file)) return [];

				$rucBase = $this->obtenerRucBase($chat_id);
				$imageData = base64_encode(file_get_contents($local_file));
				$instruccionRuc = "";
				if( $rucBase == '1841145-2' ){
						$rucBase.=$rucBase." y el cliente_razon es JUAN CARLOS FRETES OCAMPOS";
				}
				if( $rucBase == '2074335-1' ){
						$rucBase.=$rucBase." y el cliente_razon es GILDA AZURINA RIVEROS GONZALEZ";
				}
				if( $rucBase == '1591666-9' ){
						$rucBase.=$rucBase." y el cliente_razon es CRISTIAN RAMON AMARILLA CLOSS";
				}
				if( $rucBase == '1555181-4' ){
						$rucBase.=$rucBase." y el cliente_razon es ANTIA ISABEL LOPEZ GOMEZ";
				}
				if( $rucBase == '5148738-1' ){
						$rucBase.=$rucBase." y el cliente_razon es GERARDO JOSE ANTONIO GONZALEZ";
				}
				if( $rucBase == '3801906-0' ){
						$rucBase.=$rucBase." y el cliente_razon es DAVID ACOSTA";
				}      
			if($rucBase){
						$instruccionRuc = "
						REGLA ESPECIAL CLIENTE_RUC:
						- El RUC correcto del cliente es: $rucBase
						- Si el RUC detectado es muy similar, corregilo automáticamente al RUC correcto.
						- Si solo cambia el dígito verificador, usar el dígito del RUC correcto.
						- No inventar un RUC diferente.
						- Solo devolver un RUC distinto si en la imagen es claramente otro número completamente diferente.
						";
				}
			$prompt = "
					Extraé los siguientes campos de esta factura.
					Devuelve SOLO un JSON válido.
					No expliques nada.
					No inventes datos.
					Usa null si no existe.

					Reglas obligatorias:
					- fecha_emision estrictamente en formato dd/mm/yyyy
					- periodo: derivar de fecha_emision en formato YYYY-MM (ej: 2026-03)
					- timbrado: debe tener 8 caracteres, respetar el orden de los dígitos
					- condicion_venta: 1 si CONTADO, 2 si CREDITO
					- numero_comprobante: número de comprobante completo (ej: 001-001-0001234)

					Reglas obligatorias para medio_generacion:
					- devolver 1 (AUTOIMPRESORES) si TODA la factura fue generada digitalmente e impresa en una sola impresión,
						con tipografía uniforme, alineación perfecta y sin indicios de escritura manual ni diferencias de tinta.
					- devolver 3 (PREIMPRESOS) si el documento fue preimpreso en imprenta (formato base ya impreso) y luego
						completado manualmente o con otra impresión distinta.
							Indicadores de PREIMPRESOS:
									* escritura a mano
									* diferencias claras de tipografía
									* diferencias de tamaño de letra
									* tinta distinta en algunas secciones
									* datos agregados posteriormente sobre un formato ya impreso
					- Si existen partes manuscritas o campos completados posteriormente sobre un formulario ya impreso, devolver 3.
					- Si no hay evidencia clara de preimpreso, devolver 1.

					Reglas obligatorias para identificador (RUC del proveedor):
					- El RUC debe respetar estrictamente el formato paraguayo: numero-digito_verificador.
					- Si el RUC empieza con 800 corresponde a Persona Jurídica y debe tener 8 dígitos.
						De otro modo corresponde a Persona Física y debe llevar 7 dígitos.
					- No devolver RUC con cantidad incorrecta de dígitos.
					- Calcular correctamente el dígito verificador (DV) utilizando el algoritmo oficial paraguayo.
					- Si el DV detectado en la imagen es incorrecto, recalcularlo y devolver el DV correcto.
					- No inventar RUC. Si no se puede leer con claridad, devolver null.
					- identificador: devolver el identificador completo (con dígito verificador).
						Ejemplo: RUC 5458616-0 → identificador: 5458616

					$instruccionRuc

					Reglas para montos (gravado_10, gravado_5, exento, total):
					- Devolver solo números enteros sin puntos, comas ni símbolos.
					- Ejemplo: 1.500.000 → 1500000

					Campos a extraer:
					- identificador           (RUC proveedor con dígito verificador)
					- razon_social            (nombre/razón social del proveedor)
					- fecha_emision           (formato dd/mm/yyyy)
					- periodo                 (formato YYYY-MM, derivado de fecha_emision)
					- timbrado                (8 caracteres)
					- numero_comprobante      (número de comprobante completo)
					- cliente_ruc             (RUC del cliente con dígito verificador)
					- cliente_razon_social    (Nombre o razón social del cliente)
					- gravado_10              (entero sin formato)
					- gravado_5               (entero sin formato)
					- exento                  (entero sin formato)
					- total                   (entero sin formato)
					- condicion_venta         (1=CONTADO, 2=CREDITO)
					- medio_generacion        (1=AUTOIMPRESOR, 3=PREIMPRESO)
			";

				$payload = [
						"model"=>"gpt-4o",
						"messages"=>[
							["role"=>"user","content"=>[
									["type"=>"text","text"=>$prompt],
									["type"=>"image_url","image_url"=>
										["url"=>"data:image/jpeg;base64,$imageData"]
									]
								]
							]
						],
						"temperature"=>0,
						"response_format"=>["type"=>"json_object"]
				];

				$ch = curl_init("https://api.openai.com/v1/chat/completions");
				curl_setopt_array($ch,[
						CURLOPT_HTTPHEADER=>["Content-Type: application/json","Authorization: Bearer {$this->openai_api_key}"],
						CURLOPT_POST=>true,
						CURLOPT_RETURNTRANSFER=>true,
						CURLOPT_POSTFIELDS=>json_encode($payload)
				]);

				$response = curl_exec($ch);
				curl_close($ch);

				$jsonAI = json_decode($response,true);
				$content = $jsonAI['choices'][0]['message']['content'] ?? "{}";
				$parsed = json_decode($content,true);

				return is_array($parsed)?$parsed:[];
		}

		private function validarTimbradoSET($datos){
				$rucCompleto = $datos['identificador'] ?? '';
				if (!strpos($rucCompleto,'-')) return ["mensaje"=>"RUC inválido","estado"=>"ERROR"];
				list($ruc,$dv) = explode('-',$rucCompleto);
				$fecha = $datos['fecha_emision'] ?? '';
				// https://www.dnit.gov.py/documents/20123/209165/ESP_MAR_CP_SERVICIO_WEB_CONSULTA_PUBLICA.pdf/
				$url = "https://servicios.set.gov.py/EsetApiWS/ApiWS/validezDocumentoTimbrado?".
						"apiKey={$this->apikey_set}".
						"&ruc={$ruc}".
						"&dv={$dv}".
						"&numero_timbrado={$datos['timbrado']}".
						"&tipo_documento=1".
						"&numero_documento={$datos['comprobante']}".
						"&fecha_expedicion={$fecha}".
						"&medio_generacion={$datos['com_medio_generacion_id']}";
				$ch = curl_init();
				curl_setopt($ch,CURLOPT_URL,$url);
				curl_setopt($ch,CURLOPT_RETURNTRANSFER,true);
				$response = curl_exec($ch);
				curl_close($ch);
				// 🔹 Guardar debug
				file_put_contents(FCPATH."set_debug.txt", date("Y-m-d H:i:s") . " - ChatID: {$datos['chatid']}\n{$url}\n{$response}\n\n", FILE_APPEND);
				$data = json_decode($response,true);
				return is_array($data)?$data:["mensaje"=>"Error SET","estado"=>"ERROR"];
		}

}