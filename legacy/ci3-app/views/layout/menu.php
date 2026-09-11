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
              <a class="nav-link" href="<?=URL?>clientes">Clientes</a>
          </li>
          <li class="nav-item active">
              <a class="nav-link" href="<?=URL?>vencimientos">Vencimientos</a>
          </li>
          <li class="nav-item active">
              <a class="nav-link" href="<?=URL?>cobros">Cobros</a>
          </li>
				<li class=" nav-item dropdown">
              <a href="#" class=" nav-link dropdown-toggle" data-toggle="dropdown" aria-expanded="true">
                  Comprobantes
              </a>
              <div class="dropdown-menu">
                  <a href="<?=URL?>comprobantes" class="dropdown-item">Listar</a>
                  <a href="<?=URL?>comprobantes_cargar" class="dropdown-item">Cargar Comprobantes</a>
                  <a href="<?=URL?>ciudades" class="dropdown-item">OCR comprobantes</a>                
                  <hr class="dropdown-divider">
                  <a href="<?=URL?>" class="dropdown-item">Pendiente</a>
              </div>
          </li>
          <li class=" nav-item dropdown">
              <a href="#" class=" nav-link dropdown-toggle" data-toggle="dropdown" aria-expanded="true">
                  Instrumento
              </a>
              <div class="dropdown-menu">
                  <a href="<?=URL?>instrumentos" class="dropdown-item">Instrumentos</a>
                  <a href="<?=URL?>ins_tipo_instrumento" class="dropdown-item">Tipo de Instrumentos</a>
                  <a href="<?=URL?>ins_marcas" class="dropdown-item">Marcas de Instrumentos</a>
                  <a href="<?=URL?>ins_entrega" class="dropdown-item">Movimientos</a>
                  <a href="<?=URL?>instrumentos/filtro" class="dropdown-item">Generar Informe de Movimientos</a>
                  <hr class="dropdown-divider">
                  <a href="<?=URL?>instrumentos/mantenimiento" class="dropdown-item">Mantenimiento</a>
              </div>
          </li>
          <li class=" nav-item dropdown">
              <a href="#" class=" nav-link dropdown-toggle" data-toggle="dropdown" aria-expanded="true">
                  Servicio
              </a>
              <div class="dropdown-menu">
                  <a href="<?=URL?>servicios" class="dropdown-item">Registrar Detalle de Servicios</a>
                  <a href="<?=URL?>ser_tipo_agrupacion_musical" class="dropdown-item">Tipo de Agrupacion Musical</a>
                
                  <a href="<?=URL?>servicios/filtro" class="dropdown-item">Generar informe Servicios Solicitados</a>
                

                  <hr class="dropdown-divider">
                  <a href="<?=URL?>servicios/mantenimiento" class="dropdown-item">Mantenimiento</a>
              </div>
          </li>
          <li class=" nav-item dropdown">
              <a href="#" class=" nav-link dropdown-toggle" data-toggle="dropdown" aria-expanded="true">
                  Partiteca
              </a>
              <div class="dropdown-menu">
                  <a href="<?=URL?>par_partituras" class="dropdown-item">Partituras </a>
                  <a href="<?=URL?>par_ubicacion" class="dropdown-item">Ubicación</a>
                  <a href="<?=URL?>par_bandeja" class="dropdown-item">Bandeja</a>
                  <a href="<?=URL?>par_autores" class="dropdown-item">Autor</a>
                  <a href="<?=URL?>par_partituras/filtro" class="dropdown-item">Generar Informe Partituras</a>
                  <hr class="dropdown-divider">
                  <a href="<?=URL?>par_partituras/mantenimiento" class="dropdown-item">Mantenimiento</a>
              </div>
          </li>
          <li class=" nav-item dropdown">
              <a href="#" class=" nav-link dropdown-toggle" data-toggle="dropdown" aria-expanded="true">
                  Académico
              </a>
              <div class="dropdown-menu">
                  <a href="<?=URL?>asignaturas" class="dropdown-item">Asignatura</a>

                  <a href="<?=URL?>per_lista_nivel_academico" class="dropdown-item">Registrar Nivel Academico del personal</a>
                  <a href="<?=URL?>" class="dropdown-item">Registrar Cursos</a>
                  <a href="<?=URL?>cursos" class="dropdown-item">Registrar Docente</a>
                  <a href="<?=URL?>cursos" class="dropdown-item">Inscripcion de Alumnos</a>
                  <a href="<?=URL?>personales/filtroalumno" class="dropdown-item">Informe Alumnos</a>
                  <a href="<?=URL?>personales/filtrodocente" class="dropdown-item">Informe Docentes</a>
                  <hr class="dropdown-divider">
                  <a href="<?=URL?>cursos/mantenimiento" class="dropdown-item">Mantenimiento</a>
              </div>
          </li>
<!--
      <li class="nav-item"><a class="nav-link" href="<?=URL?>personales"><span class="text-purple">Personales</span></a></li>
      <li class="nav-item"><a class="nav-link" href="<?=URL?>instrumentos"><span class="text-purple">Instrumentos</span></a></li>
      <li class="nav-item"><a class="nav-link" href="<?=URL?>ins_entrega"><span class="text-purple">Entrega de Instumentos</span></a></li>
      <li class="nav-item"><a class="nav-link" href="<?=URL?>cursos"><span class="text-purple">Cursos</span></a></li>
      <li class="nav-item"><a class="nav-link" href="<?=URL?>asignaturas"><span class="text-purple">Asignaturas</span></a></li>
      <li class="nav-item"><a class="nav-link" href="<?=URL?>servicios"><span class="text-purple">Servicios</span></a></li>
      <li class="nav-item"><a class="nav-link" href="<?=URL?>par_partituras"><span class="text-purple">Partituras</span></a></li>
-->
        <li class="nav-item">
          <a class="nav-link" href="<?=URL.'mysql/tables'?>"><span class="text-purple">Mantenimiento</span></a>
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