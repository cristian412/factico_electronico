<?php
// Valores por defecto
$anioDefault = date('Y'); // año actual
$mesDefault = date('m') - 1;
if ($mesDefault == 0) { 
    $mesDefault = 12; 
    $anioDefault -= 1;
}
$rucCliente = "1841145";
$metodo = "cliente"; // lo que va en s1
?>

<div class="container mt-4">
    <h3>Dashboard Cliente</h3>

    <!-- Formulario de año/mes -->
    <div class="row mb-3">
        <div class="col-md-2">
            <input type="number" id="anio" class="form-control" value="<?= $anioDefault ?>" min="2000" max="2100">
        </div>
        <div class="col-md-2">
            <input type="number" id="mes" class="form-control" value="<?= $mesDefault ?>" min="1" max="12">
        </div>
        <div class="col-md-2">
            <button class="btn btn-primary btn-block" id="cargarData">Cargar</button>
        </div>
    </div>
		<script>
		document.getElementById('cargarData').addEventListener('click', function() {
				const anio = document.getElementById('anio').value;
				const mes = document.getElementById('mes').value;

				// Construir la URL
				const url = `<?=URL?>factico/cliente/<?= $rucCliente ?>/${anio}/${mes}`;

				// Redirigir a esa URL
				window.location.href = url;
		});
		</script>

	
    <!-- Cards de Compras y Ventas -->
    <div class="card-container" id="cardsData">
        <div class="card card-small shadow-sm">
            <div class="card-body p-2">
                <h6 class="card-title mb-1">Compras</h6>
                <p class="card-text mb-1" id="comprasValue">0</p>
            </div>
        </div>

        <div class="card card-small shadow-sm">
            <div class="card-body p-2">
                <h6 class="card-title mb-1">Ventas</h6>
                <p class="card-text mb-1" id="ventasValue">0</p>
            </div>
        </div>
    </div>

</div>