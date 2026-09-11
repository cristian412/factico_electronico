<?php 
function sms($number,$text){
  $connection = fopen('https://portal.bulkgate.com/api/1.0/simple/transactional', 'r', false,
  stream_context_create(['http' => [
      'method' => 'POST',
      'header' => [
        'Content-type: application/json'
      ],
      'content' => json_encode([
        'application_id' => '4593',
        'application_token' => 'y3oFu6muNv219RXl3Btcg3IJZr3tD7uANRW2ewGFXlxmdU4dSK',
        'number' => $number,
        'text' => $text,
        'sender_id' => 'gText',
        'sender_id_value' => 'BulkGate'
      ]),
      'ignore_errors' => true
  ]])
  );
  if($connection){
    $response = json_decode(stream_get_contents($connection));
    pre($response);
    fclose($connection);
  }
}