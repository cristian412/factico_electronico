

<h2>Resetear password</h2>
<div class="row center">
	<div class="col-md-6 col-sm-10">
		<div class="main-login main-center hidden" id="main-login">
			<form class="form-horizontal" method="post" action="<?=URL?>preferences/password_reset">
				<div class="form-group">
					<label for="email" class="cols-sm-2 control-label">Email</label>
					<div class="cols-sm-10">
						<div class="input-group">
							<span class="input-group-addon"><i class="fa fa-envelope fa" aria-hidden="true"></i></span>
							<input type="text" class="form-control" name="email" id="email"  placeholder="Ingrese su email"/>
						</div>
					</div>
				</div>
				<div class="form-group">
					<label for="password" class="cols-sm-2 control-label">Password</label>
					<div class="cols-sm-10">
					<div class="input-group">
						<span class="input-group-addon"><i class="fa fa-lock fa-lg" aria-hidden="true"></i></span>
						<input type="password" class="form-control" name="pass" id="password"  placeholder="Enter your Password"/>
					</div>
					</div>
				</div>
				<div class="form-group ">
					<button type="submit"  class="btn btn-primary btn-lg btn-block login-button">Resetear</button>
				</div>
			</form>
		</div>
	</div>
</div>