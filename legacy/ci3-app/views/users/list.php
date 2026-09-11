<?php
###### LIST ######
?>
<?= !isset($update) ? '' : $update ;?>

<h1>
	Lista <?=ucwords(str_replace('_',' ', $this->uri->segment(1)))?>
	<a href='#' class='btn btn-success' data-toggle='modal' data-target='#modal_editar_item'>Agregar con Modal</a>
</h1>

<?= !isset($li) ? '' : $li ;?>

<?= !isset($modal) ? '' : $modal ;?>

