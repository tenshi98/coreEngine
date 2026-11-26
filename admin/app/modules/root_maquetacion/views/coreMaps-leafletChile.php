<?php
/** @var string $BASE */  // Variable global para datos de F3
/** @var array $data */   // Variable global para datos de F3
/** @var \F3 $f3 */       // Instancia global de Fat-Free Framework (opcional, si la usas)

?>
<h5 class="box-title text-color-red-dark">
    Leaflet Chile (regiones y comunas)
</h5>

<section class="section">
    <div class="row">

        <div class="col-lg-6">
            <div class="card mb-4">
                <div class="card-header">
                    Coropleta de regiones
                </div>
                <div class="card-body">
                    <?php
                    //Datos de ejemplo por CUT de region (01..16)
                    $arrDataRegiones = [
                        '01' => 12, '02' => 25, '03' => 8,  '04' => 18, '05' => 60, '06' => 30, '07' => 35, '08' => 55,
                        '09' => 28, '10' => 22, '11' => 3,  '12' => 5,  '13' => 100,'14' => 9,  '15' => 6,  '16' => 14,
                    ];
                    $Options = [
                        'BASE'    => $BASE,               //Ruta base del sistema
                        'ID_Map'  => 'mapChileRegiones',  //ID del div donde se dibuja el mapa
                        'nivel'   => 'regiones',          //Nivel geografico
                        'arrData' => $arrDataRegiones,    //Valores por CUT
                        'titulo'  => 'Casos por region',  //Titulo de la leyenda
                        'unidad'  => 'casos',             //Unidad del tooltip
                        'onClick' => 'demoClickRegion',   //Funcion JS al hacer clic
                    ];
                    $data['Fnc_WidgetsMaps']->leaFletMap_geo_choropleth($Options);
                    ?>
                    <p class="mt-2 mb-0" id="demoClickRegionInfo">Haz clic en una region.</p>
                </div>
            </div>
        </div>

        <div class="col-lg-6">
            <div class="card mb-4">
                <div class="card-header">
                    Coropleta de comunas (Region Metropolitana)
                </div>
                <div class="card-body">
                    <?php
                    //Datos de ejemplo por CUT de comuna (5 comunas de la region 13)
                    $arrDataComunas = [
                        '13101' => 90,  //Santiago
                        '13114' => 70,  //Las Condes
                        '13123' => 55,  //Providencia
                        '13201' => 40,  //Puente Alto
                        '13119' => 20,  //Maipu
                    ];
                    $Options = [
                        'BASE'         => $BASE,               //Ruta base del sistema
                        'ID_Map'       => 'mapChileComunas',   //ID del div donde se dibuja el mapa
                        'nivel'        => 'comunas',           //Nivel geografico
                        'filtroRegion' => '13',                //Solo comunas de la region 13
                        'arrData'      => $arrDataComunas,     //Valores por CUT
                        'titulo'       => 'Casos por comuna',  //Titulo de la leyenda
                        'unidad'       => 'casos',             //Unidad del tooltip
                    ];
                    $data['Fnc_WidgetsMaps']->leaFletMap_geo_choropleth($Options);
                    ?>
                </div>
            </div>
        </div>

        <div class="col-lg-12">
            <div class="card mb-4">
                <div class="card-header">
                    Selector por clic (picker): escribe el CUT y selecciona region y comuna
                </div>
                <div class="card-body">
                    <?php
                    //Datos de ejemplo para los selects (ID / Nombre)
                    $arrCiudadDemo = [
                        ['ID' => 5,  'Nombre' => 'Region de Valparaiso'],
                        ['ID' => 13, 'Nombre' => 'Region Metropolitana de Santiago'],
                    ];
                    $arrComunaDemo = [
                        ['ID' => 5101,  'Nombre' => 'Valparaiso'],
                        ['ID' => 13101, 'Nombre' => 'Santiago'],
                        ['ID' => 13114, 'Nombre' => 'Las Condes'],
                    ];
                    //Mapa CUT => [cut, idCiudad, idComuna] (3 filas de ejemplo)
                    $arrCutMap = [
                        ['05101', 5,  5101],
                        ['13101', 13, 13101],
                        ['13114', 13, 13114],
                    ];

                    //Campos del formulario
                    $data['Fnc_FormInputs']->formInput(['FormType' => 1, 'FormAling' => 2, 'FormCol' => 12, 'PlaceholderIcon' => 'bi bi-geo-alt', 'Placeholder' => 'CUT', 'Name' => 'demoCut', 'Id' => 'demoCut', 'Required' => 1]);
                    $data['Fnc_FormInputs']->formSelect(['FormAling' => 2, 'FormCol' => 12, 'PlaceholderIcon' => 'bi bi-geo-alt', 'Placeholder' => 'Region', 'Name' => 'demoCiudad', 'Id' => 'demoCiudad', 'Value' => '', 'Required' => 1, 'arrData' => $arrCiudadDemo]);
                    $data['Fnc_FormInputs']->formSelect(['FormAling' => 2, 'FormCol' => 12, 'PlaceholderIcon' => 'bi bi-geo-alt', 'Placeholder' => 'Comuna', 'Name' => 'demoComuna', 'Id' => 'demoComuna', 'Value' => '', 'Required' => 1, 'arrData' => $arrComunaDemo]);

                    $Options = [
                        'BASE'         => $BASE,              //Ruta base del sistema
                        'ID_Map'       => 'mapChilePicker',   //ID del div donde se dibuja el mapa
                        'nivel'        => 'comunas',          //Nivel geografico
                        'inputCut'     => 'demoCut',          //Id del input donde se escribe el CUT
                        'selectCiudad' => 'demoCiudad',       //Id del select de region
                        'selectComuna' => 'demoComuna',       //Id del select de comuna
                        'arrCutMap'    => $arrCutMap,         //Equivalencia CUT => ids de los selects
                    ];
                    $data['Fnc_WidgetsMaps']->leaFletMap_geo_picker($Options);
                    ?>
                </div>
            </div>
        </div>

    </div>
</section>

<script>
    // Muestra el nombre de la region clicada (textContent: sin HTML)
    function demoClickRegion(cut, nombre, valor) {
        document.getElementById('demoClickRegionInfo').textContent = 'Region ' + cut + ': ' + nombre + ' (valor: ' + valor + ')';
    }
</script>
