<?php
###### SHOW ######
$li = '';
foreach ($lista as $key => $value){
	$$key = $value;
	$li.=' <span class="badge badge-light" style="width:200px" >'.ucwords(str_replace('_',' ',$key)).'</span>';
	$li.=' <input disabled value="'.$value.'"  style="width:200px" ><br>';
}

?>
<?= !isset($update) ? '' : $update ;?>

<h1>Mostrar <?=ucwords(str_replace('_',' ', $this->uri->segment(1)))?>
	<a href='#' class='btn btn-warning' data-toggle='modal' data-target='#modal_editar_item'>Actualizar</a>
</h1>

<?= !isset($li) ? '' : $li ;?>

<?= !isset($modal) ? '' : $modal ;?>
