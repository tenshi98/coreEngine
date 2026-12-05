<?php
/** @var string $BASE */  // Variable global para datos de F3
/** @var array $data */   // Variable global para datos de F3
/** @var \F3 $f3 */       // Instancia global de Fat-Free Framework (opcional, si la usas)

?>

<div class="row">
    <div class="col-xs-12 col-sm-12 col-md-5 col-lg-4 col-xl-3 col-xxl-2">
        <?php
        $UserIMG  = !empty($data['rowData']['Sistema_IMGLogo'])
                    ? $data['UserData']['MainPathUrl'].$data['rowData']['Sistema_IMGLogo']
                    : $BASE.'/img/picture-img.jpg';
        ?>
        <img src="<?php echo $UserIMG; ?>" alt="Profile" class="square-rounded-2 square-border-3 w-100 mb-2">

        <?php if(isset($data['rowData']['Latitud'], $data['rowData']['Longitud'])&&$data['rowData']['Latitud']!='0'&&$data['rowData']['Longitud']!='0'){
            echo '<div class="square-rounded-2 square-border-3 w-100">';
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
                        // Variable para los marcadores
                        $arrMarkers = [
                            [
                                $data['rowData']['Latitud'],
                                $data['rowData']['Longitud'],
                                'A',
                                '#81a1c1',
                                "<i class='bi bi-cursor-fill text-primary'></i>",
                                '<b>Direccion</b><br>'.$data['rowData']['Sistema_Direccion']
                            ],
                        ];
                        //se imprime input
                        $Options = [
                            'Latitud'      => $data['rowData']['Latitud'],   //Latitud de la ubicacion
                            'Longitud'     => $data['rowData']['Longitud'],  //Longitud de la ubicacion
                            'ID_Map'       => 'map_1',                       //ID del div donde se dibuja el html
                            'Zoom'         => 14,                            //Zoom del mapa
                            'attribution'  => '&copy; Ubicacion',            //Pie de pagina del mapa
                            'arrMarkers'   => $arrMarkers,                   //array con los marcadores
                            'defaultLayer' => 'Esri_WorldTopoMap',           //Layer a mostrar en la carga
                            'ConfMode'     => 3,                             //Modo del mapa
                        ];
                        echo $data['Fnc_WidgetsMaps']->leaFletMap_from_gps($Options);
                        break;
                }
            echo '</div>';
        } ?>
    </div>
    <div class="col-xs-12 col-sm-12 col-md-7 col-lg-8 col-xl-9 col-xxl-10">
        <?php
        /**********************************************************/
        $Theme_color = 'summary-theme-color-2';
        $arrData_1   = [];
        $arrData_1[] = ['Theme_color' => $Theme_color, 'Icon' => 'bi bi-card-text',    'Icon_color' => 10,'Title' => 'Nombre',     'Text' => $data['rowData']['Sistema_Nombre']];
        $arrData_1[] = ['Theme_color' => $Theme_color, 'Icon' => 'bi bi-envelope',     'Icon_color' => 10,'Title' => 'Email',      'Text' => $data['rowData']['Sistema_Email'], 'Text_color' => 26, 'Text_copy' => $data['rowData']['Sistema_Email']];
        $arrData_1[] = ['Theme_color' => $Theme_color, 'Icon' => 'bi bi-person-vcard', 'Icon_color' => 10,'Title' => 'Rut',        'Text' => $data['rowData']['Sistema_Rut']];
        $arrData_1[] = ['Theme_color' => $Theme_color, 'Icon' => 'bi bi-geo-alt',      'Icon_color' => 10,'Title' => 'Ciudad',     'Text' => $data['rowData']['Ciudad']];
        $arrData_1[] = ['Theme_color' => $Theme_color, 'Icon' => 'bi bi-geo-alt',      'Icon_color' => 10,'Title' => 'Comuna',     'Text' => $data['rowData']['Comuna']];
        $arrData_1[] = ['Theme_color' => $Theme_color, 'Icon' => 'bi bi-geo-fill',     'Icon_color' => 10,'Title' => 'Direccion',  'Text' => $data['rowData']['Sistema_Direccion']];
        $arrData_1[] = ['Theme_color' => $Theme_color, 'Icon' => 'bi bi-palette',      'Icon_color' => 10,'Title' => 'Tema',       'Text' => $data['rowData']['Tema']];
        //Se condiciona el uso de Whatsapp
        if($data['UserData']["sistemaUsoWhatsapp"] === 2){
            $arrData_1[] = ['Theme_color' => $Theme_color, 'Icon' => 'bi bi-phone', 'Icon_color' => 10,'Title' => 'Fono Noti Whatsapp',  'Text' => $data['rowData']['Sistema_NotiWhatsapp'], 'Text_color' => 26, 'Text_copy' => $data['rowData']['Sistema_NotiWhatsapp']];
        }
        /**********************************************************/
        $arrData_2 = [
            ['Theme_color' => $Theme_color, 'Icon' => 'bi bi-person',    'Icon_color' => 10,'Title' => 'Contacto Nombre', 'Text' => $data['rowData']['Contacto_Nombre']],
            ['Theme_color' => $Theme_color, 'Icon' => 'bi bi-telephone', 'Icon_color' => 10,'Title' => 'Contacto Fono1',  'Text' => $data['rowData']['Contacto_Fono1'], 'Text_color' => 26, 'Text_copy' => $data['rowData']['Contacto_Fono1']],
            ['Theme_color' => $Theme_color, 'Icon' => 'bi bi-telephone', 'Icon_color' => 10,'Title' => 'Contacto Fono2',  'Text' => $data['rowData']['Contacto_Fono2'], 'Text_color' => 26, 'Text_copy' => $data['rowData']['Contacto_Fono2']],
            ['Theme_color' => $Theme_color, 'Icon' => 'bi bi-printer',   'Icon_color' => 10,'Title' => 'Contacto Fax',    'Text' => $data['rowData']['Contacto_Fax']],
            ['Theme_color' => $Theme_color, 'Icon' => 'bi bi-envelope',  'Icon_color' => 10,'Title' => 'Contacto Email',  'Text' => $data['rowData']['Contacto_Email'], 'Text_color' => 26, 'Text_copy' => $data['rowData']['Contacto_Email']],
            ['Theme_color' => $Theme_color, 'Icon' => 'bi bi-globe',     'Icon_color' => 10,'Title' => 'Contacto Web',    'Text' => $data['rowData']['Contacto_Web']],
        ];
        /**********************************************************/
        $arrData_3 = [
            ['Theme_color' => $Theme_color, 'Icon' => 'bi bi-person',       'Icon_color' => 10,'Title' => 'Representante Nombre',  'Text' => $data['rowData']['RepresentanteNombre']],
            ['Theme_color' => $Theme_color, 'Icon' => 'bi bi-person-vcard', 'Icon_color' => 10,'Title' => 'Representante Rut',     'Text' => $data['rowData']['RepresentanteRut']],
            ['Theme_color' => $Theme_color, 'Icon' => 'bi bi-telephone',    'Icon_color' => 10,'Title' => 'Representante Fono',    'Text' => $data['rowData']['RepresentanteFono'], 'Text_color' => 26, 'Text_copy' => $data['rowData']['RepresentanteFono']],
            ['Theme_color' => $Theme_color, 'Icon' => 'bi bi-envelope',     'Icon_color' => 10,'Title' => 'Representante Email',   'Text' => $data['rowData']['RepresentanteEmail'], 'Text_color' => 26, 'Text_copy' => $data['rowData']['RepresentanteEmail']],
        ];
        /**********************************************************/
        $arrData_4   = [];
        //Se condiciona el motor de mapas
        switch ($data['UserData']["Config_motorMap"]) {
            case 1:$arrData_4[] = ['Theme_color' => $Theme_color, 'Icon' => 'bi bi-key', 'Icon_color' => 10, 'Title' => 'Config API GoogleMaps', 'Text' => $data['rowData']['Config_API_GoogleMaps']];break;
        }
        //Se condiciona el uso de Whatsapp
        if($data['UserData']["sistemaUsoWhatsapp"] === 2){
            $arrData_4[] = ['Theme_color' => $Theme_color, 'Icon' => 'bi bi-key',  'Icon_color' => 10,'Title' => 'Config Whatsapp Token',        'Text' => $data['rowData']['Config_WhatsappToken']];
            $arrData_4[] = ['Theme_color' => $Theme_color, 'Icon' => 'bi bi-gear', 'Icon_color' => 10,'Title' => 'Config Whatsapp Instance Id',  'Text' => $data['rowData']['Config_WhatsappInstanceId']];
        }
        /**********************************************************/
        $arrData_5   = [];
        //Se condiciona el uso de IA
        if($data['UserData']["Config_IA_Uso"] === 2){
            $arrData_5[] = ['Theme_color' => $Theme_color, 'Icon' => 'bi bi-robot',          'Icon_color' => 10,'Title' => 'Provider',             'Text' => $data['rowData']['IAProvider']];
            $arrData_5[] = ['Theme_color' => $Theme_color, 'Icon' => 'bi bi-key',            'Icon_color' => 10,'Title' => 'API Key',              'Text' => $data['rowData']['Config_IA_ApiKey']];
            $arrData_5[] = ['Theme_color' => $Theme_color, 'Icon' => 'bi bi-cpu',            'Icon_color' => 10,'Title' => 'API Model',            'Text' => $data['rowData']['Config_IA_Model']];
            $arrData_5[] = ['Theme_color' => $Theme_color, 'Icon' => 'bi bi-link-45deg',     'Icon_color' => 10,'Title' => 'API Base URL',         'Text' => $data['rowData']['Config_IA_Base_URL']];
            $arrData_5[] = ['Theme_color' => $Theme_color, 'Icon' => 'bi bi-robot',          'Icon_color' => 10,'Title' => 'Nombre IA',            'Text' => $data['rowData']['Config_IA_Name']];
            $arrData_5[] = ['Theme_color' => $Theme_color, 'Icon' => 'bi bi-sliders',        'Icon_color' => 10,'Title' => 'Tono IA',              'Text' => $data['rowData']['Config_IA_Tone']];
            $arrData_5[] = ['Theme_color' => $Theme_color, 'Icon' => 'bi bi-database-check', 'Icon_color' => 10,'Title' => 'Uso Memoria Cache IA', 'Text' => activo($data['rowData']['Config_IA_UsoCache'])];
        }

        /**********************************************************/
        // Copiloto del Asistente IA (configuracion propia; la clave se muestra enmascarada)
        $arrData_AIA = [['Theme_color' => $Theme_color, 'Icon' => 'bi bi-robot', 'Icon_color' => 10,'Title' => 'Asistente IA - Uso', 'Text' => activo($data['rowData']['AsistenteIA_Uso'])]];
        if(($data['rowData']['AsistenteIA_Uso'] ?? 1) == 2){
            $arrData_AIA[] = ['Theme_color' => $Theme_color, 'Icon' => 'bi bi-diagram-3',         'Icon_color' => 10,'Title' => 'Asistente IA - Modo',          'Text' => [1 => 'Remoto', 2 => 'Local', 3 => 'Automatico'][(int) ($data['rowData']['AsistenteIA_Modo'] ?? 1)] ?? 'Remoto'];
            $arrData_AIA[] = ['Theme_color' => $Theme_color, 'Icon' => 'bi bi-cpu-fill',         'Icon_color' => 10,'Title' => 'Asistente IA - Modelo local',   'Text' => htmlspecialchars((string) ($data['rowData']['AsistenteIA_ModeloLocal'] ?? 'llm-qwen2.5-0.5b'), ENT_QUOTES, 'UTF-8')];
            $arrData_AIA[] = ['Theme_color' => $Theme_color, 'Icon' => 'bi bi-robot',            'Icon_color' => 10,'Title' => 'Asistente IA - Provider',      'Text' => SystemConfigService::ASISTENTE_PROVIDERS[$data['rowData']['AsistenteIA_Provider']] ?? $data['rowData']['AsistenteIA_Provider']];
            $arrData_AIA[] = ['Theme_color' => $Theme_color, 'Icon' => 'bi bi-link-45deg',       'Icon_color' => 10,'Title' => 'Asistente IA - Endpoint',      'Text' => $data['rowData']['AsistenteIA_Endpoint']];
            $arrData_AIA[] = ['Theme_color' => $Theme_color, 'Icon' => 'bi bi-cpu',              'Icon_color' => 10,'Title' => 'Asistente IA - Modelo',        'Text' => $data['rowData']['AsistenteIA_Model']];
            $arrData_AIA[] = ['Theme_color' => $Theme_color, 'Icon' => 'bi bi-key',              'Icon_color' => 10,'Title' => 'Asistente IA - API Key',       'Text' => ($data['rowData']['AsistenteIA_ApiKeyMask'] ?? '') !== '' ? $data['rowData']['AsistenteIA_ApiKeyMask'] : 'Sin clave'];
            $arrData_AIA[] = ['Theme_color' => $Theme_color, 'Icon' => 'bi bi-stopwatch',        'Icon_color' => 10,'Title' => 'Asistente IA - Timeout (s)',   'Text' => $data['rowData']['AsistenteIA_Timeout']];
            $arrData_AIA[] = ['Theme_color' => $Theme_color, 'Icon' => 'bi bi-hash',             'Icon_color' => 10,'Title' => 'Asistente IA - Max tokens',    'Text' => $data['rowData']['AsistenteIA_MaxTokens']];
            $arrData_AIA[] = ['Theme_color' => $Theme_color, 'Icon' => 'bi bi-thermometer-half', 'Icon_color' => 10,'Title' => 'Asistente IA - Temperatura',   'Text' => $data['rowData']['AsistenteIA_Temperature']];
            $arrData_AIA[] = ['Theme_color' => $Theme_color, 'Icon' => 'bi bi-speedometer2',     'Icon_color' => 10,'Title' => 'Asistente IA - Peticiones/min','Text' => $data['rowData']['AsistenteIA_RateMax']];
        }

        /**********************************************************/
        $arrData_6 = [
            ['Theme_color' => $Theme_color, 'Icon' => 'bi bi-twitter-x', 'Icon_color' => 10,'Title' => 'URL Twitter',    'Text' => (!empty($data['rowData']['Social_X']) ? '<a href="'.$data['rowData']['Social_X'].'" class="twitter"><i class="bi bi-twitter"></i> Twitter</a>' : '')],
            ['Theme_color' => $Theme_color, 'Icon' => 'bi bi-facebook',  'Icon_color' => 10,'Title' => 'URL Facebook',   'Text' => (!empty($data['rowData']['Social_Facebook']) ? '<a href="'.$data['rowData']['Social_Facebook'].'"  class="facebook"><i class="bi bi-facebook"></i> Facebook</a>' : '')],
            ['Theme_color' => $Theme_color, 'Icon' => 'bi bi-instagram', 'Icon_color' => 10,'Title' => 'URL Instagram',  'Text' => (!empty($data['rowData']['Social_Instagram']) ? '<a href="'.$data['rowData']['Social_Instagram'].'" class="instagram"><i class="bi bi-instagram"></i> Instagram</a>' : '')],
            ['Theme_color' => $Theme_color, 'Icon' => 'bi bi-linkedin',  'Icon_color' => 10,'Title' => 'URL Linkedin',   'Text' => (!empty($data['rowData']['Social_Linkedin']) ? '<a href="'.$data['rowData']['Social_Linkedin'].'"  class="linkedin"><i class="bi bi-linkedin"></i> Linkedin</a>' : '')],
        ];
        /**********************************************************/
        $arrData_7 = [
            ['Theme_color' => $Theme_color, 'Icon' => 'bi bi-window',             'Icon_color' => 10,'Title' => '<strong>Sistema:</strong> Modal - Subtítulos',                                     'Text' => activo($data['rowData']['sistemaModalSubtitle'])],
            ['Theme_color' => $Theme_color, 'Icon' => 'bi bi-x-circle',           'Icon_color' => 10,'Title' => '<strong>Sistema:</strong> Modal - Botón Cerrar',                                   'Text' => activo($data['rowData']['sistemaModalCloseBTN'])],
            ['Theme_color' => $Theme_color, 'Icon' => 'bi bi-whatsapp',           'Icon_color' => 10,'Title' => '<strong>Sistema:</strong> Uso Whatsapp',                                           'Text' => activo($data['rowData']['sistemaUsoWhatsapp'])],
            ['Theme_color' => $Theme_color, 'Icon' => 'bi bi-envelope-gear',      'Icon_color' => 10,'Title' => '<strong>Sistema:</strong> Motor Email',                                            'Text' => $data['rowData']['ConfigEmail']],
            ['Theme_color' => $Theme_color, 'Icon' => 'bi bi-map',                'Icon_color' => 10,'Title' => '<strong>Sistema:</strong> Motor Mapas',                                            'Text' => $data['rowData']['ConfigMap']],
            ['Theme_color' => $Theme_color, 'Icon' => 'bi bi-cloud-sun',          'Icon_color' => 10,'Title' => '<strong>Sistema:</strong> Mostrar Widget Meteorologico',                           'Text' => activo($data['rowData']['Config_Principal_Meteo'])],
            ['Theme_color' => $Theme_color, 'Icon' => 'bi bi-broadcast',          'Icon_color' => 10,'Title' => '<strong>Sistema:</strong> Mostrar Widget Radio',                                   'Text' => activo($data['rowData']['Config_Principal_Radio'])],
            ['Theme_color' => $Theme_color, 'Icon' => 'bi bi-rss',                'Icon_color' => 10,'Title' => '<strong>Sistema:</strong> Mostrar Widget Feed',                                    'Text' => activo($data['rowData']['Config_Principal_Feed'])],
            ['Theme_color' => $Theme_color, 'Icon' => 'bi bi-rss',                'Icon_color' => 10,'Title' => '<strong>Sistema:</strong> URL Feed Noticias',                                      'Text' => $data['rowData']['Config_Principal_FeedURL']],
            ['Theme_color' => $Theme_color, 'Icon' => 'bi bi-robot',              'Icon_color' => 10,'Title' => '<strong>Sistema:</strong> Configuracion Uso IA',                                   'Text' => activo($data['rowData']['Config_IA_Uso'])],
            ['Theme_color' => $Theme_color, 'Icon' => 'bi bi-list-check',         'Icon_color' => 10,'Title' => '<strong>Kanban Tareas:</strong> Uso listados de tareas en las Tareas Pendientes',  'Text' => activo($data['rowData']['KanbanTareasUsoTareas'])],
            ['Theme_color' => $Theme_color, 'Icon' => 'bi bi-kanban',             'Icon_color' => 10,'Title' => '<strong>Kanban Tareas:</strong> Admin Tableros Independiente de las Tareas',       'Text' => activo($data['rowData']['KanbanTareasAdminTabIndepend'])],
            ['Theme_color' => $Theme_color, 'Icon' => 'bi bi-file-earmark-plus',  'Icon_color' => 10,'Title' => '<strong>Gestión Entidades:</strong> Uso Cargas',                                   'Text' => activo($data['rowData']['entidadesListadoVerCargas'])],
            ['Theme_color' => $Theme_color, 'Icon' => 'bi bi-person-lines-fill',  'Icon_color' => 10,'Title' => '<strong>Gestión Entidades:</strong> Uso Contactos',                                'Text' => activo($data['rowData']['entidadesListadoVerContactos'])],
            ['Theme_color' => $Theme_color, 'Icon' => 'bi bi-file-earmark-text',  'Icon_color' => 10,'Title' => '<strong>Gestión Entidades:</strong> Uso Documentos',                               'Text' => activo($data['rowData']['entidadesListadoVerDocumentos'])],
            ['Theme_color' => $Theme_color, 'Icon' => 'bi bi-key',                'Icon_color' => 10,'Title' => '<strong>Gestión Entidades:</strong> Uso Password',                                 'Text' => activo($data['rowData']['entidadesListadoUsoPassword'])],
            ['Theme_color' => $Theme_color, 'Icon' => 'bi bi-file-earmark-text',  'Icon_color' => 10,'Title' => '<strong>Productos - Listado:</strong> Uso Documentos',                             'Text' => activo($data['rowData']['productosListadoVerDocumentos'])],
            ['Theme_color' => $Theme_color, 'Icon' => 'bi bi-file-earmark-text',  'Icon_color' => 10,'Title' => '<strong>Servicios - Listado:</strong> Uso Documentos',                             'Text' => activo($data['rowData']['serviciosListadoVerDocumentos'])],
            ['Theme_color' => $Theme_color, 'Icon' => 'bi bi-box-seam',           'Icon_color' => 10,'Title' => '<strong>Gestión Documentos:</strong> Uso Bodega',                                  'Text' => activo($data['rowData']['gestionDocumentosUsoBodega'])],
            ['Theme_color' => $Theme_color, 'Icon' => 'bi bi-card-checklist',     'Icon_color' => 10,'Title' => '<strong>Externalización Servicios:</strong> Clientes - Uso Planes',                'Text' => activo($data['rowData']['entidadesListadoUsoPlanes'])],
            ['Theme_color' => $Theme_color, 'Icon' => 'bi bi-people',             'Icon_color' => 10,'Title' => '<strong>Externalización Servicios:</strong> Clientes - Uso Usuarios',              'Text' => activo($data['rowData']['entidadesListadoUsoUsuarios'])],
            ['Theme_color' => $Theme_color, 'Icon' => 'bi bi-cpu',                'Icon_color' => 10,'Title' => '<strong>Externalización Servicios:</strong> Clientes - Uso Máquinas',              'Text' => activo($data['rowData']['entidadesListadoUsoMaquinas'])],
            ['Theme_color' => $Theme_color, 'Icon' => 'bi bi-file-earmark-text',  'Icon_color' => 10,'Title' => '<strong>Maquinas - Listado:</strong> Uso Documentos',                              'Text' => activo($data['rowData']['maquinasListadoVerDocumentos'])],
            ['Theme_color' => $Theme_color, 'Icon' => 'bi bi-cpu',                'Icon_color' => 10,'Title' => '<strong>Maquinas - Listado:</strong> Uso Componentes',                             'Text' => activo($data['rowData']['maquinasListadoComponentes'])],
            ['Theme_color' => $Theme_color, 'Icon' => 'bi bi-activity',           'Icon_color' => 10,'Title' => '<strong>Maquinas - Listado:</strong> Uso Telemetría',                              'Text' => activo($data['rowData']['maquinasListadoTelemetria'])],
            ['Theme_color' => $Theme_color, 'Icon' => 'bi bi-database',           'Icon_color' => 10,'Title' => '<strong>Maquinas - Listado:</strong> Uso Backups Telemetría',                      'Text' => activo($data['rowData']['maquinasListadoBackups'])],
            ['Theme_color' => $Theme_color, 'Icon' => 'bi bi-bell',               'Icon_color' => 10,'Title' => '<strong>Maquinas - Listado:</strong> Envío de Notificaciones',                     'Text' => activo($data['rowData']['maquinasListadoNotificaciones'])],
            ['Theme_color' => $Theme_color, 'Icon' => 'bi bi-shield-lock',        'Icon_color' => 10,'Title' => '<strong>Usuarios - Listado:</strong> Uso Permisos Bodegas',                        'Text' => activo($data['rowData']['usuariosPermisosBodegas'])],
            ['Theme_color' => $Theme_color, 'Icon' => 'bi bi-shield-lock',        'Icon_color' => 10,'Title' => '<strong>Usuarios - Listado:</strong> Uso Permisos Maquinas',                       'Text' => activo($data['rowData']['usuariosPermisosMaquinas'])],
        ];

        /**************************************/
        /**************************************/
        echo '
        <div class="row">
            <div class="col-xs-12 col-sm-12 col-md-6 col-lg-6 col-xl-6 col-xxl-6">';
                echo $data['Fnc_WidgetsViews']->tittle_v2('Datos Básicos', 23);
                echo '<div class="row">';
                    $OptionsTable['Cols'] = 1;
                    echo $data['Fnc_WidgetsViews']->table_v6($arrData_1, $OptionsTable);
                echo '</div>';
            echo '
            </div>

            <div class="col-xs-12 col-sm-12 col-md-6 col-lg-6 col-xl-6 col-xxl-6">';
                echo $data['Fnc_WidgetsViews']->tittle_v2('Datos de Contacto', 23);
                echo '<div class="row">';
                    $OptionsTable['Cols'] = 1;
                    echo $data['Fnc_WidgetsViews']->table_v6($arrData_2, $OptionsTable);
                echo '</div>';
            echo '
            </div>

            <div class="col-xs-12 col-sm-12 col-md-12 col-lg-6 col-xl-12 col-xxl-12">';
                echo $data['Fnc_WidgetsViews']->tittle_v2('Representante Legal', 23);
                echo '<div class="row">';
                    $OptionsTable['Cols'] = 1;
                    echo $data['Fnc_WidgetsViews']->table_v6($arrData_3, $OptionsTable);
                echo '</div>';
            echo '
            </div>
        </div>';

        echo $data['Fnc_WidgetsViews']->tittle_v2('APIS', 23);
        echo '<div class="row">';
            $OptionsTable['Cols'] = 3;
            echo $data['Fnc_WidgetsViews']->table_v6($arrData_4, $OptionsTable);
        echo '</div>';

        echo $data['Fnc_WidgetsViews']->tittle_v2('Inteligencia Artificial', 23);
        echo '<div class="row">';
            $OptionsTable['Cols'] = 3;
            echo $data['Fnc_WidgetsViews']->table_v6($arrData_5, $OptionsTable);
        echo '</div>';

        echo $data['Fnc_WidgetsViews']->tittle_v2('Asistente IA (copiloto)', 23);
        echo '<div class="row">';
            $OptionsTable['Cols'] = 2;
            echo $data['Fnc_WidgetsViews']->table_v6($arrData_AIA, $OptionsTable);
        echo '</div>';

        /**********************************************************/
        // Seguridad y sesion (los 9 valores vigentes; sin guardar = default) y limites del asistente
        $segVal = function ($clave) use ($data) {
            return (int) ($data['rowData'][$clave] ?? SecurityPolicyService::DEFAULTS[$clave]['default'] ?? 0);
        };
        $segDias = function ($clave) use ($segVal) {
            $v = $segVal($clave);
            return $v === 0 ? 'No purgar' : $v.' días';
        };
        $arrData_SEG = [
            ['Theme_color' => $Theme_color, 'Icon' => 'bi bi-hourglass-split', 'Icon_color' => 10,'Title' => 'Inactividad máxima de sesión',     'Text' => $segVal('Seguridad_SesionInactividadSeg').' s'],
            ['Theme_color' => $Theme_color, 'Icon' => 'bi bi-clock-history',   'Icon_color' => 10,'Title' => 'Duración máxima de sesión',        'Text' => $segVal('Seguridad_SesionDuracionSeg').' s'],
            ['Theme_color' => $Theme_color, 'Icon' => 'bi bi-shield-lock',     'Icon_color' => 10,'Title' => 'Intentos fallidos permitidos',     'Text' => $segVal('Seguridad_BloqueoIntentos')],
            ['Theme_color' => $Theme_color, 'Icon' => 'bi bi-lock',            'Icon_color' => 10,'Title' => 'Duración base del bloqueo',        'Text' => $segVal('Seguridad_BloqueoBaseSeg').' s'],
            ['Theme_color' => $Theme_color, 'Icon' => 'bi bi-lock-fill',       'Icon_color' => 10,'Title' => 'Bloqueo máximo y ventana',         'Text' => $segVal('Seguridad_BloqueoMaxSeg').' s'],
            ['Theme_color' => $Theme_color, 'Icon' => 'bi bi-key',             'Icon_color' => 10,'Title' => 'Largo mínimo de contraseña',       'Text' => $segVal('Seguridad_PasswordLargoMin')],
            ['Theme_color' => $Theme_color, 'Icon' => 'bi bi-journal-text',    'Icon_color' => 10,'Title' => 'Retención de auditoría',           'Text' => $segDias('Seguridad_RetencionAuditoriaDias')],
            ['Theme_color' => $Theme_color, 'Icon' => 'bi bi-envelope',        'Icon_color' => 10,'Title' => 'Retención de correos enviados',    'Text' => $segDias('Seguridad_RetencionCorreosDias')],
            ['Theme_color' => $Theme_color, 'Icon' => 'bi bi-door-closed',     'Icon_color' => 10,'Title' => 'Retención de intentos de login',   'Text' => $segDias('Seguridad_RetencionRateLimitDias')],
        ];
        $topeIA = (int) ($data['rowData']['AsistenteCorreos_TopeIAGlobalUsd'] ?? 0);
        $arrData_LIM = [
            ['Theme_color' => $Theme_color, 'Icon' => 'bi bi-currency-dollar', 'Icon_color' => 10,'Title' => 'Tope diario global de IA',        'Text' => $topeIA === 0 ? 'Sin tope' : $topeIA.' USD'],
            ['Theme_color' => $Theme_color, 'Icon' => 'bi bi-paperclip',       'Icon_color' => 10,'Title' => 'Tamaño máximo de adjuntos',       'Text' => (int) ($data['rowData']['AsistenteCorreos_AdjuntosMaxMB'] ?? 2048).' MB'],
            ['Theme_color' => $Theme_color, 'Icon' => 'bi bi-bell',            'Icon_color' => 10,'Title' => 'Fallos seguidos que alertan',     'Text' => (int) ($data['rowData']['AsistenteCorreos_FallosJobAlerta'] ?? 3)],
        ];

        echo $data['Fnc_WidgetsViews']->tittle_v2('Seguridad y sesión', 23);
        echo '<div class="row">';
            $OptionsTable['Cols'] = 3;
            echo $data['Fnc_WidgetsViews']->table_v6($arrData_SEG, $OptionsTable);
        echo '</div>';

        /**********************************************************/
        // Correos del sistema por caso de uso: enviar / motor / copia
        $arrData_MAIL = [];
        foreach (InternalFunctionsPlantillasCorreo::casosConfigurables() as $claveCaso => $tituloCaso) {
            $motorCaso = (int) ($data['rowData']['Correo_'.$claveCaso.'_Motor'] ?? 0);
            $activoTxt = ((int) ($data['rowData']['Correo_'.$claveCaso.'_Activo'] ?? 2)) === 2 ? 'Envía' : 'No envía';
            $motorTxt  = $motorCaso === 0 ? 'Motor global' : (MailTransportFactory::MOTORES[$motorCaso] ?? 'Motor desconocido');
            $ccTxt     = trim((string) ($data['rowData']['Correo_'.$claveCaso.'_CC'] ?? ''));
            $arrData_MAIL[] = ['Theme_color' => $Theme_color, 'Icon' => 'bi bi-envelope', 'Icon_color' => 10,'Title' => $tituloCaso, 'Text' => $activoTxt.' · '.$motorTxt.($ccTxt !== '' ? ' · CC: '.$ccTxt : '')];
        }
        echo $data['Fnc_WidgetsViews']->tittle_v2('Correos del sistema por caso de uso', 23);
        echo '<div class="row">';
            $OptionsTable['Cols'] = 3;
            echo $data['Fnc_WidgetsViews']->table_v6($arrData_MAIL, $OptionsTable);
        echo '</div>';

        echo $data['Fnc_WidgetsViews']->tittle_v2('Límites del asistente', 23);
        echo '<div class="row">';
            $OptionsTable['Cols'] = 3;
            echo $data['Fnc_WidgetsViews']->table_v6($arrData_LIM, $OptionsTable);
        echo '</div>';

        echo $data['Fnc_WidgetsViews']->tittle_v2('Redes Sociales', 23);
        echo '<div class="row">';
            $OptionsTable['Cols'] = 3;
            echo $data['Fnc_WidgetsViews']->table_v6($arrData_6, $OptionsTable);
        echo '</div>';

        echo $data['Fnc_WidgetsViews']->tittle_v2('Configuracion Sistema', 23);
        echo '<div class="row">';
            $OptionsTable['Cols'] = 3;
            echo $data['Fnc_WidgetsViews']->table_v6($arrData_7, $OptionsTable);
        echo '</div>';

        //funcion para devolver el uso
        function activo($valor){
            switch ($valor) {
                case 1: return 'No'; break;
                case 2: return 'Si'; break;
            }
        }
        ?>
    </div>

</div>
