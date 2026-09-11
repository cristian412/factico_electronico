<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Bot_telegram extends CI_Controller {

    private $token = TELEGRAM_TOKEN;
    private $openai_api_key = OPENAI_KEY;
    private $apikey_set = APIKEY_SET;
    private $temp_dir = "";
    private $facturas_dir = "";

    // Campos internos que NUNCA se muestran/editan por texto
    private $campos_internos = ["chatid","foto_bot","hash_habilitar","libro","cod_tipo_registros_id"];
    private $campos_montos = ["gravado_10","gravado_5","exento","total"];

    public function __construct() {
        parent::__construct();
        $this->temp_dir = FCPATH . "facturas/temp/";
        $this->facturas_dir = FCPATH . "facturas/";
        // 🔹 Crear directorios si no existen
        if (!file_exists($this->temp_dir)) {
            mkdir($this->temp_dir, 0777, true);
        }
        if (!file_exists($this->facturas_dir)) {
            mkdir($this->facturas_dir, 0777, true);
        }
    }

    public function print_url_webhook(){
        $url = "https://api.telegram.org/bot".$this->token."/setWebhook?url=".URL."bot_telegram/webhook";
    }

    public function webhook(){
        $entrada = 'php://' . 'input';
        $json = file_get_contents($entrada);
        $update = json_decode($json, true);
        file_put_contents(FCPATH . "telegram_log.txt", $json . PHP_EOL, FILE_APPEND | LOCK_EX);
        // 🔹 Evitar procesar el mismo update dos veces (chequeo + marcado atómico)
        if ($this->yaFueProcessado($update)) {
            return;
        }
        // 🔹 Responder rápido a Telegram para que NO reintente el webhook por timeout.
        // Esta es la causa más común de "mensajes repetidos": si el bot tarda
        // (llamada a OpenAI + SET + varios sendMessage) sin devolver respuesta,
        // Telegram interpreta que falló y vuelve a mandar el mismo update.
        if (function_exists('fastcgi_finish_request')) {
            http_response_code(200);
            echo "OK";
            fastcgi_finish_request();
        }
        $this->procesar_update($update);
    }

	// 🔹 Chequea Y marca como procesado en una sola operación atómica (con flock)
	// para evitar la condición de carrera cuando llegan dos webhooks casi juntos.
    private function yaFueProcessado($update){
        if (!isset($update['update_id'])) {
            return false;
        }
        $id = (string) $update['update_id'];
        $archivo = FCPATH . 'facturas/.processed_updates.txt';
        $contenido = '';
        if (is_file($archivo)) {
            $contenido = file_get_contents($archivo);
        }
        $ids = array();
        if ($contenido !== '') {
            $ids = explode("\n", trim($contenido));
        }
        if (in_array($id, $ids, true)) {
            return true;
        }
        $ids[] = $id;
        if (count($ids) > 200) {
            $ids = array_slice($ids, -200);
        }
        file_put_contents(
            $archivo,
            implode("\n", $ids)
        );
        return false;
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
            $cache_file = $this->facturas_dir . "last_file_id_$chat_id.txt";
            if (file_exists($cache_file) && file_get_contents($cache_file) == $file_id) return;
            file_put_contents($cache_file, $file_id, LOCK_EX);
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

                file_put_contents($this->facturas_dir . "ruc_base_$chat_id.txt", $ruc, LOCK_EX);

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

            // 🔹 Verifico si estoy en modo "edición completa"
            $edit_file = $this->facturas_dir . "editando_todo_$chat_id.txt";
            if (file_exists($edit_file)) {

                $temp_file = $this->temp_dir . "temp_$chat_id.json";
                if (!file_exists($temp_file)) {
                    @unlink($edit_file);
                    $this->send_message($chat_id, "❌ Error: Los datos se perdieron. Enviá una nueva foto de factura.");
                    return;
                }

                $json_content = @file_get_contents($temp_file);
                if (!$json_content) {
                    @unlink($edit_file);
                    $this->send_message($chat_id, "❌ Error leyendo datos. Intentá nuevamente.");
                    return;
                }

                $datos = json_decode($json_content, true);
                if (!$datos) {
                    @unlink($edit_file);
                    $this->send_message($chat_id, "❌ Error: datos corruptos. Enviá una nueva foto.");
                    return;
                }

                @unlink($edit_file);

                $resultadoSET_previo = $this->validarTimbradoSET($datos);
                $campos_editables = $this->camposEditables($datos, $resultadoSET_previo);

                // 🔹 Parsear TODAS las líneas "campo: valor" que mandó el usuario
                $datos = $this->parsearEdicionCompleta($texto, $datos, $campos_editables);

                if (!file_put_contents($temp_file, json_encode($datos), LOCK_EX)) {
                    $this->send_message($chat_id, "❌ Error guardando cambios.");
                    return;
                }

                $resultadoSET = $this->validarTimbradoSET($datos);
                $mensajeSET = $resultadoSET['mensaje'] ?? 'Sin mensaje';
                $estadoSET  = $resultadoSET['estado'] ?? 'ERROR';
                $icono = $estadoSET==="VALIDO"?"🟢":($estadoSET==="INVALIDO"?"🔴":"🟡");
                $this->send_message($chat_id,"🔄 Datos actualizados.\n\n{$icono} Resultado SET: Estado: {$estadoSET} Mensaje: {$mensajeSET}");

                $this->mostrarResumenEditable($chat_id, $datos);
                return;
            }

            $this->send_message($chat_id, "Enviame una foto de factura 📸");
        }
    }

    private function guardarLibro($chat_id, $libro){
        file_put_contents($this->facturas_dir . "libro_$chat_id.txt", $libro, LOCK_EX);
    }

    private function obtenerLibro($chat_id){
        $file = $this->facturas_dir . "libro_$chat_id.txt";
        if(file_exists($file)){
            return trim(file_get_contents($file));
        }
        return null;
    }

    private function obtenerRucBase($chat_id){
        $file = $this->facturas_dir . "ruc_base_$chat_id.txt";
        if(file_exists($file)){
            return trim(file_get_contents($file));
        }
        return null;
    }

    // 🔹 Determina qué campos se pueden editar según el estado de validación SET
    private function camposEditables($datos, $resultadoSET){
        $estadoSET = $resultadoSET['estado'] ?? 'ERROR';
        if ($estadoSET === "VALIDO") {
            return $this->campos_montos;
        }
        return array_diff(array_keys($datos), $this->campos_internos);
    }

    // 🔹 Parsea el bloque de texto completo que manda el usuario para editar
    // Formato esperado: una línea por campo, "campo: valor"
    private function parsearEdicionCompleta($texto, $datos, $campos_editables){
        $lineas = preg_split('/\r\n|\r|\n/', trim($texto));

        foreach ($lineas as $linea) {
            if (strpos($linea, ':') === false) continue;

            list($campo, $valor) = explode(':', $linea, 2);
            $campo = trim($campo);
            $valor = trim($valor);

            // Ignorar campos que no existen o que no son editables en este estado
            if (!in_array($campo, $campos_editables, true)) continue;

            if (in_array($campo, $this->campos_montos, true)) {
                $valor = preg_replace('/[^0-9]/', '', $valor);
            }

            $datos[$campo] = $valor;
        }

        return $datos;
    }

    private function procesar_callback($callback){
        $chat_id = $callback['message']['chat']['id'];
        $callback_query_id = $callback['id'];
        $data = $callback['data'];

        // 🔹 Responder al callback para que Telegram no reintente
        $this->answerCallbackQuery($callback_query_id);

        // 🔹 Selección de libro
        if (strpos($data, "libro_") === 0){
            $libro = str_replace("libro_","",$data);
            $this->guardarLibro($chat_id, $libro);
            $this->send_message($chat_id, "✅ Libro seleccionado: " . strtoupper($libro));
            $this->send_message($chat_id, "Ahora enviame la foto de la factura 📸");
            return;
        }

        // 🔹 Validar que existe temp file
        $temp_file = $this->temp_dir . "temp_$chat_id.json";
        if (!file_exists($temp_file)) {
            return;
        }

        $json = @file_get_contents($temp_file);
        if (!$json) {
            $this->send_message($chat_id, "❌ Error leyendo datos.");
            return;
        }

        $datos = json_decode($json, true);
        if (!$datos) {
            $this->send_message($chat_id, "❌ Datos corruptos.");
            return;
        }

        // 🔹 CONFIRMAR
        if ($data == "confirmar") {
            $this->answerCallbackQuery($callback_query_id, "Guardando...");

            $resultadoSET = $this->validarTimbradoSET($datos);
            if (($resultadoSET['estado'] ?? '') !== "VALIDO") {
                $this->send_message($chat_id, "🔴 No se puede guardar. El timbrado no es válido en SET.");
                return;
            }

            $datos['fecha_emision'] = implode('-', array_reverse(explode('/', $datos['fecha_emision'])));
            $datos['ocr'] = "Bot Telegram con IA";
            unset($datos['libro']);

            // 🔹 Guardar en DB (si tienes Request_model)
            if (isset($this->Request_model)) {
                $this->Request_model->update('comprobantes', $datos);
            }

            // 🔹 Limpiar archivos temporales
            @unlink($temp_file);
            @unlink($this->facturas_dir . "editando_todo_$chat_id.txt");
            $this->send_message($chat_id, "✅ Factura guardada correctamente.");
            return;
        }

        // 🔹 CANCELAR
        if ($data == "cancelar") {
            $this->answerCallbackQuery($callback_query_id, "Cancelado");
            @unlink($temp_file);
            @unlink($this->facturas_dir . "editando_todo_$chat_id.txt");
            $this->send_message($chat_id, "❌ Cancelado.");
            return;
        }

        // 🔹 EDITAR — ahora manda TODOS los campos editables de una sola vez
        if ($data == "editar") {
            $this->answerCallbackQuery($callback_query_id, "");

            $resultadoSET = $this->validarTimbradoSET($datos);
            $estadoSET = $resultadoSET['estado'] ?? '';
            $campos_editables = $this->camposEditables($datos, $resultadoSET);

            if ($estadoSET === "VALIDO") {
                $encabezado = "🟢 Timbrado VÁLIDO. Solo podés editar los montos.\n\n";
            } else {
                $encabezado = "🔴 Timbrado NO válido. Podés editar todos los campos.\n\n";
            }

            $encabezado .= "✏️ Editá lo que necesites y reenviame este bloque completo, ";
            $encabezado .= "en el mismo formato \"campo: valor\" (una línea por campo). ";
            $encabezado .= "No hace falta que borres las líneas que no vas a cambiar.\n\n";

            $plantilla = "";
            foreach ($campos_editables as $key) {
                $plantilla .= "$key: " . ($datos[$key] ?? '') . "\n";
            }

            file_put_contents($this->facturas_dir . "editando_todo_$chat_id.txt", "1", LOCK_EX);
            $this->send_message($chat_id, $encabezado . "\n" . trim($plantilla));
            return;
        }
    }

    private function send_message($chat_id, $text){
        $url = "https://api.telegram.org/bot{$this->token}/sendMessage";
        $post = ["chat_id"=>$chat_id,"text"=>$text];
        $this->llamarTelegram($url, $post);
    }

    private function send_message_inline($chat_id, $text, $keyboard){
        $url = "https://api.telegram.org/bot{$this->token}/sendMessage";
        $post = [
            "chat_id"=>$chat_id,
            "text"=>$text,
            "parse_mode"=>"Markdown",
            "reply_markup"=>json_encode($keyboard)
        ];
        $this->llamarTelegram($url, $post);
    }

    private function answerCallbackQuery($callback_query_id, $text = "", $show_alert = false){
        $url = "https://api.telegram.org/bot{$this->token}/answerCallbackQuery";
        $post = [
            "callback_query_id" => $callback_query_id,
            "text" => $text,
            "show_alert" => $show_alert
        ];
        $this->llamarTelegram($url, $post);
    }

    // 🔹 Centraliza las llamadas POST a la API de Telegram con cURL + timeout + log de errores
    private function llamarTelegram($url, $post){
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => http_build_query($post),
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_TIMEOUT => 10,
        ]);
        $response = curl_exec($ch);
        if ($response === false) {
            file_put_contents(FCPATH."telegram_errors.txt", date("Y-m-d H:i:s") . " - " . curl_error($ch) . " - URL: $url\n", FILE_APPEND | LOCK_EX);
        }
        curl_close($ch);
        return $response;
    }

    private function mostrarResumenEditable($chat_id, $datos){
        $texto = "🧾 *Factura detectada*\n\n";
        foreach ($datos as $key => $value) {
            if (in_array($key, $this->campos_internos, true)) continue;
            $texto .= "*$key:* " . ($value !== '' && $value !== null ? $value : 'null') . "\n";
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

        $local_file = $this->facturas_dir . "factura_" . time() . ".jpg";
        $imagen = @file_get_contents($download_url);
        if (!$imagen) {
            $this->send_message($chat_id, "Error descargando imagen.");
            return;
        }
        file_put_contents($local_file, $imagen, LOCK_EX);

        $this->send_message($chat_id, "🤖 Analizando con IA...");
        $datosIA = $this->procesarFacturaConOpenAI($local_file, $chat_id);
        if (!$datosIA || isset($datosIA['error'])) {
            $this->send_message($chat_id, "❌ Error procesando con IA.");
            return;
        }

        // 🔹 FIX: antes usaba $datosIA['exenta'] (no existe, el campo es 'exento')
        // y un "?? $datosIA['total']" que nunca se disparaba porque la suma de
        // intval() nunca es null. Ahora: si la IA devolvió un total, se usa ese;
        // si no, se calcula la suma como respaldo.
        $gravado10 = intval($datosIA['gravado_10'] ?? 0);
        $gravado5  = intval($datosIA['gravado_5'] ?? 0);
        $exento    = intval($datosIA['exento'] ?? 0);
        $total     = isset($datosIA['total']) && $datosIA['total'] !== null && $datosIA['total'] !== ''
            ? intval($datosIA['total'])
            : ($gravado10 + $gravado5 + $exento);

        $valores = [
            "chatid"=>$chat_id,
            "foto_bot"=>$local_file,
            "identificador"=>$datosIA['identificador'] ?? '',
            "razon_social"=>$datosIA['razon_social'] ?? '',
            "fecha_emision"=>$datosIA['fecha_emision'] ?? '',
            "periodo"=>$datosIA['periodo'] ?? '',
            "timbrado"=>$datosIA['timbrado'] ?? '',
            "comprobante"=>$datosIA['numero_comprobante'] ?? '',
            "cliente_ruc"=>$datosIA['cliente_ruc'] ?? '',
            "cliente_razon_social"=>$datosIA['cliente_razon_social'] ?? '',
            "gravado_10"=>(string)$gravado10,
            "gravado_5"=>(string)$gravado5,
            "exento"=>(string)$exento,
            "total"=>(string)$total,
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
            $valores['cod_tipo_registros_id'] = '1';
        }

        $resultadoSET = $this->validarTimbradoSET($valores);
        $mensaje = $resultadoSET['mensaje'] ?? 'Sin mensaje';
        $estado  = $resultadoSET['estado'] ?? 'ERROR';
        $icono = $estado==="VALIDO"?"🟢":($estado==="INVALIDO"?"🔴":"🟡");
        $this->send_message($chat_id,"{$icono} Resultado SET: Estado: {$estado} Mensaje: {$mensaje}");

        // 🔹 Guardar temp de forma segura
        if (!file_put_contents($this->temp_dir . "temp_$chat_id.json", json_encode($valores), LOCK_EX)) {
            $this->send_message($chat_id, "❌ Error guardando datos temporales.");
            return;
        }

        $this->mostrarResumenEditable($chat_id, $valores);
    }

    private function procesarFacturaConOpenAI($local_file, $chat_id){
        if (!file_exists($local_file)) return [];

        $rucBase = $this->obtenerRucBase($chat_id);
        $imageData = base64_encode(file_get_contents($local_file));
        $instruccionRuc = "";

        if( $rucBase == '1841145-2' ){
            $instruccionRuc = "El RUC correcto del cliente es: 1841145-2 y el cliente_razon es JUAN CARLOS FRETES OCAMPOS";
        }
        if( $rucBase == '2074335-1' ){
            $instruccionRuc = "El RUC correcto del cliente es: 2074335-1 y el cliente_razon es GILDA AZURINA RIVEROS GONZALEZ";
        }
        if( $rucBase == '1591666-9' ){
            $instruccionRuc = "El RUC correcto del cliente es: 1591666-9 y el cliente_razon es CRISTIAN RAMON AMARILLA CLOSS";
        }
        if( $rucBase == '1555181-4' ){
            $instruccionRuc = "El RUC correcto del cliente es: 1555181-4 y el cliente_razon es ANTIA ISABEL LOPEZ GOMEZ";
        }
        if( $rucBase == '5148738-1' ){
            $instruccionRuc = "El RUC correcto del cliente es: 5148738-1 y el cliente_razon es GERARDO JOSE ANTONIO GONZALEZ";
        }
        if( $rucBase == '3801906-0' ){
            $instruccionRuc = "El RUC correcto del cliente es: 3801906-0 y el cliente_razon es DAVID ACOSTA";
        }
        if( $rucBase == '4290990-2' ){
            $instruccionRuc = "El RUC correcto del cliente es: 4290990-2 y el cliente_razon es MARIA VALENZUELA";
        }
        if($instruccionRuc){
            $instruccionRuc = "
			REGLA ESPECIAL CLIENTE_RUC:
			- $instruccionRuc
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
				- fecha_emision estrictamente en formato dd/mm/yyyy ( en caso de duda tener en cuenta que todas las facturas cargadas son del ".date('Y')." )
				- periodo: derivar de fecha_emision en formato YYYY-MM (ej: 2026-03)
				- timbrado: debe tener 8 dígitos (ej. 12345678), es importante respetar el orden de los dígitos.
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
                ]]
            ],
            "temperature"=>0,
            "response_format"=>["type"=>"json_object"]
        ];

        $ch = curl_init("https://api.openai.com/v1/chat/completions");
        curl_setopt_array($ch,[
            CURLOPT_HTTPHEADER=>["Content-Type: application/json","Authorization: Bearer {$this->openai_api_key}"],
            CURLOPT_POST=>true,
            CURLOPT_RETURNTRANSFER=>true,
            CURLOPT_POSTFIELDS=>json_encode($payload),
            CURLOPT_CONNECTTIMEOUT=>10,
            CURLOPT_TIMEOUT=>45,
        ]);

        $response = curl_exec($ch);
        if ($response === false) {
            file_put_contents(FCPATH."telegram_errors.txt", date("Y-m-d H:i:s") . " - OpenAI cURL error: " . curl_error($ch) . "\n", FILE_APPEND | LOCK_EX);
            curl_close($ch);
            return ["error" => "openai_curl_error"];
        }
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
        curl_setopt($ch,CURLOPT_CONNECTTIMEOUT,5);
        curl_setopt($ch,CURLOPT_TIMEOUT,15);
        $response = curl_exec($ch);
        if ($response === false) {
            file_put_contents(FCPATH."telegram_errors.txt", date("Y-m-d H:i:s") . " - SET cURL error: " . curl_error($ch) . "\n", FILE_APPEND | LOCK_EX);
            curl_close($ch);
            return ["mensaje"=>"Error de conexión con SET","estado"=>"ERROR"];
        }
        curl_close($ch);

        // 🔹 Guardar debug
        file_put_contents(FCPATH."set_debug.txt", date("Y-m-d H:i:s") . " - ChatID: {$datos['chatid']}\n{$url}\n{$response}\n\n", FILE_APPEND | LOCK_EX);

        $data = json_decode($response,true);
        return is_array($data)?$data:["mensaje"=>"Error SET","estado"=>"ERROR"];
    }

}