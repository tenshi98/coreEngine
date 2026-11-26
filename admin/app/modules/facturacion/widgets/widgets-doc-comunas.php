<div class="col-xs-12 col-sm-12 col-md-12 col-lg-12 col-xl-12 col-xxl-12" data-aos="fade-up" data-aos-delay="300" data-aos-offset="200" data-aos-duration="300">
    <div class="card">
        <div class="card-body">
            <h5 class="card-title"><strong>Facturación por comuna</strong></h5>
            <div class="clearfix"></div>
            <div id="docComunasBox"></div>
        </div>
    </div>
</div>

<script>
    (function () {
        /************************************/
        // Carga de datos
        function docComunasCargar() {
            //Cargo el loader
            $('#PDloader').show();
            //Ejecuto
            let Div       = '#docComunasBox';
            let URL       = 'principal/docMercantilesComunas';
            const Options = {
                closeObject: '#PDloader',
            };
            //Se envian los datos
            UpdateContentId(Div, URL, Options);
        }
        /************************************/
        // ONLOAD
        $(document).ready(function () {
            docComunasCargar();
        });
    })();
</script>
