<?php
###### LIST ######
function iniciales($nombre) {
    $nombre = trim($nombre);
    if ($nombre == '') return '??';

    $palabras = explode(' ', $nombre);
    $ini = '';

    foreach ($palabras as $p) {
        if (!empty($p[0])) {
            $ini .= strtoupper($p[0]);
        }
        if (strlen($ini) >= 2) break;
    }

    return $ini ?: '??';
}

function colorDesdeTexto($texto) {
    $hash = md5($texto);

    // colores base
    $c1 = substr($hash, 0, 6);
    $c2 = substr($hash, 6, 6);

    return [
        'from' => "#$c1",
        'to'   => "#$c2"
    ];
}
//pre($clientes);
?>

<?= !isset($update) ? '' : $update ;?>

<h1>
	Lista <?=ucwords(str_replace('_',' ', $this->uri->segment(1)))?>
	<a href='#' class='btn btn-success' data-toggle='modal' data-target='#modal_editar_item'>Agregar con Modal</a>
	<a href="<?=URL.$this->uri->segment(1)?>/edit/new" class='btn btn-primary'>Agregar en ventana</a>
</h1>

<?//= !isset($li) ? '' : $li ;?>
<?= !isset($modal) ? '' : $modal ;?>
<style>
.avatar-circle {
  width: 38px;
  height: 38px;
  border-radius: 50%;
  color: #fff;
  display: flex;
  align-items: center;
  justify-content: center;
  font-weight: bold;
  font-size: 13px;
  margin: 0 auto 6px auto;
  text-transform: uppercase;
  box-shadow: 0 2px 5px rgba(0,0,0,0.15);
}
.card-client {
  border-radius: 10px;
  padding:5px;
}
</style>


<div class="container-fluid">
  <div class="row">

    <?php foreach ($clientes as $c): ?>

      <?php $colores = colorDesdeTexto($c->razon_social); ?>

      <div class="col-md-2 col-6 mb-1 m-0">
        <div class="card card-client text-center shadow-sm">
          
          <?php 
            $file = FCPATH.'content/files/clientes/file_foto_perfil/'.$c->id_clientes.'.jpg';
            $hasFoto = file_exists($file);  
            $colores = colorDesdeTexto($c->razon_social);
          ?>
          <?php if ($hasFoto): ?>

            <!-- FOTO REAL -->
            <div class="avatar-circle"
                 style="padding:0; overflow:hidden; background:#eee;">
              <img src="<?= URL.'content/files/clientes/file_foto_perfil/'.$c->id_clientes.'.jpg'?>"
                   style="width:100%; height:100%; object-fit:cover;">
            </div>

          <?php else: ?>

            <!-- FALLBACK: INICIALES CON GRADIENTE -->
            <div class="avatar-circle"
                 style="background: linear-gradient(135deg, <?= $colores['from'] ?>, <?= $colores['to'] ?>);">
              <?= iniciales($c->razon_social) ?>
            </div>

          <?php endif; ?>

          <div class="card-body p-1">

            <small class="d-block font-weight-bold text-truncate">
              <?= $c->razon_social ?>
            </small>

            <small class="d-block text-muted">
              <?= $c->ruc ?>
            </small>

            <?= $c->estado ?>

            <a href="<?= URL.'clientes/show/'.$c->id_clientes ?>"
               class="btn btn-primary btn-xs btn-block mt-1"
               style="font-size:9px; padding:2px;">
              Abrir
            </a>

          </div>
        </div>
      </div>

    <?php endforeach; ?>

  </div>
</div>
