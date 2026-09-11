<script>
	// foco en el identificador
	window.onload = function(){document.getElementById("comprobantes_identificador").focus();};

	// OCR leer más
	
	
	// Calcula el total del comprobante
	var message = document.getElementById('message');
	var formu = document.getElementById('comprobantes_form');
	var tipo_comprobante = document.getElementById('comprobantes_cod_tipo_registros_id');
	var ruc_cliente = document.getElementById('ruc_cliente');
	var dv_cliente = document.getElementById('dv_cliente');
	var total = document.getElementById('comprobantes_total');
	var gravado10 = document.getElementById('comprobantes_gravado_10');
	var gravado5 = document.getElementById('comprobantes_gravado_5');
	var comprobante = document.getElementById('comprobantes_comprobante');
	var comprobante_label = document.getElementById('comprobantes_label_comprobante');
	var timbrado = document.getElementById('comprobantes_timbrado');
	var timbrado_label = document.getElementById('comprobantes_label_timbrado');
	var fecha_emision = document.getElementById('comprobantes_fecha_emision');
	var fecha_emision_label = document.getElementById('comprobantes_label_fecha_emision');
	var mediogen = document.getElementById('comprobantes_com_medio_generacion_id');
	var dv = 0;
	
	formu.addEventListener("keyup", (event) => {
		calcular_monto();
	});
	function calcular_monto(){
		var gravado10 = document.getElementById('comprobantes_gravado_10').value.replace(/[^a-zA-Z0-9 ]/g, '');
		var gravado5 = document.getElementById('comprobantes_gravado_5').value.replace(/[^a-zA-Z0-9 ]/g, '');
		var exento = document.getElementById('comprobantes_exento').value.replace(/[^a-zA-Z0-9 ]/g, '');
		total.value = parseInt(gravado10)+parseInt(gravado5)+parseInt(exento);
		console.log('total: '+total.value);
	}
	// carga el nombre del ruc
	var comprobantes_identificador = document.getElementById('comprobantes_identificador');
	comprobantes_identificador.addEventListener("blur", (event) => {
		var valor = comprobantes_identificador.value;
		var identificador_label = document.getElementById('comprobantes_label_identificador');
		var razon_social_label = document.getElementById('comprobantes_label_razon_social');
		var razon_social = document.getElementById('comprobantes_razon_social');
		if( valor != ''){
			fetch('<?=URL?>ruc/consultar_ruc/'+valor)
				.then(result => result.json())
				.then((output) => {
					if( typeof output[0] !== 'undefined' ){
						console.log('Output: ', output[0].nombre);
						identificador_label.innerHTML = 'Identificador <span class="badge badge-success">OK</span>';
						razon_social_label.innerHTML = 'Razón Social <span class="badge badge-success">OK</span>';
						razon_social.value = output[0].nombre;
						dv = output[0].dv;
					}else{
						identificador_label.innerHTML = 'Identificador <span class="badge badge-danger">Error</span>';
						razon_social_label.innerHTML = 'Razón Social <span class="badge badge-danger">Error</span>';
						razon_social.value = '';
					}
			}).catch(err => console.error(err));
			console.log("entró aqui en onblur");
		}
	});

		// validez timbrado SET
	comprobante.addEventListener("blur", (event) => {
		var valor = timbrado.value;
		var ruc = comprobantes_identificador.value;
		var medioGenerador = mediogen.value;
		if ( tipo_comprobante.value == '1'){
			ruc = ruc_cliente.value;
			dv = dv_cliente.value;
		}
		var com = comprobante.value;
		var fecha = fecha_emision.value;
		let dia = fecha.substr(8, 2);
		let mes = fecha.substr(5, 2);
		let ano = fecha.substr(0, 4);
		let fechae = dia+"/"+mes+"/"+ano;
		if( valor != ''){
			var b = "https://servicios.set.gov.py/EsetApiWS/ApiWS/validezDocumentoTimbrado?apiKey=";
			var k = "597c2a0bb86a5052f1dc9fd70479b293--ecf19272972cea151d4ccbbdc87250a548c9f123";
			var url = '<?=URL?>ruc/consultar_timbrado/'+ruc+'/'+dv+'/'+valor+'/'+com+'/'+fechae+'/'+medioGenerador;
			fetch(  url )
				.then(result => result.json())
				.then((output) => {
					console.table(output);
					if( output.estado === "VALIDO" ){
						timbrado_label.innerHTML = 'Timbrado <span class="badge badge-success">OK SET</span>';
						console.log("url: "+url);
            message.innerHTML = '';
					}else{
						timbrado_label.innerHTML = 'Timbrado <span class="badge badge-danger">SET INVALIDO</span>';
						console.log('Error api set: '+url);
						//alert(output.mensaje);
            message.innerHTML = '<span class="text-danger">'+output.mensaje+'</span>';
					}
			}).catch(err => console.error(err));
			console.log("entró aqui en onblur");
		}
	});
	
	// Botón borrar para gravados 
	function vaciar(e){
		document.getElementById(e).value = 0;
		calcular_monto();
	}
	// 	Validar identificador de comprobante, la factura
	formu.addEventListener("keyup", (event) => {
		const regex = /^[0-9]*$/;
		const regex_gion = /^[-]*$/;
		// ----- fecha
		let dia = fecha_emision.value.substr(8, 2);
		console.log('Getday: '+dia);
		if( dia == '01' ){
			fecha_emision_label.innerHTML = 'Fecha Emisión <span class="badge badge-warning">Verificar</span>';
		}else{
			fecha_emision_label.innerHTML = 'Fecha Emisión <span class="badge badge-success">ok</span>';
		}
// 		// ----- timbrado
// 		var t = timbrado.value;
// 		const t7 = regex.test(t[7]); // true
// 		if( t7 == true ){
// 			console.log()
// 			timbrado_label.innerHTML = 'Timbrado <span class="badge badge-success">OK </span>';
// 		}else{
// 			timbrado_label.innerHTML = 'Timbrado <span class="badge badge-danger">Error </span>';
// 		}
	
		// ----- comprobante
		var v = comprobante.value;
		const s1 = regex.test(v[0]); // true
		const s2 = regex.test(v[1]); // true
		const s3 = regex.test(v[2]); // true
		const g1 = regex_gion.test(v[3]); // true
		const c1 = regex.test(v[4]); // true
		const c2 = regex.test(v[5]); // true
		const c3 = regex.test(v[6]); // true
		const g2 = regex_gion.test(v[7]); // true
		const f1 = regex.test(v[8]); // true
		const f2 = regex.test(v[9]); // true
		const f3 = regex.test(v[10]); // true
		const f4 = regex.test(v[11]); // true
		const f5 = regex.test(v[12]); // true
		const f6 = regex.test(v[13]); // true
		const f7 = regex.test(v[14]); // true
		const f8 = regex.test(v[15]); // true
		if( s1!=true || s2!=true || s3!=true || g1!=true || c1!=true || c2!=true || c3!=true || g2!=true || f1!=true || f2!=true || f3!=true || f4!=true || f5!=true || f6!=true || f7!=true){
			if(s1!=true || s2!=true || s3!=true || g1!=true)
			comprobante_label.innerHTML = 'Comprobante <span class="badge badge-danger">Sucursal error</span>';
			if(c1!=true || c2!=true || c3!=true || g2!=true )
			comprobante_label.innerHTML = 'Comprobante <span class="badge badge-danger">Caja error</span>';
			if(f1!=true || f2!=true || f3!=true || f4!=true || f5!=true || f6!=true || f7!=true )
			comprobante_label.innerHTML = 'Comprobante <span class="badge badge-danger">Factura error</span>';
		}else{
			comprobante_label.innerHTML = 'Comprobante <span class="badge badge-success">OK </span>';
		}
		if( f8 == true){
			comprobante_label.innerHTML = 'Comprobante <span class="badge badge-danger">Fac. >7 digitos</span>';	 
		}
	});
	
</script>