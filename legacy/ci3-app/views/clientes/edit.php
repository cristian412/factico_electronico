<?php
###### EDIT ######



$title = 'Editar '.ucwords( str_replace('_', ' ',$this->uri->segment(1)) );

?>
      <a href="<?=URL?>clientes/show/<?=$this->uri->segment(3)?>" class='btn btn-success'>Volver</a>
<?=cardprimary($title,$formulario);?>

<!--
<script src="//cdn.ckeditor.com/4.7.0/full/ckeditor.js"></script>

<script>
    CKEDITOR.replace( 'textarea_by_id' );
</script>
-->

