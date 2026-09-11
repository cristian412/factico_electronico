<!DOCTYPE html>
<html lang="en">
<head> 
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<link rel="stylesheet" type="text/css" href="https://cdnjs.cloudflare.com/ajax/libs/bootswatch/3.3.7/cerulean/bootstrap.min.css">
	<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap-social/5.1.1/bootstrap-social.min.css">
	<link rel="stylesheet" href="https://maxcdn.bootstrapcdn.com/font-awesome/4.6.1/css/font-awesome.min.css">
	<link rel="apple-touch-icon" href="<?=URL?>apple-touch-icon.png">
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
					<div class="panel-title text-center">
						<span style="color:DarkBlue;font-size: 1.5em">FACTICO</span>
						<span style="color:grey;font-size: 1.5em">contable</span>
						<hr />
						<script src="https://cdn.lordicon.com/libs/mssddfmo/lord-icon-2.1.0.js"></script>
						<lord-icon
								src="https://cdn.lordicon.com/dxjqoygy.json"
								trigger="loop"
								colors="primary:#24468b,secondary:#d4d4d4"
								style="width:330px;height:130px">
						</lord-icon>
					</div> 
				<div class="row">
					<?=(isset($message)) ? $message : '';?>
				</div>
				
				<div class="main-login main-center" id="main-login">
					<form class="form-horizontal" method="post" action="<?=URL?>account/password_reset?message=1">
						<div class="form-group">
							<label for="email" class="cols-sm-2 control-label">Email</label>
							<div class="cols-sm-10">
								<div class="input-group">
									<span class="input-group-addon"><i class="fa fa-envelope fa" aria-hidden="true"></i></span>
									<input type="text" class="form-control" name="email" id="email"  placeholder="Ingrese su email"/>
								</div>
							</div>
						</div>
						<div class="form-group ">
							<button type="submit"  class="btn btn-primary btn-lg btn-block login-button">Resetear password</button>
						</div>
					</form>
				</div>
			</div>
		</div>
	</div>
</body>
</html>
