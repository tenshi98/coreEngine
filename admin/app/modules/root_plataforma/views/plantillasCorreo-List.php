<?php
/** @var string $BASE */  // Variable global para datos de F3
/** @var array $data */   // Variable global para datos de F3
/** @var \F3 $f3 */       // Instancia global de Fat-Free Framework (opcional, si la usas)

// Contenedor de la lista de plantillas de correo del sistema (las del catálogo existen siempre: se personalizan o se restauran, no se crean ni se borran)
?>
<section class="section" data-aos="fade-up" data-aos-delay="300" data-aos-offset="200" data-aos-duration="500">
    <div class="row">
        <div class="col-xs-12 col-sm-12 col-md-12 col-lg-12 col-xl-12 col-xxl-12">
            <div class="card">
                <div class="card-body">
                    <h5 class="card-title text-center"><?php echo htmlspecialchars((string) $data['TableTitle'], ENT_QUOTES, 'UTF-8', false); ?></h5>
                    <p class="text-muted text-center">Plantillas de los correos que envía el sistema. Sin personalizar se usa el archivo base.</p>
                    <div class="clearfix"></div>
                    <div class="table-responsive" id="listTableData">
                        <?php require_once('plantillasCorreo-UpdateList.php'); ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<script>
    /*********************************************************************/
    /*                        OPCIONES DE LA TABLA                       */
    /*********************************************************************/
    // El identificador de la plantilla (nombre del catálogo, no cifrado) llega por data-* y se codifica para la URL
    /************************************/
    function listTableDataView(ID) {
        //Cargo el loader
        $('#PDloader').show();
        //Ejecuto
        let Div       = '#modalContent-xl';
        let URL       = '<?php echo $BASE.'/'.$data['RutaBase'].'/view/'; ?>'+encodeURIComponent(ID);
        const Options = {
            showModal : '#viewModal-xl',
            closeObject:'#PDloader',
        };
        //Se envian los datos al formulario
        UpdateContentId(Div, URL, Options);
    }
    /************************************/
    function listTableDataEdit(ID) {
        //Cargo el loader
        $('#PDloader').show();
        //Ejecuto
        let Div       = '#modalContent-xl';
        let URL       = '<?php echo $BASE.'/'.$data['RutaBase'].'/getID/'; ?>'+encodeURIComponent(ID);
        const Options = {
            showModal : '#viewModal-xl',
            closeObject:'#PDloader',
        };
        //Se envian los datos al formulario
        UpdateContentId(Div, URL, Options);
    }
    <?php if ((int) ($data['UserAccess']['LevelAccess'] ?? 0) >= 2) { ?>
    /************************************/
    function listTableDataRestaurar(ID, Titulo) {
        Swal.fire({
            title: '¿Restaurar el archivo base?',
            text: 'La plantilla "' + Titulo + '" volverá al archivo base. Se perderá la personalización actual.',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#3085d6',
            cancelButtonColor: '#d33',
            confirmButtonText: 'Sí, restaurar',
            cancelButtonText: 'Cancelar'
        }).then((result) => {
            if (result.isConfirmed) {
                //Cargo el loader
                $('#PDloader').show();
                //Ejecuto
                let Metodo      = 'POST';
                let Direccion   = '<?php echo $BASE.'/'.$data['RutaBase'].'/restaurar'; ?>';
                let Informacion = 'name=' + encodeURIComponent(ID);
                const Options   = {
                    UpdateDiv : [
                        {Div:'#listTableData', fromData:'<?php echo $BASE.'/'.$data['RutaBase'].'/updateList'; ?>', refreshTbl:'true'}
                    ],
                    showNoti:'Plantilla restaurada al archivo base',
                    closeObject:'#PDloader',
                };
                //Se envian los datos
                SendDataForms(Metodo, Direccion, Informacion, Options);
            }
        });
    }
    <?php } ?>
</script>
