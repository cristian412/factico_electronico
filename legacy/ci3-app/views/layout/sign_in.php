<?php

?>

<!DOCTYPE html>
<html lang="en">
<head> 
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<link rel="stylesheet" type="text/css" href="https://cdnjs.cloudflare.com/ajax/libs/bootswatch/3.3.7/cerulean/bootstrap.min.css">
	<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap-social/5.1.1/bootstrap-social.min.css">
	<link rel="stylesheet" href="https://maxcdn.bootstrapcdn.com/font-awesome/4.6.1/css/font-awesome.min.css">

	<script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/2.2.3/jquery.min.js"></script>

	<title><?=APPNAME?></title>
	<style type="text/css">
		body{
      background-image: url(<?=URL?>assets/img/fondo-blanco.webp);
			background-size: auto;
			
		}
	</style>

</head>
<body>
	<div class="container">

		<div class="row">
			<div class="col-md-6 col-sm-10">
				<div class="panel-heading">
					<div class="panel-title text-center">
						
                        <h1 style="color: #85C1E9"><?=APPNAME?></h1>
						<hr />
					</div>
				</div> 
				<div class="row">
					<?=$message?>
				</div>
				<div class="main-login main-center" id="main-login">
					<form class="form-horizontal" method="post" action="<?=URL?>users/check">
						<div class="form-group">
							<label for="email" class="cols-sm-2 control-label">Usuario</label>
							<div class="cols-sm-10">
								<div class="input-group">
									<span class="input-group-addon"><i class="fa fa-envelope fa" aria-hidden="true"></i></span>
									<input type="text" class="form-control" name="user" id="email"  placeholder="Enter your Username" />
								</div>
							</div>
						</div>
						<div class="form-group">
							<label for="password" class="cols-sm-2 control-label">Contraseña</label>
							<div class="cols-sm-10">
							<div class="input-group">
								<span class="input-group-addon"><i class="fa fa-lock fa-lg" aria-hidden="true"></i></span>
								<input type="password" class="form-control" name="pass" id="password"  placeholder="Enter your Password"/>
							</div>
							</div>
						</div>
						<div class="form-group ">
							<button type="submit"  class="btn btn-primary btn-center btn-lg login-button"style="width:30rem">Ingresar</button>
						</div>
					</form>

				</div>
			</div>
		</div>
	</div>
</body>
</html>
