<?php
###### DATOS DINÁMICOS ######

function iniciales($texto){
    $palabras = explode(' ', trim($texto));
    $ini = '';
    foreach($palabras as $p){
        $ini .= strtoupper(substr($p,0,1));
    }
    return substr($ini,0,2);
}

######### CAMPOS DEL CLIENTE ##########
$li = '';

foreach ($lista as $key => $value){
    $$key = $value;

    $label = ucwords(str_replace('_',' ',$key));
    $value = strip_tags($value);

    $li .= '
    <div class="row border-bottom py-2">
        <div class="col-5 text-muted small font-weight-bold">'.$label.'</div>
        <div class="col-7 small">'.$value.'</div>
    </div>';
}

######### COMPROBANTES ESCANEADOS ##########
$li_escaneados = '';

$files = scandir(FCPATH.'content/cargar/');

foreach($files as $v){

    if( !strstr($v,'.pdf') ) continue;

    if( substr($v,0,4) == $id_clientes ){

        $archivo = str_replace('.pdf','',$v);

        $li_escaneados .= '
        <div class="border rounded p-2 mb-2" id="'.$archivo.'">

            <div class="d-flex justify-content-between align-items-center">

                <div>
                    <strong>'.$archivo.'.pdf</strong>
                </div>

                <div>

                    <button class="btn btn-sm btn-outline-primary"
                            onclick="mostrar_modal(\''.$archivo.'\')">
                        Mostrar
                    </button>

                    <button class="btn btn-sm btn-outline-success"
                            onclick="procesar_modal(\''.$archivo.'\')">
                        Procesar
                    </button>

                    <button class="btn btn-sm btn-outline-danger"
                            onclick="eliminar_modal(\''.$archivo.'\')">
                        Eliminar
                    </button>

                </div>

            </div>

        </div>';
    }
}
?>

<style>

.app-header{
    position:sticky;
    top:0;
    z-index:1000;
}

.kpi-card{
    border:0;
    border-left:4px solid;
    border-radius:8px;
}

.kpi-blue{ border-color:#007bff; }
.kpi-red{ border-color:#dc3545; }
.kpi-green{ border-color:#28a745; }

.sidebar{
    min-height:calc(100vh - 70px);
}

.fab{
    position:fixed;
    right:20px;
    bottom:20px;
    z-index:999;
}

</style>

<?= !isset($update) ? '' : $update ;?>

<div class="container-fluid p-0">
    
    <!-- HEADER -->
    <div class="app-header bg-primary text-white px-4 py-3 d-flex justify-content-between align-items-center shadow">

        <div class="d-flex align-items-center">

            <div class="bg-light text-dark rounded-circle d-flex align-items-center justify-content-center mr-3"
                 style="width:55px;height:55px;font-weight:bold;font-size:20px;">

                <?= iniciales($lista['razon_social']) ?>

            </div>

            <div>

                <div class="font-weight-bold">
                    <?= $lista['razon_social'] ?>
                </div>

                <small class="text-white-50">
                    Cliente #<?= $id_clientes ?>
                    ·
                    RUC <?= $lista['ruc'] ?>
                </small>

            </div>

        </div>

        <div>
            <a href="#"
               class="btn btn-sm btn-outline-dark btn-danger">
                IVA <?=$lista['cliente_iva']?>
            </a>
            <a href="#"
               class="btn btn-sm btn-outline-dark btn-danger">
                IRP <?=$lista['cliente_irp']?>
            </a>          
            <a href="<?=URL?>clientes/edit/<?=$this->uri->segment(3)?>"
               class="btn btn-sm btn-outline-light">
                Editar
            </a>

            <a href="<?=URL?>clientes/ruc/<?=$lista['ruc']?>"
               class="btn btn-sm btn-warning">
                Comprobantes
            </a>

            <a href="https://marangatu.set.gov.py/eset/login?user=<?=$lista['ruc']?>&pass=<?=$lista['marangatu_pass']?>"
               target="_BLANK"
               class="btn btn-sm btn-info">
                Marangatu
            </a>

        </div>

    </div>


    <!-- BODY -->
    <div class="row no-gutters">
        
        <!-- SIDEBAR -->
        <div class="col-md-2 bg-light border-right p-3 sidebar"> <h6 class="text-muted">📇 Contacto</h6> 
          <p class="mb-1"><strong>📞</strong>
          <?=$cliente->telefono?></p> 
          <p class="mb-1"><strong>📧
          </strong><?=$cliente->correo?></p> 
          <p class="mb-1"><strong>📍</strong>
          Fernado de la Mora</p> 
          <p class="mb-1"><strong>Marangatu</strong>Ruc=<?=$lista['ruc']?> pass=<?=$lista['marangatu_pass']?></p> 
          <hr> <h6 class="text-muted">
          ⚡ Estado</h6> <span class="badge badge-success px-3 py-2">Activo</span> <hr> <h6 class="text-muted">🚀 Acciones rápidas</h6> <button class="btn btn-outline-primary btn-sm btn-block mb-2">Nueva factura</button> <button class="btn btn-outline-secondary btn-sm btn-block mb-2">Registrar pago</button> <button class="btn btn-outline-dark btn-sm btn-block">Ver historial</button> </div>


        <!-- MAIN -->
        <div class="col-md-9 p-4 bg-white">

            <!-- KPIs -->
            <div class="row">

                <div class="col-md-4 mb-3">

                    <div class="card kpi-card kpi-red shadow-sm">

                        <div class="card-body">

                            <small class="text-muted">
                                Comprobantes
                            </small>

                            <h3 class="mb-0">
                                <?= count($resumen) ?>
                            </h3>

                        </div>

                    </div>

                </div>

                <div class="col-md-4 mb-3">

                    <div class="card kpi-card kpi-blue shadow-sm">

                        <div class="card-body">

                            <small class="text-muted">
                                PDFs cargados
                            </small>

                            <h3 class="mb-0">
                                <?= substr_count($li_escaneados,'border rounded') ?>
                            </h3>

                        </div>

                    </div>

                </div>

                <div class="col-md-4 mb-3">

                    <div class="card kpi-card kpi-green shadow-sm">

                        <div class="card-body">

                            <small class="text-muted">
                                Estado
                            </small>

                            <h5 class="mb-0 text-success">
                                Activo
                            </h5>

                        </div>

                    </div>

                </div>

            </div>


            <!-- TABS -->
            <ul class="nav nav-pills mb-4">

                <li class="nav-item">
                    <a class="nav-link active" data-toggle="pill" href="#tab_resumen">
                        Resumen
                    </a>
                </li>

                <li class="nav-item">
                    <a class="nav-link" data-toggle="pill" href="#tab_docs">
                        PDFs
                    </a>
                </li>

                <li class="nav-item">
                    <a class="nav-link" data-toggle="pill" href="#tab_subir">
                        Subir archivo
                    </a>
                </li>

            </ul>


            <div class="tab-content">

                <!-- RESUMEN -->
                <div class="tab-pane fade show active" id="tab_resumen">

                    <div class="card shadow-sm border-0 mb-4">

                        <div class="card-body">

                            <h5 class="mb-3">
                                📊 Resumen
                            </h5>

                            <?php foreach ($resumen as $v): ?>
                            <span class="badge bg-primary badge-sm text-white"><?= $v['periodo'] .' '. $v['cantidad']?></span>
                            <?php endforeach;?>

                        </div>

                    </div>

                </div>


                <!-- DOCUMENTOS -->
                <div class="tab-pane fade" id="tab_docs">

                    <div class="card shadow-sm border-0">

                        <div class="card-body">

                            <h5 class="mb-3">
                                📄 Comprobantes Escaneados
                            </h5>
                        		<button onclick="ocr_all()">Reconocer Texto (<?=$cantidad_ocr?>)</button>

                            <?=$li_escaneados?>
                          

                        </div>

                    </div>

                </div>


                <!-- SUBIR -->
                <div class="tab-pane fade" id="tab_subir">

                    <div class="card shadow-sm border-0 mb-4">

                        <div class="card-body">

                            <h5 class="mb-3">
                                📤 Agregar PDF
                            </h5>

                            <form action="<?=URL?>clientes/show/<?=$id_clientes?>"
                                  method="post"
                                  enctype="multipart/form-data">

                                <div class="form-group">

                                    <input type="file"
                                           name="agregar_file_pdf"
                                           class="form-control"
                                           accept=".pdf">

                                </div>

                                <button class="btn btn-primary">
                                    Guardar PDF
                                </button>

                            </form>

                        </div>

                    </div>


                    <div class="card shadow-sm border-0">

                        <div class="card-body">

                            <h5 class="mb-3">
                                📷 Agregar por foto
                            </h5>

                            <?= !isset($add_comprobante) ? '' : $add_comprobante ;?>

                        </div>

                    </div>

                </div>

            </div>

        </div>

    </div>


    <!-- FLOAT BUTTON -->
    <div class="fab">

        <button class="btn btn-primary btn-lg rounded-circle shadow"
                onclick="ocr_all()">

            OCR

        </button>

    </div>

</div>

<?= !isset($modal) ? '' : $modal ;?>
<?= modalvacio() ?>

<script>

function mostrar_modal(archivo){

    var url = "<?=URL?>"+"comprobantes_cargar/mostrar_pdf/"+archivo;

    $('#modal_contenido').html('cargando...');

    $.get(url,function(data,status){

        setTimeout(function(){

            $('#modal_contenido').html(data);

        },200);

    });

    setTimeout(function(){

        $("#modal_expediente").modal();

    },500);
}


function procesar_modal(archivo){

    var url = "<?=URL?>"+"comprobantes_cargar/pdf/"+archivo;

    $('#modal_contenido').html('Procesando...');

    $.get(url,function(data,status){

        setTimeout(function(){

            $('#modal_contenido').html(data);
            $('#'+archivo).html('');

        },200);

    });

    setTimeout(function(){

        $("#modal_expediente").modal();

    },500);
}


function eliminar_modal(archivo){

    if(confirm("¿Eliminar archivo?")){

        var url = "<?=URL?>"+"comprobantes_cargar/eliminar/"+archivo;

        $('#modal_contenido').html('Eliminando...');

        $.get(url,function(data,status){

            setTimeout(function(){

                $('#modal_contenido').html(data);
                $('#'+archivo).html('');

            },200);

        });

        setTimeout(function(){

            $("#modal_expediente").modal();

        },500);
    }
}


function ocr_all(){

    var url = "<?=URL?>"+"comprobantes/ocr_all/";

    $('#modal_contenido').html('Reconociendo texto...');

    $.get(url,function(data,status){

        setTimeout(function(){

            $('#modal_contenido').html(data);

        },200);

    });

    setTimeout(function(){

        $("#modal_expediente").modal();

    },500);
}

</script>