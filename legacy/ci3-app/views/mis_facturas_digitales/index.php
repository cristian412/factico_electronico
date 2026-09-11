<h1>Periodos</h1>

	<div class="col-md-12">
		<div class="card border-warning mb-3">
			<div class="card-header bg-warning text-white">Mis Facturas Digitales</div>
			<div class="card-body">
					<div class="list-group">
					<?php foreach($periodos as $value):?>
					<a href="#"><?=$value->mes?> de <?=$value->anho?> #<?=$value->cantidad?></a>
					<?php endforeach;?>
					</div>
			</div>
		</div>
	</div>