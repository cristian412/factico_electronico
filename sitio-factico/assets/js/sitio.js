(function () {
  // Menú móvil
  var boton = document.getElementById('boton-menu');
  var menu = document.getElementById('menu');
  function cerrar() {
    menu.classList.remove('abierto');
    boton.setAttribute('aria-expanded', 'false');
    boton.setAttribute('aria-label', 'Abrir menú');
  }
  boton.addEventListener('click', function () {
    var abierto = menu.classList.toggle('abierto');
    boton.setAttribute('aria-expanded', String(abierto));
    boton.setAttribute('aria-label', abierto ? 'Cerrar menú' : 'Abrir menú');
  });
  menu.addEventListener('click', function (e) {
    if (e.target.closest('a')) cerrar();
  });

  // Borde de la cabecera al hacer scroll
  var cabecera = document.getElementById('cabecera');
  function borde() { cabecera.classList.toggle('con-borde', window.scrollY > 8); }
  window.addEventListener('scroll', borde, { passive: true });
  borde();

  // Filtro de productos
  var filtros = document.querySelectorAll('.filtro');
  var productos = document.querySelectorAll('#lista-productos > .producto');
  filtros.forEach(function (f) {
    f.addEventListener('click', function () {
      var cat = f.getAttribute('data-filtro');
      filtros.forEach(function (o) { o.setAttribute('aria-pressed', String(o === f)); });
      productos.forEach(function (p) {
        p.hidden = cat !== 'todos' && p.getAttribute('data-cat') !== cat;
      });
    });
  });

  // "Pedir demo" de cada producto → preselecciona el producto en el formulario
  var form = document.getElementById('formulario-consulta');
  if (!form) return; // páginas sin formulario (p. ej. /facturacion-electronica/)
  document.querySelectorAll('[data-demo]').forEach(function (a) {
    a.addEventListener('click', function () {
      form.producto.value = a.getAttribute('data-demo');
    });
  });

  // Formulario → WhatsApp
  form.addEventListener('submit', function (e) {
    e.preventDefault();
    var nombre = form.nombre.value.trim();
    if (!nombre) { form.nombre.focus(); return; }
    var empresa = form.empresa.value.trim();
    var mensaje = form.mensaje.value.trim();
    var texto = 'Hola, quiero pedir una demo de FACTICO.\n\n' +
      '*Nombre:* ' + nombre + '\n' +
      (empresa ? '*Empresa:* ' + empresa + '\n' : '') +
      '*Producto:* ' + form.producto.value + '\n' +
      (mensaje ? '\n' + mensaje : '');
    window.open('https://wa.me/595985256700?text=' + encodeURIComponent(texto), '_blank', 'noopener');
  });
})();
