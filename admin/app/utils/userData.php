<?php
/*******************************************************************************************************************/
/*                                            Pantalla de inicio                                                   */
/*******************************************************************************************************************/
$f3->route('GET /principal',                                      'main->principal');                                    // Pantalla principal
$f3->route('GET /principal/campanaResumen/@ano',                  'gestionCampanasWidgets->campanaResumen');             // Resumen Campañas
$f3->route('GET /principal/campanaCompSemanalResumen/@mes/@ano',  'gestionCampanasWidgets->campanaCompSemanalResumen');  // Resumen Semanal
$f3->route('GET /principal/campanaAnalisisContable/@ano',         'gestionCampanasWidgets->campanaAnalisisContable');    // Analisis Contable
$f3->route('GET /principal/campanaPartidaConfirmada',             'gestionCampanasWidgets->campanaPartidaConfirmada');   // Últimas partidas confirmadas
$f3->route('GET /principal/docMercantilesCompras',                'gestionDocumentosWidgets->pagosPendientesCompras');   // Pagos pendientes de documentos mercantiles (Compras)
$f3->route('GET /principal/docMercantilesVentas',                 'gestionDocumentosWidgets->pagosPendientesVentas');    // Pagos pendientes de documentos mercantiles (Ventas)
$f3->route('GET /principal/bodegaStock',                          'bodegasWidgets->stocksProductos');                    // Productos con bajo Stock en las bodegas
$f3->route('GET /principal/reservas',                             'reservasWidgets->reservasSolicitadas');               // Productos con bajo Stock en las bodegas
$f3->route('GET /principal/geografiaClientesRegion',                'geografiaWidgets->clientesPorRegion');             // Clientes por Región
$f3->route('GET /principal/campanaVentasRegion',                   'gestionCampanasWidgets->campanaVentasRegion');    // Ventas de Campañas por Región
$f3->route('GET /principal/docMercantilesComunas',                 'gestionDocumentosWidgets->facturacionComunas');   // Facturación por Comunas
$f3->route('GET /principal/asistenteIaUso',                         'asistenteIAWidgets->asistenteIaUso');             // Uso del asistente IA (30 días)
$f3->route('GET /principal/asistenteIaModelos',                     'asistenteIAWidgets->asistenteIaModelos');         // Modelos locales listos del asistente IA
$f3->route('GET /principal/asistenteActividad',                   'asistenteCorreosWidgets->actividad');             // Asistente: Actividad
$f3->route('GET /principal/asistenteCostosIA',                    'asistenteCorreosWidgets->costosIA');              // Asistente: Costos IA
$f3->route('GET /principal/asistenteInfra',                       'asistenteCorreosWidgets->infraestructura');       // Asistente: Infraestructura
$f3->route('GET /principal/asistentePorAutomatizacion',           'asistenteCorreosWidgets->porAutomatizacion');     // Asistente: Por automatizacion

// Rutas de Widgets Reserva Servicios
$f3->route('GET /principal/reservaServicios/solicitudesNuevas',     'reservaServiciosWidgets->solicitudesNuevas');     // Solicitudes Nuevas
$f3->route('GET /principal/reservaServicios/reservasConfirmadas',   'reservaServiciosWidgets->reservasConfirmadas');   // Reservas Confirmadas
$f3->route('GET /principal/reservaServicios/reservasSinTrabajador', 'reservaServiciosWidgets->reservasSinTrabajador'); // Reservas Sin Trabajador
$f3->route('GET /principal/reservaServicios/trabajosHoy',           'reservaServiciosWidgets->trabajosHoy');           // Trabajos Hoy
$f3->route('GET /principal/reservaServicios/trabajosEjecucion',     'reservaServiciosWidgets->trabajosEjecucion');     // Trabajos en Ejecucion
$f3->route('GET /principal/reservaServicios/pagosPendientes',       'reservaServiciosWidgets->pagosPendientes');       // Pagos Pendientes
$f3->route('GET /principal/reservaServicios/ventasDia',             'reservaServiciosWidgets->ventasDia');             // Ventas Dia
$f3->route('GET /principal/reservaServicios/ventasMes',             'reservaServiciosWidgets->ventasMes');             // Ventas Mes

// Rutas de Mi Usuario (compartidas con el modo de cambio de password forzado)
require_once __DIR__ . '/userMiUsuario.php';

/*******************************************************************************************************************/
/*                                             Rutas desde los permisos                                            */
/*******************************************************************************************************************/
$PermisosList = $f3->get('SESSION.arrPermisos');
// Recorro
foreach ($PermisosList as $permiso){
    //verifico si existe
    if(isset($permiso['Metodo'],$permiso['RutaWeb'],$permiso['RutaController'])&&$permiso['Metodo']!=''&&$permiso['RutaWeb']!=''&&$permiso['RutaController']!=''){
        //Se crea ruta
        $f3->route($permiso['Metodo'].' /'.$permiso['RutaWeb'], $permiso['RutaController']);
    }
}
