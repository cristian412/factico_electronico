<?php
function ocr_space($url_file){
	// ocr.space
	$url_ocr  = 'https://api.ocr.space/parse/imageurl?apikey=REDACTADO-ROTAR&language=spa&url='.$url_file;
	$res   = json_decode(file_get_contents($url_ocr));
	$ocr = '';
	if( isset($res->ParsedResults[0]->ParsedText) ){
		$ocr  = $res->ParsedResults[0]->ParsedText;
		$ocr  = preg_replace("[\n|\r|\n\r]", " ", $ocr);
		$ocr  = str_replace("'","",$ocr);
		$ocr = str_replace('  ',' ',$ocr);
		$ocr = str_replace('"','',$ocr);
	}
	return $ocr;
}
function ocrspace($file){

        /*
        
           Sample project for OCRWebService.com (REST API).
           Extract text from scanned images and convert into editable formats.
           Please create new account with ocrwebservice.com via http://www.ocrwebservice.com/account/signup and get license code

        */

        $apikey = 'REDACTADO-ROTAR';
        $url = 'https://api.ocr.space/parse/imageurl?apikey=REDACTADO-ROTAR&language=spa&url='.$file;
        $var = file_get_contents($url);
        //return $url;
    
        $session = curl_init();
        curl_setopt($session, CURLOPT_URL, $url);
//         curl_setopt($session, CURLOPT_TIMEOUT, 200);
//         curl_setopt($session, CURLOPT_HEADER, false);
//         curl_setopt($session, CURLOPT_HTTPHEADER, array('Content-Type: application/json'));

        $result = curl_exec($session);

        $httpCode = curl_getinfo($session, CURLINFO_HTTP_CODE);
        curl_close($session);
  
        if($httpCode == 401){
           // Please provide valid username and license code
           die('Unauthorized request');
        }
        // Output response
        $data = json_decode($result);
        if($httpCode != 200){
          // OCR error
          die($data->ErrorMessage);
        }		
        
				return $data['ParsedResults']['ParsedText'];


  }