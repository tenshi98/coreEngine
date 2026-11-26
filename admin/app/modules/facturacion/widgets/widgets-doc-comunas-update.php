<?php
/** @var string $BASE */  // Variable global para datos de F3
/** @var array $data */   // Variable global para datos de F3
/** @var \F3 $f3 */       // Instancia global de Fat-Free Framework (opcional, si la usas)

?>
<?php
// Verifico si hay datos (sin permiso Data_FacturacionComunas vale '')
if(is_array($data['MainViewData']['Data_FacturacionComunas'])){
    $data['Fnc_WidgetsMaps']->leaFletMap_geo_choropleth([
        'nivel'   => 'comunas',
        'BASE'    => $BASE,
        'arrData' => $data['MainViewData']['Data_FacturacionComunas'],
        'titulo'  => 'Facturación por comuna',
        'altura'  => 380,
    ]);
    ?>
    <p class="text-muted mt-2 mb-0">Sin ubicación: <?php echo $data['Fnc_DataNumbers']->Valores($data['MainViewData']['Data_SinUbicacion'], 0); ?></p>
<?php } ?>
