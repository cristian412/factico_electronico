<!DOCTYPE html>
<html lang="en">
<head> 
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<link rel="stylesheet" type="text/css" href="https://cdnjs.cloudflare.com/ajax/libs/bootswatch/3.3.7/cerulean/bootstrap.min.css">
	<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap-social/5.1.1/bootstrap-social.min.css">
	<link rel="stylesheet" href="https://maxcdn.bootstrapcdn.com/font-awesome/4.6.1/css/font-awesome.min.css">
	
	<!-- FAVICON -->
	<link rel="apple-touch-icon" sizes="57x57" href="<?=URL?>assets/favicon/apple-icon-57x57.png">
	<link rel="apple-touch-icon" sizes="60x60" href="<?=URL?>assets/favicon/apple-icon-60x60.png">
	<link rel="apple-touch-icon" sizes="72x72" href="<?=URL?>assets/favicon/apple-icon-72x72.png">
	<link rel="apple-touch-icon" sizes="76x76" href="<?=URL?>assets/favicon/apple-icon-76x76.png">
	<link rel="apple-touch-icon" sizes="114x114" href="<?=URL?>assets/favicon/apple-icon-114x114.png">
	<link rel="apple-touch-icon" sizes="120x120" href="<?=URL?>assets/favicon/apple-icon-120x120.png">
	<link rel="apple-touch-icon" sizes="144x144" href="<?=URL?>assets/favicon/apple-icon-144x144.png">
	<link rel="apple-touch-icon" sizes="152x152" href="<?=URL?>assets/favicon/apple-icon-152x152.png">
	<link rel="apple-touch-icon" sizes="180x180" href="<?=URL?>assets/favicon/apple-icon-180x180.png">
	<link rel="icon" type="image/png" sizes="192x192"  href="<?=URL?>assets/favicon/android-icon-192x192.png">
	<link rel="icon" type="image/png" sizes="32x32" href="<?=URL?>assets/favicon/favicon-32x32.png">
	<link rel="icon" type="image/png" sizes="96x96" href="<?=URL?>assets/favicon/favicon-96x96.png">
	<link rel="icon" type="image/png" sizes="16x16" href="<?=URL?>assets/favicon/favicon-16x16.png">
	<link rel="manifest" href="<?=URL?>assets/favicon/manifest.json">
	<meta name="msapplication-TileColor" content="#25478b">
	<meta name="msapplication-TileImage" content="<?=URL?>assets/favicon/ms-icon-144x144.png">
	<meta name="theme-color" content="#25478b">
	
	
	<script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/2.2.3/jquery.min.js"></script>
	<title>FACTICO</title>
	<style type="text/css">
		body{
			background-image: url();
			background-size: cover;			
		}
	</style>

</head>
<body>
	<div class="container">
		<div class="row">
			<div class="col-md-4"></div>
			<div class="col-md-4"></div>
		</div>

		<div class="row center">
			<div class="col-md-6 col-sm-10">
				<div class="panel-heading">
					<div class="panel-title text-center">
						<span style="color:DarkBlue;font-size: 1.5em">FACTICO</span>
						<span style="color:grey;font-size: 1.5em">contable</span>
						<hr />
						<script src="https://cdn.lordicon.com/libs/mssddfmo/lord-icon-2.1.0.js"></script>
						<lord-icon
								src="https://cdn.lordicon.com/dxjqoygy.json"
								trigger="loop-on-hover"
								colors="primary:#24468b,secondary:#d4d4d4"
								style="width:330px;height:130px">
						</lord-icon>
					</div>
				</div> 
				<div class="row">
					<?=(isset($message)) ? $message : '';?>
				</div>
				
				<div class="row">

					<br>
					<button  class="btn btn-block btn-social btn-reddit" id="user-access">
						<span class="fa fa-user"></span> Registrarse 
					</button>
					<script type="text/javascript">
						$("#user-access").on('click', function(){
					    	$("#main-login").toggleClass('hidden'); 
						});
					</script>
				</div>
				<div class="main-login main-center hidden" id="main-login">
					<form class="form-horizontal" method="post" action="<?=URL?>account/register_check">
						<div class="form-group">
							<label for="nombre_usuario" class="cols-sm-2 control-label">Nombre y Apellido</label>
							<div class="cols-sm-10">
								<div class="input-group">
									<span class="input-group-addon"><i class="fa fa-user fa" aria-hidden="true"></i></span>
									<input type="text" class="form-control" name="nombre_usuario" id="nombre_usuario"  required 
										placeholder="Ingrese su nombre y apellido"/>
								</div>
							</div>
						</div>
						<div class="form-group">
							<label for="email" class="cols-sm-2 control-label">Email</label>
							<div class="cols-sm-10">
								<div class="input-group">
									<span class="input-group-addon"><i class="fa fa-envelope fa" aria-hidden="true"></i></span>
									<input type="email" class="form-control" name="user" id="email"  required placeholder="Ingrese su email"/>
								</div>
							</div>
						</div>
						<div class="form-group">
							<label for="celular" class="cols-sm-2 control-label">Número de Celular</label>
							<div class="cols-sm-10">
								<div class="input-group">
									<span class="input-group-addon"><i class="fa fa-phone fa" aria-hidden="true"></i></span>
									<input type="text" class="form-control" name="celular" id="celular"  required placeholder="Número de Celular"/>
								</div>
							</div>
						</div>
						<div class="form-group">
							<label for="password" class="cols-sm-2 control-label">Contraseña</label>
							<div class="cols-sm-10">
							<div class="input-group">
								<span class="input-group-addon"><i class="fa fa-lock fa-lg" aria-hidden="true"></i></span>
								<input type="password" class="form-control" name="pass" id="password"  required placeholder="Ingrese su Password"/>
							</div>
							</div>
						</div>
						<div class="form-group ">
							<button type="submit"  class="btn btn-primary btn-lg btn-block login-button">Registrarse</button>
						</div>
					</form>
				</div>
				<?=(isset($message)) ? '<br><p><a href="'.URL.'account/password_reset">-- Olvidé mi password 😢</a> </p>' : '';?>
			</div>
		</div>
	</div>
</body>
</html>
