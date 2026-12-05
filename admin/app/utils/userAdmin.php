<?php
/*******************************************************************************************************************/
/*                    superadministradores                   */
/*******************************************************************************************************************/
if($f3->get('SESSION.DataInfo.UserType')==1){
    /*************************************************************/
    /*                       Componentes                         */
    /*************************************************************/
    /*******************************/
    //Componentes
    $f3->route('GET /Core/Componentes/acordeon',     'coreComponentes->acordeon');     //Acordeon
    $f3->route('GET /Core/Componentes/alertas',      'coreComponentes->alertas');      //Alertas
    $f3->route('GET /Core/Componentes/badges',       'coreComponentes->badges');       //Badges
    $f3->route('GET /Core/Componentes/breadcrumbs',  'coreComponentes->breadcrumbs');  //Breadcrumbs
    $f3->route('GET /Core/Componentes/buttons',      'coreComponentes->buttons');      //Buttons
    $f3->route('GET /Core/Componentes/cards',        'coreComponentes->cards');        //Cards
    $f3->route('GET /Core/Componentes/carousel',     'coreComponentes->carousel');     //Carousel
    $f3->route('GET /Core/Componentes/colors',       'coreComponentes->colors');       //Colors
    $f3->route('GET /Core/Componentes/icons',        'coreComponentes->icons');        //Icons
    $f3->route('GET /Core/Componentes/listgroup',    'coreComponentes->listgroup');    //Listgroup
    $f3->route('GET /Core/Componentes/modal',        'coreComponentes->modal');        //Modal
    $f3->route('GET /Core/Componentes/pagination',   'coreComponentes->pagination');   //Pagination
    $f3->route('GET /Core/Componentes/popovers',     'coreComponentes->popovers');     //Popovers
    $f3->route('GET /Core/Componentes/progress',     'coreComponentes->progress');     //Progress
    $f3->route('GET /Core/Componentes/ribbons',      'coreComponentes->ribbons');      //Ribbons
    $f3->route('GET /Core/Componentes/spinners',     'coreComponentes->spinners');     //Spinners
    $f3->route('GET /Core/Componentes/tabs',         'coreComponentes->tabs');         //Tabs
    $f3->route('GET /Core/Componentes/tooltips',     'coreComponentes->tooltips');     //Tooltips
    //Formularios
    $f3->route('GET /Core/Formularios/formularios', 'coreFormularios->Formularios');  //Formularios
    //Widgets
    $f3->route('GET /Core/Widgets/box',             'coreWidgets->box');               //box
    $f3->route('GET /Core/Widgets/timeLine',        'coreWidgets->timeLine');          //timeLine
    $f3->route('GET /Core/Widgets/dividers',        'coreWidgets->dividers');          //dividers
    $f3->route('GET /Core/Widgets/textDividers',    'coreWidgets->textDividers');      //textDividers
    $f3->route('GET /Core/Widgets/components',      'coreWidgets->components');        //Componentes
    $f3->route('GET /Core/Widgets/calendar',        'coreWidgets->calendar');          //Calendario
    $f3->route('GET /Core/Widgets/treeview',        'coreWidgets->treeview');          //Treeview
    $f3->route('GET /Core/Widgets/codeVisor',       'coreWidgets->codeVisor');         //codeVisor
    $f3->route('GET /Core/Widgets/meteo',           'coreWidgets->meteo');             //Widget meteorologico
    $f3->route('GET /Core/Widgets/feed',            'coreWidgets->feed');              //Feed de noticias
    $f3->route('GET /Core/Widgets/radio',           'coreWidgets->radio');             //Widget radio
    $f3->route('GET /Core/Widgets/fileExplorer',    'coreWidgets->fileExplorer');      //Widget fileExplorer
    $f3->route('GET /Core/Widgets/viewsComponents', 'coreWidgets->viewsComponents');   //Widget de componentes para las vistas
    //Tablas
    $f3->route('GET /Core/Tablas/normal',     'coreTablas->normal');        //Tablas Normales
    $f3->route('GET /Core/Tablas/dataTables', 'coreTablas->dataTables');    //Tablas dataTables
    //Mapas
    $f3->route('GET /Core/Mapas/googleMaps',     'coreMaps->googleMaps');     //Google Maps
    $f3->route('GET /Core/Mapas/leafletMaps',    'coreMaps->leafletMaps');    //Leaflet Maps
    $f3->route('GET /Core/Mapas/leafletChile',   'coreMaps->leafletChile');   //Leaflet Chile
    //Gráficos
    $f3->route('GET /Core/Graficos/apexcharts',  'coreGraficos->apexcharts');    //Apexcharts
    $f3->route('GET /Core/Graficos/chartjs',     'coreGraficos->chartjs');       //Chartjs
    $f3->route('GET /Core/Graficos/echarts',     'coreGraficos->echarts');       //Echarts
    //Páginas
    $f3->route('GET /Core/Paginas/error404',     'corePaginas->error404');       //Error 404
    $f3->route('GET /Core/Paginas/error5xx',     'corePaginas->error5xx');       //Error 5xx


    /*******************************/
    //Pruebas
    $f3->route('GET  /Core/testeos/controladores',            'testeos->controladores');  //Pruebas al controlador base
    $f3->route('GET  /Core/testeos/funciones',                'testeos->funciones');      //Pruebas a las funciones
    //Envios de datos
    $f3->route('GET /Core/testeos/send_Mail',                'testeos->Mail');                     //Envio de correo de prueba (motor a elegir)
    $f3->route('GET /Core/testeos/send_Whatsapp',            'testeos->Whatsapp');                 //Envio de mensaje por Whatsapp

    $f3->route('POST /Core/testeos/send_Mail',        'testeos->send_Mail');          //Envio de correo de prueba (motor a elegir)
    $f3->route('POST /Core/testeos/send_Whatsapp',    'testeos->send_Whatsapp');      //Envio de mensaje por Whatsapp

    /*************************************************************/
    /*                       Crud Normal                         */
    /*************************************************************/
    //Vistas
    $f3->route('GET /Core/pruebas/crudNormal/listAll', 'crudNormal->listAll');        // Listar Toda la Información
    //Fragments
    $f3->route('POST /Core/pruebas/crudNormal/search',     'crudNormal->UpdateList');  //Filtrar datos
    $f3->route('GET  /Core/pruebas/crudNormal/updateList', 'crudNormal->UpdateList');  //Actualizar Lista
    $f3->route('GET  /Core/pruebas/crudNormal/view/@id',   'crudNormal->View');        //Mostrar Detallado
    $f3->route('GET  /Core/pruebas/crudNormal/getID/@id',  'crudNormal->GetID');       //Mostrar información
    //Acciones
    $f3->route('POST   /Core/pruebas/crudNormal',        'crudNormal->Insert');  //Crear
    $f3->route('POST   /Core/pruebas/crudNormal/update', 'crudNormal->Update');  //Editar por post (modificar y subir archivos)
    $f3->route('DELETE /Core/pruebas/crudNormal',        'crudNormal->Delete');  //Borrar dato y archivos
    /*************************************************************/
    /*                       Crud Resumen                         */
    /*************************************************************/
    //Vistas
    $f3->route('GET /Core/pruebas/crudResumen/listAll', 'crudResumen->listAll');        // Listar Toda la Información
    //Fragments
    $f3->route('POST /Core/pruebas/crudResumen/search',             'crudResumen->UpdateList');     //Filtrar datos
    $f3->route('GET  /Core/pruebas/crudResumen/updateList',         'crudResumen->UpdateList');     //Actualizar Lista
    $f3->route('GET  /Core/pruebas/crudResumen/view/@id',           'crudResumen->View');           //Mostrar Detallado
    $f3->route('GET  /Core/pruebas/crudResumen/resumen/@id',        'crudResumen->Resumen');        //Mostrar información
    $f3->route('GET  /Core/pruebas/crudResumen/resumenUpdate/@id',  'crudResumen->ResumenUpdate');  //Mostrar Detallado
    //Acciones
    $f3->route('POST   /Core/pruebas/crudResumen',          'crudResumen->Insert');    //Crear
    $f3->route('POST   /Core/pruebas/crudResumen/update',   'crudResumen->Update');    // Editar por post (modificar y subir archivos)
    $f3->route('PUT    /Core/pruebas/crudResumen/delFiles', 'crudResumen->DelFiles');  //Permite eliminar archivos
    $f3->route('DELETE /Core/pruebas/crudResumen',          'crudResumen->Delete');    // Borrar dato y archivos
    //Observaciones - Fragments
    $f3->route('GET /Core/pruebas/crudResumen/observaciones/new/@id',        'crudResumenObservaciones->New');         //Mostrar modal nuevo
    $f3->route('GET /Core/pruebas/crudResumen/observaciones/updateList/@id', 'crudResumenObservaciones->UpdateList');  //Actualizar Lista
    $f3->route('GET /Core/pruebas/crudResumen/observaciones/view/@id',       'crudResumenObservaciones->View');        //Mostrar Detallado
    $f3->route('GET /Core/pruebas/crudResumen/observaciones/getID/@id',      'crudResumenObservaciones->GetID');       //Mostrar información
    //Observaciones - Acciones
    $f3->route('POST   /Core/pruebas/crudResumen/observaciones',        'crudResumenObservaciones->Insert');  //Crear
    $f3->route('POST   /Core/pruebas/crudResumen/observaciones/update', 'crudResumenObservaciones->Update');  //Editar por post (modificar y subir archivos)
    $f3->route('DELETE /Core/pruebas/crudResumen/observaciones',        'crudResumenObservaciones->Delete');  //Borrar dato y archivos
    /*************************************************************/
    /*                       INFORMES                         */
    /*************************************************************/
    //Vistas
    $f3->route('GET /Core/pruebas/crudInforme/listAll', 'crudInforme->listAll');        // Listar Toda la Información
    //Fragments
    $f3->route('POST /Core/pruebas/crudInforme/search',   'crudInforme->UpdateList');     //Filtrar datos
    $f3->route('GET  /Core/pruebas/crudInforme/view/@id', 'crudInforme->View');           //Mostrar Detallado

    /*************************************************************/
    /*               Categoria de los Permisos                   */
    /*************************************************************/
    //Vistas
    $f3->route('GET /Core/permisos/categorias/listAll', 'permisosCategorias->listAll');        // Listar Toda la Información
    //Fragments
    $f3->route('POST /Core/permisos/categorias/search',     'permisosCategorias->UpdateList');  //Filtrar datos
    $f3->route('GET  /Core/permisos/categorias/updateList', 'permisosCategorias->UpdateList');  //Actualizar Lista
    $f3->route('GET  /Core/permisos/categorias/view/@id',   'permisosCategorias->View');        //Mostrar Detallado
    $f3->route('GET  /Core/permisos/categorias/getID/@id',  'permisosCategorias->GetID');       //Mostrar información
    //Acciones
    $f3->route('POST   /Core/permisos/categorias',        'permisosCategorias->Insert');  //Crear
    $f3->route('POST   /Core/permisos/categorias/update', 'permisosCategorias->Update');  //Editar por post (modificar y subir archivos)
    $f3->route('DELETE /Core/permisos/categorias',        'permisosCategorias->Delete');  //Borrar dato y archivos
    /*************************************************************/
    /*                         Permisos                          */
    /*************************************************************/
    //Vistas
    $f3->route('GET /Core/permisos/listado/listAll', 'permisosListado->listAll');        // Listar Toda la Información
    //Fragments
    $f3->route('POST /Core/permisos/listado/search',            'permisosListado->UpdateList');     //Filtrar datos
    $f3->route('GET  /Core/permisos/listado/updateList',        'permisosListado->UpdateList');     //Actualizar Lista
    $f3->route('GET  /Core/permisos/listado/viewAll',           'permisosListado->ViewAll');        //Mostrar todas las rutas
    $f3->route('GET  /Core/permisos/listado/view/@id',          'permisosListado->View');           //Mostrar Detallado
    $f3->route('GET  /Core/permisos/listado/resumen/@id',       'permisosListado->Resumen');        //Mostrar información
    $f3->route('GET  /Core/permisos/listado/resumenUpdate/@id', 'permisosListado->ResumenUpdate');  //Mostrar Detallado
    //Acciones
    $f3->route('POST   /Core/permisos/listado',         'permisosListado->Insert');  //Crear
    $f3->route('POST   /Core/permisos/listado/update',  'permisosListado->Update');  //Editar por post (modificar y subir archivos)
    $f3->route('DELETE /Core/permisos/listado',         'permisosListado->Delete');  //Borrar dato y archivos
    //Rutas - Fragments
    $f3->route('GET /Core/permisos/listado/rutas/updateList/@id', 'permisosListadoRutas->UpdateList');  //Actualizar Lista
    $f3->route('GET /Core/permisos/listado/rutas/view/@id',       'permisosListadoRutas->View');        //Mostrar Detallado
    $f3->route('GET /Core/permisos/listado/rutas/getID/@id',      'permisosListadoRutas->GetID');       //Mostrar información
    //Rutas - Acciones
    $f3->route('POST   /Core/permisos/listado/rutas',        'permisosListadoRutas->Insert');  //Crear
    $f3->route('POST   /Core/permisos/listado/rutas/update', 'permisosListadoRutas->Update');  //Editar por post (modificar y subir archivos)
    $f3->route('DELETE /Core/permisos/listado/rutas',        'permisosListadoRutas->Delete');  //Borrar dato y archivos
    /*************************************************************/
    /*                   Administracion de usuarios              */
    /*************************************************************/
    //Vistas
    $f3->route('GET /Core/administracion/usuarios/listAll', 'usuarios->listAll');        // Listar Toda la Información
    //Fragments
    $f3->route('POST /Core/administracion/usuarios/search',            'usuarios->UpdateList');     //Filtrar datos
    $f3->route('GET  /Core/administracion/usuarios/updateList',        'usuarios->UpdateList');     //Actualizar Lista
    $f3->route('GET  /Core/administracion/usuarios/view/@id',          'usuarios->View');           //Mostrar Detallado
    $f3->route('GET  /Core/administracion/usuarios/resumen/@id',       'usuarios->Resumen');        //Mostrar información
    $f3->route('GET  /Core/administracion/usuarios/resumenUpdate/@id', 'usuarios->ResumenUpdate');  //Mostrar Detallado
    //Acciones
    $f3->route('POST   /Core/administracion/usuarios',          'usuarios->Insert');   //Crear
    $f3->route('POST   /Core/administracion/usuarios/update',   'usuarios->Update');   //Editar por post (modificar y subir archivos)
    $f3->route('PUT    /Core/administracion/usuarios/delFiles', 'usuarios->DelFiles'); //Permite eliminar archivos
    $f3->route('DELETE /Core/administracion/usuarios',          'usuarios->Delete');   //Borrar dato y archivos
    //Observaciones - Fragments
    $f3->route('GET /Core/administracion/usuarios/observaciones/updateList/@id', 'usuariosObservaciones->UpdateList');  //Actualizar Lista
    $f3->route('GET /Core/administracion/usuarios/observaciones/view/@id',       'usuariosObservaciones->View');        //Mostrar Detallado
    $f3->route('GET /Core/administracion/usuarios/observaciones/getID/@id',      'usuariosObservaciones->GetID');       //Mostrar información
    //Observaciones - Acciones
    $f3->route('POST   /Core/administracion/usuarios/observaciones',        'usuariosObservaciones->Insert');   //Crear
    $f3->route('POST   /Core/administracion/usuarios/observaciones/update', 'usuariosObservaciones->Update');   //Editar por post (modificar y subir archivos)
    $f3->route('DELETE /Core/administracion/usuarios/observaciones',        'usuariosObservaciones->Delete');   //Borrar dato y archivos
    /*************************************************************/
    /*                      Bloqueos de usuarios                 */
    /*************************************************************/
    //Vistas
    $f3->route('GET /Core/administracion/bloqueo-usuarios/listAll', 'usuariosBloqueados->listAll');        // Listar Toda la Información
    //Fragments
    $f3->route('GET /Core/administracion/bloqueo-usuarios/updateList', 'usuariosBloqueados->UpdateList');  //Actualizar Lista
    //Acciones
    $f3->route('DELETE /Core/administracion/bloqueo-usuarios', 'usuariosBloqueados->Delete');              // Borrar dato y archivos
    /*************************************************************/
    /*                    Opciones del Sistema                   */
    /*************************************************************/
    //Vistas
    $f3->route('GET /Core/plataforma/configuracion/resumen', 'sistemaOpciones->Resumen');              //Mostrar información
    //Fragments
    $f3->route('GET /Core/plataforma/configuracion/resumenUpdate', 'sistemaOpciones->ResumenUpdate');  //Mostrar Detallado
    //Acciones
    $f3->route('POST /Core/plataforma/configuracion/update',   'sistemaOpciones->Update');    // Editar por post (modificar y subir archivos)
    $f3->route('PUT  /Core/plataforma/configuracion/delFiles', 'sistemaOpciones->DelFiles');  //Permite eliminar archivos
    /*************************************************************/
    /*                 Plantillas de Correo (Core)               */
    /*************************************************************/
    //Vistas
    $f3->route('GET /Core/plataforma/plantillasCorreo/listAll',        'plantillasCorreo->listAll');       // Listar plantillas
    $f3->route('GET /Core/plataforma/plantillasCorreo/view/@nombre',   'plantillasCorreo->View');          // Ver plantilla
    $f3->route('GET /Core/plataforma/plantillasCorreo/getID/@nombre',  'plantillasCorreo->GetID');         // Formulario de edicion
    //Fragments
    $f3->route('GET /Core/plataforma/plantillasCorreo/updateList',     'plantillasCorreo->UpdateList');    // Actualizar lista
    //Acciones
    $f3->route('POST /Core/plataforma/plantillasCorreo/update',        'plantillasCorreo->Update');        // Editar por post
    $f3->route('POST /Core/plataforma/plantillasCorreo/previsualizar', 'plantillasCorreo->Previsualizar'); // Previsualizar sin guardar
    $f3->route('POST /Core/plataforma/plantillasCorreo/restaurar',     'plantillasCorreo->Restaurar');     // Volver al archivo base
    /*************************************************************/
    /*                  Instalacion de Modulos                   */
    /*************************************************************/
    //Vistas
    $f3->route('GET /Core/plataforma/instalacion/resumen',                     'sistemaInstalacion->Resumen');           // Listar modulos disponibles
    $f3->route('GET /Core/plataforma/instalacion/resumenUpdate',               'sistemaInstalacion->resumenUpdate');     //Actualizar vista
    $f3->route('GET /Core/plataforma/instalacion/checkModuleData/@Controller', 'sistemaInstalacion->checkModuleData');   //Revisar las rutas deL instalador contra la BD
    $f3->route('GET /Core/plataforma/instalacion/checkModuleBBDD/@Controller', 'sistemaInstalacion->checkModuleBBDD');   //Revisar las rutas de la BD contra el instalador
    $f3->route('PUT /Core/plataforma/instalacion/installModule',               'sistemaInstalacion->installModule');     //Instalacion de modulos
    $f3->route('PUT /Core/plataforma/instalacion/updateModule', 'sistemaInstalacion->updateModule'); //Actualizacion de modulos
    $f3->route('PUT /Core/plataforma/instalacion/uninstallModule',             'sistemaInstalacion->uninstallModule');   //Desinstalacion de modulos
    $f3->route('GET /Core/plataforma/rutas/listado',                           'sistemaRutas->Resumen');                 // Listar las rutas disponibles
    /*************************************************************/
    /*                   Sistema de Testeos                      */
    /*************************************************************/
    //Vistas
    $f3->route('GET /Core/plataforma/testeos/resumen',                         'sistemaTesteos->Resumen');               // Listar pruebas de los modulos instalados
    //Acciones
    $f3->route('POST /Core/plataforma/testeos/executeTest',                    'sistemaTesteos->executeTest');           // Ejecucion individual de una prueba
    $f3->route('POST /Core/plataforma/testeos/executeAllTests',                'sistemaTesteos->executeAllTests');       // Ejecucion de todas las pruebas de un modulo


}
