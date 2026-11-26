<?php
/** @var string $BASE */  // Variable global para datos de F3
/** @var array $data */   // Variable global para datos de F3
/** @var \F3 $f3 */       // Instancia global de Fat-Free Framework (opcional, si la usas)

// Se obtiene el ID
$DataID = $data['Fnc_Codification']->encryptDecrypt('encrypt', $data['rowData']['idMaquina']);
?>
<div class="col-xs-12 col-sm-12 col-md-12 col-lg-12 col-xl-12 col-xxl-12" data-aos="fade-up" data-aos-delay="600" data-aos-offset="200" data-aos-duration="500">
    <div class="card">

        <?php
        // Datos
        $Title          = 'Resumen Máquinas';
        $SubTitle       = 'Resumen de la Máquina '.($data['rowData']['Nombre'] ?? '');
        $Text           = 'Información general y datos asociados a la Máquina';
        $IMG            = $BASE.'/img/img-backgrounds/Maquinas_1.jpg';
        $Title_color    = 25;
        $SubTitle_color = 17;
        $Text_color     = 40;
        // Imprimo
        echo $data['Fnc_WidgetsViews']->headerProfile($Title, $SubTitle, $Text, $IMG, $Title_color, $SubTitle_color, $Text_color);
        ?>

        <div class="card-body pt-3">

            <ul class="nav nav-tabs nav-tabs-bordered d-grid d-md-flex justify-content-md-between">
                <li class="nav-item flex-fill"><button class="nav-link w-100 active" data-bs-toggle="tab" data-bs-target="#resumen"><i class="bi bi-card-list"></i> Resumen</button></li>
                <li class="nav-item flex-fill"><button class="nav-link w-100" data-bs-toggle="tab" data-bs-target="#resumen-edit"><i class="bi bi-pencil-square"></i> Editar Datos</button></li>
                <li class="nav-item flex-fill"><button class="nav-link w-100" data-bs-toggle="tab" data-bs-target="#resumen-img"><i class="bi bi-image"></i> Cambiar Imagen</button></li>
                <?php if($data['UserData']["maquinasListadoVerDocumentos"] === 2){ ?>
                    <li class="nav-item flex-fill"><button class="nav-link w-100" data-bs-toggle="tab" data-bs-target="#resumen-documentos" onclick="tabDocumentosLoadList()"><i class="bi bi-file-text"></i> Documentos</button></li>
                <?php } ?>
                <li class="nav-item flex-fill dropdown">
                    <button class="nav-link w-100 dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                        <i class="bi bi-plus-square"></i> Ver Mas
                    </button>
                    <ul class="dropdown-menu view-more-menu w-100">
                        <li><button class="dropdown-item w-100" data-bs-toggle="tab" data-bs-target="#resumen-obs" onclick="tabObsLoadList()"><i class="bi bi-chat-dots"></i> Observaciones</button></li>
                        <?php if($data['UserData']["maquinasListadoComponentes"] === 2){ ?>
                            <li><button class="dropdown-item w-100" data-bs-toggle="tab" data-bs-target="#resumen-componentes" onclick="tabComponentesLoadList()"><i class="bi bi-puzzle"></i> Componentes</button></li>
                        <?php } ?>
                        <?php if($data['UserData']["maquinasListadoTelemetria"] === 2){ ?>
                            <li><button class="dropdown-item w-100" data-bs-toggle="tab" data-bs-target="#resumen-tel-config"><i class="bi bi-tools"></i> Configuración</button></li>
                            <?php if($data['rowData']['id_Sensores']==1){ ?>
                                <li><button class="dropdown-item w-100" data-bs-toggle="tab" data-bs-target="#resumen-tel-sensores" onclick="tabSensoresLoadList()"><i class="bi bi-diagram-3"></i> Sensores</button></li>
                                <li><button class="dropdown-item w-100" data-bs-toggle="tab" data-bs-target="#resumen-tel-alarmas"  onclick="tabAlarmasLoadList()"><i class="bi bi-megaphone"></i> Alarmas Personalizadas</button></li>
                            <?php } ?>
                        <?php } ?>
                    </ul>
                </li>

            </ul>
            <div class="tab-content pt-2">

                <div class="tab-pane fade show active" id="resumen">
                    <?php require_once('maquinasListado-Resumen-Update.php'); ?>
                </div>

                <div class="tab-pane fade" id="resumen-edit">

                    <form id="FormEditData" name="FormEditData" autocomplete="off" method="POST" action="" role="form" novalidate enctype="multipart/form-data" aria-label="Formulario de ejecucion">
                        <div class="d-flex justify-content-center pt-4">
                            <div class="col-xs-12 col-sm-12 col-md-10 col-lg-9 col-xl-8 col-xxl-6">
                                <?php
                                //se dibujan los inputs
                                $data['Fnc_FormInputs']->formTittle(['Tipo' => 4,'Texto' => 'Básicos', 'Clase' => 'box-title text-color-red-dark']);
                                $data['Fnc_FormInputs']->formInput(['FormType' => 1,  'Placeholder' => 'Nombre',         'Name' => 'Nombre',           'Id' => 'Edit_Nombre',            'Value' => ($data['rowData']['Nombre'] ?? ''),           'Required' => 2]);
                                $data['Fnc_FormInputs']->formInput(['FormType' => 1,  'Placeholder' => 'Identificador',  'Name' => 'CodIdentificador', 'Id' => 'Edit_CodIdentificador',  'Value' => ($data['rowData']['CodIdentificador'] ?? ''), 'Required' => 1,'Icon' => 'ri-barcode-line']);
                                $data['Fnc_FormInputs']->formTextarea([               'Placeholder' => 'Descripcion',    'Name' => 'Descripcion',      'Id' => 'Edit_Descripcion',       'Value' => ($data['rowData']['Descripcion'] ?? ''),      'Required' => 1]);

                                $data['Fnc_FormInputs']->formTittle(['Tipo' => 4,'Texto' => 'Ubicación', 'Clase' => 'box-title text-color-red-dark']);
                                $data['Fnc_FormInputs']->formInput(['FormType' => 1,  'Placeholder' => 'Latitud',        'Name' => 'Latitud',          'Id' => 'Edit_Latitud',           'Value' => ($data['rowData']['Latitud'] ?? ''),          'Required' => 1,'Icon' => 'bi bi-geo-alt']);
                                $data['Fnc_FormInputs']->formInput(['FormType' => 1,  'Placeholder' => 'Longitud',       'Name' => 'Longitud',         'Id' => 'Edit_Longitud',          'Value' => ($data['rowData']['Longitud'] ?? ''),         'Required' => 1,'Icon' => 'bi bi-geo-alt']);
                                ?>
                                <div class="square-rounded-2 square-border-3 w-100 mb-3">
                                    <?php
                                    $hasGeo = isset($data['rowData']['Latitud'], $data['rowData']['Longitud'])&&$data['rowData']['Latitud']!==''&&$data['rowData']['Longitud']!==''&&$data['rowData']['Latitud']!='0'&&$data['rowData']['Longitud']!='0';
                                    // Valido segun mapa
                                    switch ($data['UserData']['Config_motorMap']) {
                                        /********************************/
                                        // Google maps
                                        case 1:
                                            # code...
                                            break;
                                        /********************************/
                                        // leaFlet maps
                                        case 2:
                                            // Marcador solo si hay ubicacion
                                            $arrMarkers = [];
                                            if($hasGeo){
                                                $arrMarkers = [
                                                    [
                                                        $data['rowData']['Latitud'],
                                                        $data['rowData']['Longitud'],
                                                        'A',
                                                        '#81a1c1',
                                                        "<i class='bi bi-cursor-fill text-primary'></i>",
                                                        '<b>Equipo</b><br>'.htmlspecialchars((string)$data['rowData']['Nombre'], ENT_QUOTES, 'UTF-8')
                                                    ],
                                                ];
                                            }
                                            $Options = [
                                                'Latitud'             => $hasGeo ? $data['rowData']['Latitud']  : -33.45,  //Centro de Chile si no hay ubicacion
                                                'Longitud'            => $hasGeo ? $data['rowData']['Longitud'] : -70.66,
                                                'ID_Map'              => 'map_maquina_edit',                               //ID del div donde se dibuja el html
                                                'Zoom'                => $hasGeo ? 16 : 5,                                 //Zoom del mapa
                                                'attribution'         => '&copy; Ubicacion',                               //Pie de pagina del mapa
                                                'arrMarkers'          => $arrMarkers,                                      //array con los marcadores
                                                'defaultLayer'        => 'Esri_WorldTopoMap',                              //Layer a mostrar en la carga
                                                'ConfMode'            => 4,                                                //Modo del mapa
                                                'events'              => true,                                             //Marcador al hacer click en el mapa
                                                'dragabbleMarker'     => true,                                             //Marcadores movibles
                                                'dragabbleFormItems'  => 'Edit_Latitud,Edit_Longitud',                     //Inputs que se actualizan
                                            ];
                                            echo $data['Fnc_WidgetsMaps']->leaFletMap_from_gps($Options);
                                            break;
                                    }
                                    ?>
                                </div>
                                <script>
                                    document.querySelector('button[data-bs-target="#resumen-edit"]').addEventListener('shown.bs.tab', function () {
                                        setTimeout(function () {
                                            if (typeof map_maquina_edit !== 'undefined') { map_maquina_edit.invalidateSize(); }
                                        }, 50);
                                    });
                                </script>
                                <?php

                                $data['Fnc_FormInputs']->formTittle(['Tipo' => 4,'Texto' => 'Administración', 'Clase' => 'box-title text-color-red-dark']);
                                $data['Fnc_FormInputs']->formSelect([   'Placeholder' => 'Estado',  'Name' => 'idEstado', 'Id' => 'Edit_idEstado', 'Value' => ($data['rowData']['idEstado'] ?? ''),'Required' => 2,'arrData' => $data['arrEstado']]);

                                //datos ocultos
                                $data['Fnc_FormInputs']->formInputHidden(['Name' => 'idMaquina','Value' => $data['rowData']['idMaquina'],'Required' => 2]);
                                ?>
                                <div class="d-grid gap-2 d-md-flex justify-content-md-center">
                                    <button type="submit" class="btn btn-success"><i class="bx bx-save"></i> Guardar Cambios</button>
                                </div>
                            </div>
                        </div>
                    </form>

                </div>

                <div class="tab-pane fade" id="resumen-img">
                    <div class="d-flex justify-content-center pt-4">
                        <div class="col-xs-12 col-sm-12 col-md-10 col-lg-9 col-xl-8 col-xxl-6">
                            <h4 class="title_h4 box-title text-color-red-dark">
                                <div class="d-grid gap-2 d-md-flex justify-content-md-between">
                                    Imagen de <?php echo $data['rowData']['Nombre']; ?>
                                </div>
                            </h4>
                        </div>
                    </div>
                    <div class="clearfix"></div>
                    <?php
                    if(isset($data['rowData']['Direccion_img'])&&$data['rowData']['Direccion_img']!=''){ ?>
                        <div class="d-flex justify-content-center pt-4">
                            <div class="col-xs-12 col-sm-8 col-md-6 col-lg-6 col-xl-4 col-xxl-3">
                                <div class="d-flex justify-content-center">
                                    <img src="<?php echo $data['UserData']['MainPathUrl'].$data['rowData']['Direccion_img']; ?>" alt="Profile" class="square-rounded-2 square-border-3 w-100">
                                </div>
                                <div class="d-flex justify-content-center pt-2">
                                    <button  onclick="delIMG('<?php echo $data['rowData']['Direccion_img']; ?>')" class="btn btn-danger btn-sm"><i class="bi bi-trash"></i> Borrar Imagen</button>
                                </div>
                            </div>
                        </div>
                    <?php }else{ ?>
                        <div class="d-flex justify-content-center pt-3">
                            <div class="col-xs-12 col-sm-12 col-md-8 col-lg-8 col-xl-6 col-xxl-5">
                                <?php
                                // Se construye el dato
                                $ExtraData  = '"idMaquina": '.$data['rowData']['idMaquina'];
                                $ExtraData .= ',"idEstado": '.$data['rowData']['idEstado'];
                                $ExtraData .= ',"Nombre": "'.$data['rowData']['Nombre'].'"';
                                // Se imprime el dato
                                $data['Fnc_FormInputs']->formUploadIMG(['Name' => 'Direccion_img','URL' => $BASE.'/'.$data['UserAccess']['RouteAccess'].'/update','ExtraData' => $ExtraData]);?>
                            </div>
                        </div>
                    <?php } ?>
                </div>

                <?php if($data['UserData']["maquinasListadoVerDocumentos"] === 2){ ?>
                    <div class="tab-pane fade" id="resumen-documentos">
                        <h5 class="text-color-red-dark">
                            <div class="d-grid gap-2 d-md-flex justify-content-md-between">
                                Documentos de <?php echo $data['rowData']['Nombre']; ?>
                                <button type="button" class="btn btn-success"  onclick="tabDocumentosNew('<?php echo $DataID['data']; ?>')"><i class="bi bi-file-earmark"></i> Crear Nuevo</button>
                            </div>
                        </h5>
                        <div class="clearfix"></div>
                        <div class="table-responsive" id="tabDocumentosDataTable">

                        </div>
                    </div>
                <?php } ?>

                <div class="tab-pane fade" id="resumen-obs">
                    <h5 class="text-color-red-dark">
                        <div class="d-grid gap-2 d-md-flex justify-content-md-between">
                            Observaciones de <?php echo $data['rowData']['Nombre']; ?>
                            <button type="button" class="btn btn-success"  onclick="tabObsNew('<?php echo $DataID['data']; ?>')"><i class="bi bi-file-earmark"></i> Crear Nuevo</button>
                        </div>
                    </h5>
                    <div class="clearfix"></div>
                    <div class="table-responsive" id="tabObsDataTable">

                    </div>
                </div>

                <?php if($data['UserData']["maquinasListadoComponentes"] === 2){ ?>
                    <div class="tab-pane fade" id="resumen-componentes">
                        <h5 class="text-color-red-dark">
                            <div class="d-grid gap-2 d-md-flex justify-content-md-between">
                                Componentes de <?php echo $data['rowData']['Nombre']; ?>
                                <button type="button" class="btn btn-success"  onclick="tabComponentesNew('<?php echo $DataID['data']; ?>')"><i class="bi bi-file-earmark"></i> Crear Nuevo</button>
                            </div>
                        </h5>
                        <div class="clearfix"></div>
                        <div class="table-responsive" id="tabComponentesDataTable">

                        </div>
                    </div>
                <?php } ?>

                <?php if($data['UserData']["maquinasListadoTelemetria"] === 2){ ?>

                    <div class="tab-pane fade" id="resumen-tel-config">
                        <h5 class="box-title text-color-red-dark">Configuración de <?php echo $data['rowData']['Nombre']; ?></h5>
                        <div class="clearfix"></div>
                        <div class="table-responsive" id="tabObsConfigTable">
                            <?php require_once('maquinasListado-Resumen-Config.php'); ?>
                        </div>
                    </div>

                    <?php if($data['rowData']['id_Sensores']==1){ ?>
                        <div class="tab-pane fade" id="resumen-tel-sensores">
                            <h5 class="text-color-red-dark">
                                <div class="d-grid gap-2 d-md-flex justify-content-md-between">
                                    Sensores de <?php echo $data['rowData']['Nombre']; ?>
                                    <div class="d-grid gap-2 d-md-flex">
                                        <button type="button" class="btn btn-primary"  onclick="guardarOrdenSensores()"><i class="bi bi-arrow-down-up"></i> Guardar Orden</button>
                                        <button type="button" class="btn btn-success"  onclick="tabSensoresNew('<?php echo $DataID['data']; ?>')"><i class="bi bi-file-earmark"></i> Crear Nuevo</button>
                                    </div>
                                </div>
                            </h5>
                            <div class="clearfix"></div>
                            <div class="table-responsive" id="tabSensoresDataTable">

                            </div>
                        </div>

                        <div class="tab-pane fade" id="resumen-tel-alarmas">
                            <h5 class="text-color-red-dark">
                                <div class="d-grid gap-2 d-md-flex justify-content-md-between">
                                    Alarmas Personalizadas de <?php echo $data['rowData']['Nombre']; ?>
                                    <button type="button" class="btn btn-success"  onclick="tabAlarmasNew('<?php echo $DataID['data']; ?>')"><i class="bi bi-file-earmark"></i> Crear Nuevo</button>
                                </div>
                            </h5>
                            <div class="clearfix"></div>
                            <div class="table-responsive" id="tabAlarmasDataTable">

                            </div>
                        </div>
                    <?php } ?>
                <?php } ?>

            </div>

        </div>
    </div>
</div>

<div class="clearfix"></div>
<div class="d-grid gap-2 d-md-flex justify-content-md-end">
    <a href="<?php echo $BASE.'/'.$data['UserAccess']['RouteAccess'].'/listAll'; ?>" class="btn btn-danger float-end"><i class="bi bi-arrow-left-circle"></i> Volver</a>
</div>
<div class="clearfix"></div>

<style>
    /* Fila de sensor durante el arrastre (ghost) */
    #tabSensoresDataBody .sensor-ghost { opacity: .4; background: #f5f5f5; }
    /* Clon que sigue al cursor en modo fallback (KvSortable 1.5.1) */
    #tabSensoresDataBody .sensor-dragging { list-style: none; opacity: .95 !important; background: #fff; border: 1px solid rgba(0,0,0,.125); border-radius: .25rem; box-shadow: 0 .5rem 1rem rgba(0,0,0,.15); width: var(--sensor-drag-width, auto) !important; transform: translateX(-15px); display: block; }
</style>

<script>
    /*********************************************************************/
    /*                      EJECUCION DE LA LOGICA                       */
    /*********************************************************************/
    /************************************/
    $("#FormEditData").submit(function(e) {
        //Se validan los datos de los formularios
        var validatorResult = validator.checkAll(this);
        //verifico el resultado
        if(validatorResult.valid===false){
            return !!validatorResult.valid;
        }else{
            // Si ya se está ejecutando, salimos
            if (ejecutandoForm.valor) return;
            //Cambio los valores
            ejecutandoForm.valor = true;
            //Ejecucion normal
            e.preventDefault();
            //Cargo el loader
            $('#PDloader').show();
            //Ejecuto
            let Metodo      = 'POST';
            let Direccion   = '<?php echo $BASE.'/'.$data['UserAccess']['RouteAccess'].'/update'; ?>';
            let Informacion = $("#FormEditData").serialize();
            const Options     = {
                UpdateDiv : [
                    {Div:'#resumen', fromData:'<?php echo $BASE.'/'.$data['UserAccess']['RouteAccess'].'/resumenUpdate/'.$DataID['data']; ?>'},
                ],
                showNoti:'Datos Editados Correctamente',
                triggerTab:'.nav-tabs button[data-bs-target="#resumen"]',
                closeObject:'#PDloader',
                changeValForm: ejecutandoForm,
            };
            //Se envian los datos al formulario
            SendDataForms(Metodo, Direccion, Informacion, Options);
        }
    });

    /*********************************************************************/
    /*                             IMAGENES                              */
    /*********************************************************************/
    /************************************/
    function delIMG(File) {
        Swal.fire({
            title: "Borrar Imagen",
            text: "Esta a punto de borrar la imagen, ¿Desea continuar?",
            icon: "warning",
            confirmButtonColor: "#81A1C1",
            confirmButtonText: "<i class='bi bi-check-circle'></i> Si, borrar",
            showCancelButton: true,
            cancelButtonText: "<i class='bi bi-x-circle'></i> Cancelar",
            cancelButtonColor: "#EA5757",
            reverseButtons: true,
        }).then((result) => {
            if (result.isConfirmed) {
                //Cargo el loader
                $('#PDloader').show();
                //Ejecuto
                let Metodo      = 'PUT';
                let Direccion   = '<?php echo $BASE.'/'.$data['UserAccess']['RouteAccess'].'/delFiles'; ?>';
                let Informacion = {
                    "idMaquina": <?php echo $data['rowData']['idMaquina']; ?>,
                    "Direccion_img": File
                };
                const Options     = {
                    Destino:'<?php echo $BASE.'/'.$data['UserAccess']['RouteAccess'].'/resumen/'.$DataID['data']; ?>',
                    closeObject:'#PDloader',
                };
                //Se envian los datos al formulario
                SendDataForms(Metodo, Direccion, Informacion, Options);
            }
        });
    }

    <?php if($data['UserData']["maquinasListadoVerDocumentos"] === 2){ ?>
        /*********************************************************************/
        /*                            DOCUMENTOS                             */
        /*********************************************************************/
        // Variables
        let DocumentosLoad = 0;
        /************************************/
        function tabDocumentosLoadList() {
            //Comparo
            if(DocumentosLoad===0){
                //Cargo el loader
                $('#PDloader').show();
                //Ejecuto
                let Div       = '#tabDocumentosDataTable';
                let URL       = '<?php echo $BASE.'/'.$data['UserAccess']['RouteAccess'].'/documentos/updateList/'.$DataID['data']; ?>';
                const Options = {
                    closeObject:'#PDloader',
                    refreshTables:'true',
                };
                //Se envian los datos al formulario
                UpdateContentId(Div, URL, Options);
                //Indico que esta cargado
                DocumentosLoad = 1;
            }
        }
        /************************************/
        function tabDocumentosNew(ID) {
            //Cargo el loader
            $('#PDloader').show();
            //Ejecuto
            let Div       = '#modalContent-lg';
            let URL       = '<?php echo $BASE.'/'.$data['UserAccess']['RouteAccess'].'/documentos/new/'; ?>'+ID;
            const Options = {
                showModal : '#viewModal-lg',
                closeObject:'#PDloader',
            };
            //Se envian los datos al formulario
            UpdateContentId(Div, URL, Options);
        }
        /************************************/
        function tabDocumentosView(ID) {
            //Cargo el loader
            $('#PDloader').show();
            //Ejecuto
            let Div       = '#modalContent-lg';
            let URL       = '<?php echo $BASE.'/'.$data['UserAccess']['RouteAccess'].'/documentos/view/'; ?>'+ID;
            const Options = {
                showModal : '#viewModal-lg',
                closeObject:'#PDloader',
            };
            //Se envian los datos al formulario
            UpdateContentId(Div, URL, Options);
        }
        /************************************/
        function tabDocumentosEdit(ID) {
            //Cargo el loader
            $('#PDloader').show();
            //Ejecuto
            let Div       = '#modalContent-lg';
            let URL       = '<?php echo $BASE.'/'.$data['UserAccess']['RouteAccess'].'/documentos/getID/'; ?>'+ID;
            const Options = {
                showModal : '#viewModal-lg',
                closeObject:'#PDloader',
            };
            //Se envian los datos al formulario
            UpdateContentId(Div, URL, Options);
        }
        /************************************/
        function tabDocumentosDel(ID, Dato) {
            Swal.fire({
                title: "Borrar Dato",
                text: "Esta a punto de eliminar el dato " + Dato + ", ¿Desea continuar?",
                icon: "warning",
                confirmButtonColor: "#81A1C1",
                confirmButtonText: "<i class='bi bi-check-circle'></i> Si, borrar",
                showCancelButton: true,
                cancelButtonText: "<i class='bi bi-x-circle'></i> Cancelar",
                cancelButtonColor: "#EA5757",
                reverseButtons: true,
            }).then((result2) => {
                if (result2.isConfirmed) {
                    //Cargo el loader
                    $('#PDloader').show();
                    //Ejecuto
                    let Metodo      = 'DELETE';
                    let Direccion   = '<?php echo $BASE.'/'.$data['UserAccess']['RouteAccess'].'/documentos'; ?>';
                    let Informacion = {"idDocumentos": ID};
                    const Options     = {
                        UpdateDiv : [
                            {Div:'#tabDocumentosDataTable', fromData:'<?php echo $BASE.'/'.$data['UserAccess']['RouteAccess'].'/documentos/updateList/'.$DataID['data']; ?>', refreshTbl:'true'}
                        ],
                        showNoti:'Dato Borrado Correctamente',
                        closeObject:'#PDloader',
                    };
                    //Se envian los datos al formulario
                    SendDataForms(Metodo, Direccion, Informacion, Options);
                }
            });
        }
    <?php } ?>
    /*********************************************************************/
    /*                          OBSERVACIONES                            */
    /*********************************************************************/
    // Variables
    let ObsLoad = 0;
    /************************************/
    function tabObsLoadList() {
        //Comparo
        if(ObsLoad===0){
            //Cargo el loader
            $('#PDloader').show();
            //Ejecuto
            let Div       = '#tabObsDataTable';
            let URL       = '<?php echo $BASE.'/'.$data['UserAccess']['RouteAccess'].'/observaciones/updateList/'.$DataID['data']; ?>';
            const Options = {
                closeObject:'#PDloader',
                refreshTables:'true',
            };
            //Se envian los datos al formulario
            UpdateContentId(Div, URL, Options);
            //Indico que esta cargado
            ObsLoad = 1;
        }
    }
    /************************************/
    function tabObsNew(ID) {
        //Cargo el loader
        $('#PDloader').show();
        //Ejecuto
        let Div       = '#modalContent-lg';
        let URL       = '<?php echo $BASE.'/'.$data['UserAccess']['RouteAccess'].'/observaciones/new/'; ?>'+ID;
        const Options = {
            showModal : '#viewModal-lg',
            closeObject:'#PDloader',
        };
        //Se envian los datos al formulario
        UpdateContentId(Div, URL, Options);
    }
    /************************************/
    function tabObsView(ID) {
        //Cargo el loader
        $('#PDloader').show();
        //Ejecuto
        let Div       = '#modalContent-lg';
        let URL       = '<?php echo $BASE.'/'.$data['UserAccess']['RouteAccess'].'/observaciones/view/'; ?>'+ID;
        const Options = {
            showModal : '#viewModal-lg',
            closeObject:'#PDloader',
        };
        //Se envian los datos al formulario
        UpdateContentId(Div, URL, Options);
    }
    /************************************/
    function tabObsEdit(ID) {
        //Cargo el loader
        $('#PDloader').show();
        //Ejecuto
        let Div       = '#modalContent-lg';
        let URL       = '<?php echo $BASE.'/'.$data['UserAccess']['RouteAccess'].'/observaciones/getID/'; ?>'+ID;
        const Options = {
            showModal : '#viewModal-lg',
            closeObject:'#PDloader',
        };
        //Se envian los datos al formulario
        UpdateContentId(Div, URL, Options);
    }
    /************************************/
    function tabObsDel(ID, Dato) {
        Swal.fire({
            title: "Borrar Dato",
            text: "Esta a punto de eliminar el dato " + Dato + ", ¿Desea continuar?",
            icon: "warning",
            confirmButtonColor: "#81A1C1",
            confirmButtonText: "<i class='bi bi-check-circle'></i> Si, borrar",
            showCancelButton: true,
            cancelButtonText: "<i class='bi bi-x-circle'></i> Cancelar",
            cancelButtonColor: "#EA5757",
            reverseButtons: true,
        }).then((result2) => {
            if (result2.isConfirmed) {
                //Cargo el loader
                $('#PDloader').show();
                //Ejecuto
                let Metodo      = 'DELETE';
                let Direccion   = '<?php echo $BASE.'/'.$data['UserAccess']['RouteAccess'].'/observaciones'; ?>';
                let Informacion = {"idObservaciones": ID};
                const Options     = {
                    UpdateDiv : [
                        {Div:'#tabObsDataTable', fromData:'<?php echo $BASE.'/'.$data['UserAccess']['RouteAccess'].'/observaciones/updateList/'.$DataID['data']; ?>', refreshTbl:'true'}
                    ],
                    showNoti:'Dato Borrado Correctamente',
                    closeObject:'#PDloader',
                };
                //Se envian los datos al formulario
                SendDataForms(Metodo, Direccion, Informacion, Options);
            }
        });
    }

    <?php if($data['UserData']["maquinasListadoComponentes"] === 2){ ?>
        /*********************************************************************/
        /*                            COMPONENTES                            */
        /*********************************************************************/
        // Variables
        let ComponentesLoad = 0;
        /************************************/
        function tabComponentesLoadList() {
            //Comparo
            if(ComponentesLoad===0){
                //Cargo el loader
                $('#PDloader').show();
                //Ejecuto
                let Div       = '#tabComponentesDataTable';
                let URL       = '<?php echo $BASE.'/'.$data['UserAccess']['RouteAccess'].'/componentes/updateList/'.$DataID['data']; ?>';
                const Options = {
                    closeObject:'#PDloader',
                    refreshTables:'true',
                };
                //Se envian los datos al formulario
                UpdateContentId(Div, URL, Options);
                //Indico que esta cargado
                ComponentesLoad = 1;
            }
        }
        /************************************/
        function tabComponentesNew(ID) {
            //Cargo el loader
            $('#PDloader').show();
            //Ejecuto
            let Div       = '#modalContent-lg';
            let URL       = '<?php echo $BASE.'/'.$data['UserAccess']['RouteAccess'].'/componentes/new/'; ?>'+ID;
            const Options = {
                showModal : '#viewModal-lg',
                closeObject:'#PDloader',
            };
            //Se envian los datos al formulario
            UpdateContentId(Div, URL, Options);
        }
        /************************************/
        function tabComponentesNewSub(ID, idPlain) {
            //Cargo el loader
            $('#PDloader').show();
            //Ejecuto
            let Div       = '#modalContent-lg';
            let URL       = '<?php echo $BASE.'/'.$data['UserAccess']['RouteAccess'].'/componentes/newSub/'; ?>'+ID;
            const Options = {
                showModal : '#viewModal-lg',
                closeObject:'#PDloader',
            };
            //Se envian los datos al formulario
            UpdateContentId(Div, URL, Options);
        }
        /************************************/
        function tabComponentesView(ID) {
            //Cargo el loader
            $('#PDloader').show();
            //Ejecuto
            let Div       = '#modalContent-lg';
            let URL       = '<?php echo $BASE.'/'.$data['UserAccess']['RouteAccess'].'/componentes/view/'; ?>'+ID;
            const Options = {
                showModal : '#viewModal-lg',
                closeObject:'#PDloader',
            };
            //Se envian los datos al formulario
            UpdateContentId(Div, URL, Options);
        }
        /************************************/
        function tabComponentesEdit(ID) {
            //Cargo el loader
            $('#PDloader').show();
            //Ejecuto
            let Div       = '#modalContent-lg';
            let URL       = '<?php echo $BASE.'/'.$data['UserAccess']['RouteAccess'].'/componentes/getID/'; ?>'+ID;
            const Options = {
                showModal : '#viewModal-lg',
                closeObject:'#PDloader',
            };
            //Se envian los datos al formulario
            UpdateContentId(Div, URL, Options);
        }
        /************************************/
        function tabComponentesDel(ID, Dato) {
            Swal.fire({
                title: "Borrar Dato",
                text: "Esta a punto de eliminar el dato " + Dato + ", ¿Desea continuar?",
                icon: "warning",
                confirmButtonColor: "#81A1C1",
                confirmButtonText: "<i class='bi bi-check-circle'></i> Si, borrar",
                showCancelButton: true,
                cancelButtonText: "<i class='bi bi-x-circle'></i> Cancelar",
                cancelButtonColor: "#EA5757",
                reverseButtons: true,
            }).then((result2) => {
                if (result2.isConfirmed) {
                    //Cargo el loader
                    $('#PDloader').show();
                    //Ejecuto
                    let Metodo      = 'DELETE';
                    let Direccion   = '<?php echo $BASE.'/'.$data['UserAccess']['RouteAccess'].'/componentes'; ?>';
                    let Informacion = {"idComponentes": ID};
                    const Options     = {
                        UpdateDiv : [
                            {Div:'#tabComponentesDataTable', fromData:'<?php echo $BASE.'/'.$data['UserAccess']['RouteAccess'].'/componentes/updateList/'.$DataID['data']; ?>', refreshTbl:'true'}
                        ],
                        showNoti:'Dato Borrado Correctamente',
                        closeObject:'#PDloader',
                    };
                    //Se envian los datos al formulario
                    SendDataForms(Metodo, Direccion, Informacion, Options);
                }
            });
        }
        /************************************/
        function tabComponentesToggleHijos(ID, idPlain) {
            //Variables
            let Contenedor = '#tabCompHijos'+idPlain;
            let Fila       = '#tabCompHijosRow'+idPlain;
            //Si ya esta visible, solo se colapsa
            if ($(Fila).is(':visible')) {
                $(Fila).hide();
                return;
            }
            //Lazy-load: los hijos se cargan una sola vez por nodo
            if ($.trim($(Contenedor).html()) === '') {
                //Cargo el loader
                $('#PDloader').show();
                //Ejecuto
                let Div       = Contenedor;
                let URL       = '<?php echo $BASE.'/'.$data['UserAccess']['RouteAccess'].'/componentes/hijos/'; ?>'+ID;
                const Options = {
                    refreshTables:'true',
                    closeObject:'#PDloader',
                };
                //Se envian los datos al formulario
                UpdateContentId(Div, URL, Options);
            }
            //Se muestra el contenedor
            $(Fila).show();
        }
    <?php } ?>
    <?php if($data['UserData']["maquinasListadoTelemetria"] === 2){ ?>
        /*********************************************************************/
        /*                            Componentes                             */
        /*********************************************************************/
        $("#FormEditConfiguracion").submit(function(e) {
            //Se validan los datos de los formularios
            var validatorResult = validator.checkAll(this);
            //verifico el resultado
            if(validatorResult.valid===false){
                return !!validatorResult.valid;
            }else{
                // Si ya se está ejecutando, salimos
                if (ejecutandoForm.valor) return;
                //Cambio los valores
                ejecutandoForm.valor = true;
                //Ejecucion normal
                e.preventDefault();
                //Cargo el loader
                $('#PDloader').show();
                //Ejecuto
                let Metodo      = 'POST';
                let Direccion   = '<?php echo $BASE.'/'.$data['UserAccess']['RouteAccess'].'/update'; ?>';
                let Informacion = $("#FormEditConfiguracion").serialize();
                const Options     = {
                    UpdateDiv : [
                        {Div:'#resumen', fromData:'<?php echo $BASE.'/'.$data['UserAccess']['RouteAccess'].'/resumenUpdate/'.$DataID['data']; ?>'},
                    ],
                    showNoti:'Datos Editados Correctamente',
                    triggerTab:'.nav-tabs button[data-bs-target="#resumen"]',
                    closeObject:'#PDloader',
                    changeValForm: ejecutandoForm,
                };
                //Se envian los datos al formulario
                SendDataForms(Metodo, Direccion, Informacion, Options);
            }
        });
        <?php if($data['rowData']['id_Sensores']==1){ ?>
            /*********************************************************************/
            /*                             SENSORES                              */
            /*********************************************************************/
            // Variables
            let SensoresLoad = 0;
            /************************************/
            function tabSensoresLoadList() {
                //Comparo
                if(SensoresLoad===0){
                    //Cargo el loader
                    $('#PDloader').show();
                    //Ejecuto
                    let Div       = '#tabSensoresDataTable';
                    let URL       = '<?php echo $BASE.'/'.$data['UserAccess']['RouteAccess'].'/sensores/updateList/'.$DataID['data']; ?>';
                    const Options = {
                        closeObject:'#PDloader',
                        callFNC:'initSensoresSortable',
                    };
                    //Se envian los datos al formulario
                    UpdateContentId(Div, URL, Options);
                    //Indico que esta cargado
                    SensoresLoad = 1;
                }
            }
            /************************************/
            function tabSensoresNew(ID) {
                //Cargo el loader
                $('#PDloader').show();
                //Ejecuto
                let Div       = '#modalContent-lg';
                let URL       = '<?php echo $BASE.'/'.$data['UserAccess']['RouteAccess'].'/sensores/new/'; ?>'+ID;
                const Options = {
                    showModal : '#viewModal-lg',
                    closeObject:'#PDloader',
                };
                //Se envian los datos al formulario
                UpdateContentId(Div, URL, Options);
            }
            /************************************/
            function tabSensoresView(uid) {
                //Cargo el loader
                $('#PDloader').show();
                //Ejecuto
                let Div       = '#modalContent-lg';
                let URL       = '<?php echo $BASE.'/'.$data['UserAccess']['RouteAccess'].'/sensores/view/'.$DataID['data']; ?>'+'?uid='+encodeURIComponent(uid);
                const Options = {
                    showModal : '#viewModal-lg',
                    closeObject:'#PDloader',
                };
                //Se envian los datos al formulario
                UpdateContentId(Div, URL, Options);
            }
            /************************************/
            function tabSensoresEdit(uid) {
                //Cargo el loader
                $('#PDloader').show();
                //Ejecuto
                let Div       = '#modalContent-lg';
                let URL       = '<?php echo $BASE.'/'.$data['UserAccess']['RouteAccess'].'/sensores/getID/'.$DataID['data']; ?>'+'?uid='+encodeURIComponent(uid);
                const Options = {
                    showModal : '#viewModal-lg',
                    closeObject:'#PDloader',
                };
                //Se envian los datos al formulario
                UpdateContentId(Div, URL, Options);
            }
            /************************************/
            function tabSensoresDel(uid, Dato) {
                Swal.fire({
                    title: "Borrar Dato",
                    text: "Esta a punto de eliminar el dato " + Dato + ", ¿Desea continuar?",
                    icon: "warning",
                    confirmButtonColor: "#81A1C1",
                    confirmButtonText: "<i class='bi bi-check-circle'></i> Si, borrar",
                    showCancelButton: true,
                    cancelButtonText: "<i class='bi bi-x-circle'></i> Cancelar",
                    cancelButtonColor: "#EA5757",
                    reverseButtons: true,
                }).then((result2) => {
                    if (result2.isConfirmed) {
                        //Cargo el loader
                        $('#PDloader').show();
                        //Ejecuto
                        let Metodo      = 'DELETE';
                        let Direccion   = '<?php echo $BASE.'/'.$data['UserAccess']['RouteAccess'].'/sensores'; ?>';
                        let Informacion = {"idMaquina": "<?php echo $DataID['data']; ?>", "uid": uid};
                        const Options     = {
                            UpdateDiv : [
                                {Div:'#tabSensoresDataTable', fromData:'<?php echo $BASE.'/'.$data['UserAccess']['RouteAccess'].'/sensores/updateList/'.$DataID['data']; ?>', callFNC:'initSensoresSortable'}
                            ],
                            showNoti:'Dato Borrado Correctamente',
                            closeObject:'#PDloader',
                        };
                        //Se envian los datos al formulario
                        SendDataForms(Metodo, Direccion, Informacion, Options);
                    }
                });
            }
            /************************************/
            // Se activa el arrastre de la tabla de sensores (KvSortable 1.5.1).
            // IMPORTANTE: esta version NO soporta el selector '> .clase' en 'draggable',
            // por eso se usa 'tr' (clase/etiqueta valida) y handle por clase.
            // Se re-inicializa tras cada recarga AJAX del listado (opcion callFNC).
            window.initSensoresSortable = function () {
                const tbody = document.getElementById('tabSensoresDataBody');
                const Lib   = window.KvSortable || window.Sortable;
                if (!tbody) {
                    return false;
                }
                if (!Lib) {
                    console.error('Sensores: no se encontro la libreria de arrastre (KvSortable).');
                    return false;
                }
                // Si la vista se recarga por AJAX, se destruye la instancia previa
                if (tbody._sortable && typeof tbody._sortable.destroy === 'function') {
                    try { tbody._sortable.destroy(); } catch (e) { /* se reintenta crear */ }
                }
                // KvSortable 1.5.1 usa expando 'KvSortable<timestamp>' (no '_sortable')
                for (const k in tbody) {
                    if (Object.prototype.hasOwnProperty.call(tbody, k)
                        && k.indexOf('KvSortable') === 0
                        && tbody[k] && typeof tbody[k].destroy === 'function') {
                        try { tbody[k].destroy(); } catch (e) { /* se reintenta crear */ }
                    }
                }
                new Lib(tbody, {
                    animation: 150,
                    forceFallback: true,
                    fallbackTolerance: 3,
                    fallbackOnBody: true,
                    handle: '.handle-sensor',
                    draggable: 'tr',
                    ghostClass: 'sensor-ghost',
                    chosenClass: 'sensor-chosen',
                    fallbackClass: 'sensor-dragging',
                    onStart: function (evt) {
                        document.documentElement.style.setProperty('--sensor-drag-width', evt.item.getBoundingClientRect().width + 'px');
                    },
                });
                return true;
            };
            /************************************/
            // Se persiste el orden actual de la tabla (data-uid en el orden del DOM)
            function guardarOrdenSensores() {
                // Se recolectan los uid en el orden visible
                const uids = [];
                $("#tabSensoresDataBody > tr").each(function () {
                    const uid = $(this).attr('data-uid');
                    if (uid) { uids.push(uid); }
                });
                // Sin sensores no hay nada que guardar
                if (uids.length === 0) { return; }
                // Si ya se está ejecutando, salimos
                if (ejecutandoForm.valor) return;
                // Cambio los valores
                ejecutandoForm.valor = true;
                // Cargo el loader
                $('#PDloader').show();
                const Options = {
                    showNoti: 'Orden de sensores guardado correctamente',
                    closeObject: '#PDloader',
                    changeValForm: ejecutandoForm,
                };
                // Se envian los datos al formulario
                SendDataForms('POST', '<?php echo $BASE.'/'.$data['UserAccess']['RouteAccess'].'/sensores/order'; ?>', {idMaquina: '<?php echo $DataID['data']; ?>', uids: uids}, Options);
            }
            /*********************************************************************/
            /*                              ALARMAS                              */
            /*********************************************************************/
            // Variables
            let AlarmasLoad = 0;
            /************************************/
            function tabAlarmasLoadList() {
                //Comparo
                if(AlarmasLoad===0){
                    //Cargo el loader
                    $('#PDloader').show();
                    //Ejecuto
                    let Div       = '#tabAlarmasDataTable';
                    let URL       = '<?php echo $BASE.'/'.$data['UserAccess']['RouteAccess'].'/alarmas/updateList/'.$DataID['data']; ?>';
                    const Options = {
                        closeObject:'#PDloader',
                    };
                    //Se envian los datos al formulario
                    UpdateContentId(Div, URL, Options);
                    //Indico que esta cargado
                    AlarmasLoad = 1;
                }
            }
            /************************************/
            function tabAlarmasNew(ID) {
                //Cargo el loader
                $('#PDloader').show();
                //Ejecuto
                let Div       = '#modalContent-xl';
                let URL       = '<?php echo $BASE.'/'.$data['UserAccess']['RouteAccess'].'/alarmas/new/'; ?>'+ID;
                const Options = {
                    showModal : '#viewModal-xl',
                    closeObject:'#PDloader',
                };
                //Se envian los datos al formulario
                UpdateContentId(Div, URL, Options);
            }
            /************************************/
            function tabAlarmasView(uid) {
                //Cargo el loader
                $('#PDloader').show();
                //Ejecuto
                let Div       = '#modalContent-lg';
                let URL       = '<?php echo $BASE.'/'.$data['UserAccess']['RouteAccess'].'/alarmas/view/'.$DataID['data']; ?>?uid='+encodeURIComponent(uid);
                const Options = {
                    showModal : '#viewModal-lg',
                    closeObject:'#PDloader',
                };
                //Se envian los datos al formulario
                UpdateContentId(Div, URL, Options);
            }
            /************************************/
            function tabAlarmasEdit(uid) {
                //Cargo el loader
                $('#PDloader').show();
                //Ejecuto
                let Div       = '#modalContent-lg';
                let URL       = '<?php echo $BASE.'/'.$data['UserAccess']['RouteAccess'].'/alarmas/getID/'.$DataID['data']; ?>?uid='+encodeURIComponent(uid);
                const Options = {
                    showModal : '#viewModal-lg',
                    closeObject:'#PDloader',
                };
                //Se envian los datos al formulario
                UpdateContentId(Div, URL, Options);
            }
            /************************************/
            function tabAlarmasDel(uid, Dato) {
                Swal.fire({
                    title: "Borrar Dato",
                    text: "Esta a punto de eliminar el dato " + Dato + ", ¿Desea continuar?",
                    icon: "warning",
                    confirmButtonColor: "#81A1C1",
                    confirmButtonText: "<i class='bi bi-check-circle'></i> Si, borrar",
                    showCancelButton: true,
                    cancelButtonText: "<i class='bi bi-x-circle'></i> Cancelar",
                    cancelButtonColor: "#EA5757",
                    reverseButtons: true,
                }).then((result2) => {
                    if (result2.isConfirmed) {
                        //Cargo el loader
                        $('#PDloader').show();
                        //Ejecuto
                        let Metodo      = 'DELETE';
                        let Direccion   = '<?php echo $BASE.'/'.$data['UserAccess']['RouteAccess'].'/alarmas'; ?>';
                        let Informacion = {"idMaquina": '<?php echo $DataID['data']; ?>', "uid": uid};
                        const Options     = {
                            UpdateDiv : [
                                {Div:'#tabAlarmasDataTable', fromData:'<?php echo $BASE.'/'.$data['UserAccess']['RouteAccess'].'/alarmas/updateList/'.$DataID['data']; ?>'}
                            ],
                            showNoti:'Dato Borrado Correctamente',
                            closeObject:'#PDloader',
                        };
                        //Se envian los datos al formulario
                        SendDataForms(Metodo, Direccion, Informacion, Options);
                    }
                });
            }
    <?php } ?>
    <?php } ?>
</script>
