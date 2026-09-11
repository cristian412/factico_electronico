<?php

function consultaentrada($nr_entrada, $cookies = []) {
	$url = "http://gestiones.csj.gov.py/ConsultaEntradasWeb/ConsultaPorEntrada.seam";

	$header_cookie = "";

	foreach ($cookies as $k=>$v):
		$header_cookie .= "$k=$v ";
	endforeach;

	$form_data = [
		"j_id6" => "j_id6",
		"j_id6:j_id11" => $nr_entrada,
		"j_id6:j_id12" => "Buscar",
		"javax.faces.ViewState" => "j_id1",
	];

	$ch = curl_init();
	curl_setopt($ch, CURLOPT_HEADER, 1);
	curl_setopt($ch, CURLOPT_URL, $url);
	curl_setopt($ch, CURLOPT_POST, 1);
	curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($form_data));
	curl_setopt($ch, CURLOPT_HTTPHEADER, [
		"Content-Type: application/x-www-form-urlencoded",
		"Origin: http://gestiones.csj.gov.py",
		"Referer: $url",
		"User-Agent: Mozilla/5.0 (Windows NT 10.0; Win64; x86) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/85.0.4183.121 Safari/537.36",
		"Accept: text/html,application/xhtml+xml,application/xml",
		"Cookie: $header_cookie",
	]);
	curl_setopt($ch, CURLOPT_FAILONERROR, true);
	curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
	curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
	curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, 0);
	curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 0);
	curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 10);
	curl_setopt($ch, CURLOPT_TIMEOUT, 10);

	$output = curl_exec($ch);
	$status_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);

	if (curl_errno($ch)) {
		die(curl_error($ch));
	}

	curl_close($ch);

	$count = substr_count($output, 'rich-table-cell');

	$cookies = [];
	preg_match_all('/^Set-Cookie:\s*([^;]*)/mi', $output, $matches);

	foreach ($matches[1] as $item):
		parse_str($item, $cookie);
		$cookies = array_merge($cookies, $cookie);
	endforeach;

	return [
		"count" => $count,
		"status-code" => $status_code,
		"cookies" => $cookies,
		"output" => $output
	];
}