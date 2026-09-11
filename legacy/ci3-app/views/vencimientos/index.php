<?php

setlocale(LC_TIME, 'es_ES');

$array = [
	0 => ['vto'=>7,  'clientes'=>'' ],
	1 => ['vto'=>9,  'clientes'=>'' ],
	2 => ['vto'=>11, 'clientes'=>'' ],
	3 => ['vto'=>13, 'clientes'=>'' ],
	4 => ['vto'=>15, 'clientes'=>'' ],
	5 => ['vto'=>17, 'clientes'=>'' ],
	6 => ['vto'=>19, 'clientes'=>'' ],
	7 => ['vto'=>21, 'clientes'=>'' ],
	8 => ['vto'=>23, 'clientes'=>'' ],
	9 => ['vto'=>25, 'clientes'=>'' ]
];
$dias = ['Monday'=>'Lunes', 'Thursday'=> 'Martes','Wednesday'=>'Miércoles','Tuesday'=>'Jueves',
         'Friday'=>'Viernes','Saturday'=>'Sábado','Sunday'=>'Domingo'];
foreach( $clientes as $key => $value ){
	$ult_digito = substr($value->ruc,-1);
	// echo '<br><br><br>:'.$ult_digito;
	$array[$ult_digito]['clientes'].= 
		'<a href="'.URL.'clientes/show/'.$value->id_clientes.'" class="btn-success btn-sm ml-1" > '
		.$value->id_clientes.' '.substr($value->razon_social,0,strpos($value->razon_social,' ') ).'</a>';
}
?>

<table class="table">
	<thead>
		<tr>
			<th>VTO</th>
			<th>Personas</th>
		</tr>
	</thead>
	<tbody>
		<?php foreach($array as $key=>$value):
			$vto = $value['vto'];
            $dia = $value['vto'];
            $mes = date("m");
            $anio = date("Y");
            $fecha = DateTime::createFromFormat('d/m/Y', "$dia/$mes/$anio");
            $dia = $dias[$fecha->format('l')] . ' ' . $fecha->format('d/m/Y');
			?>
			<tr <?=( $vto == date('d') or ($vto-1) == date('d') or  $vto-2 == date('d') )? 'class="table-danger"': '' ?> >
                <td><?=$dia?></td>
				<td><?=$value['clientes']?></td>
		</tr>
		<?php endforeach;?>
	</tbody>

</table>