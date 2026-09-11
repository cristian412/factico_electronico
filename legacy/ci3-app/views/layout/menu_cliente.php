	<nav class="navbar navbar-expand-lg navbar-dark bg-info fixed-top">
		<a  href="<?=URL?>">
				<img src="<?=URL?>content/factico-logo.png"
						 style="width: 100px;">
		 </a>
		<button class="navbar-toggler" type="button" data-toggle="collapse" data-target="#navbarColor01" aria-controls="navbarColor01" aria-expanded="false" aria-label="Toggle navigation">
			<span class="navbar-toggler-icon"></span>
		</button>

		<div class="collapse navbar-collapse" id="navbarColor01">
			<ul class="navbar-nav mr-auto">
					<li class="nav-item active">
							<a class="nav-link" href="<?=URL?>">Inicio <span class="sr-only">(current)</span></a>
					</li>
					<li class="nav-item active">
							<a class="nav-link" href="<?=URL?>#">vacío</a>
					</li>
					<li class=" nav-item dropdown">
							<a href="#" class=" nav-link dropdown-toggle" data-toggle="dropdown" aria-expanded="true">
									dropdown
							</a>
							<div class="dropdown-menu">
									<a href="<?=URL?>" class="dropdown-item">Opción A</a>
									<a href="<?=URL?>" class="dropdown-item">Opción B</a>
									<a href="<?=URL?>" class="dropdown-item">Opción C</a>                
									<hr class="dropdown-divider">
									<a href="<?=URL?>" class="dropdown-item">Opción D</a>
							</div>
					</li>
				<?=(isset($yield_navbar)) ? $yield_navbar : ''?>
			</ul>


			<ul class="navbar-nav float-right">
				<!-- BOTON IMPRIMIR Y LISTA DE TABLAS -->
				<li class="nav-item active">
						<a class="nav-link" href="#"> <i class="fa fa-user"></i> <?=$_SESSION['username']?></a>
				</li>
				<li class="nav-item active">
							<a class="nav-link" href="<?=URL?>account">Salir</a>
				</li>
			</ul>

		</div>
	</nav>