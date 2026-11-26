<?php
/*******************************************************************************************************************/
/*                                              Se define la clase                                                 */
/*******************************************************************************************************************/
class sistemaOpciones extends ControllerBase {

    /*******************************************************************/
    // Variables
    /*******************************************************************/
    private $controllerName;
    private $FormInputs;
    private $WidgetsCommon;
    private $WidgetsViews;
    private $DataDate;
    private $DataNumbers;
    private $Codification;

    /*******************************************************************/
    // Constructor
    /*******************************************************************/
    public function __construct(){
        /*=========== Se instancian los datos ===========*/
        $DB_conn_1     = Database::getSQLConnection(ConfigDataBase::MySQL_ADMIN);
        $queryBuilder  = new QueryBuilder();
        $checkData     = new CheckData();
        /*================== Instancias =================*/
        $this->controllerName = 'Empty';
		$this->FormInputs     = new UIFormInputs();
		$this->WidgetsCommon  = new UIWidgetsCommon();
		$this->WidgetsViews   = new UIWidgetsViews();
		$this->DataDate       = new FunctionsDataDate();
		$this->DataNumbers    = new FunctionsDataNumbers();
		$this->Codification   = new FunctionsSecurityCodification();
        /*========== Datos para la clase padre ==========*/
        parent::__construct($DB_conn_1, $queryBuilder, $checkData);
    }

    /******************************************************************************/
    /*                                  VISTAS                                    */
    /******************************************************************************/
    /*******************************************************************/
    // Resumen
    /*******************************************************************/
    public function Resumen($f3){

        /************************************/
        // Se llaman los datos
        $arrMenu  = $f3->get('SESSION.arrMenu');

        /************************************/
        // Se genera la query
        $query = [
            'data'    => '
                core_sistemas.idSistema,
                core_sistemas.Sistema_Nombre,
                core_sistemas.Sistema_Email,
                core_sistemas.Sistema_Rut,
                core_sistemas.Sistema_idCiudad,
                core_sistemas.Sistema_idComuna,
                core_sistemas.Sistema_Direccion,
                core_sistemas.Sistema_IMGLogo,
                core_sistemas.Sistema_idTema,
                core_sistemas.Sistema_NotiWhatsapp,
                core_sistemas.Contacto_Nombre,
                core_sistemas.Contacto_Fono1,
                core_sistemas.Contacto_Fono2,
                core_sistemas.Contacto_Fax,
                core_sistemas.Contacto_Email,
                core_sistemas.Contacto_Web,
                core_sistemas.RepresentanteNombre,
                core_sistemas.RepresentanteRut,
                core_sistemas.RepresentanteFono,
                core_sistemas.RepresentanteEmail,
                core_sistemas.Config_Opciones,
                core_sistemas.Latitud,
                core_sistemas.Longitud,
                core_sistemas.Social_X,
                core_sistemas.Social_Facebook,
                core_sistemas.Social_Instagram,
                core_sistemas.Social_Linkedin,

                core_ubicacion_ciudad.Nombre AS Ciudad,
                core_ubicacion_comunas.Nombre AS Comuna,
                core_temas.Nombre AS Tema,
                core_config_email.Nombre AS ConfigEmail,
                core_config_map.Nombre AS ConfigMap,
                core_ia_provider.Nombre AS IAProvider',
            'table'   => 'core_sistemas',
            'join'    => '
                LEFT JOIN core_ubicacion_ciudad  ON core_ubicacion_ciudad.idCiudad        = core_sistemas.Sistema_idCiudad
                LEFT JOIN core_ubicacion_comunas ON core_ubicacion_comunas.idComuna       = core_sistemas.Sistema_idComuna
                LEFT JOIN core_temas             ON core_temas.idTema                     = core_sistemas.Sistema_idTema
                LEFT JOIN core_config_email      ON core_config_email.idConfigEmail       = JSON_UNQUOTE(JSON_EXTRACT(core_sistemas.Config_Opciones, \'$.Config_motorEmail\'))
                LEFT JOIN core_config_map        ON core_config_map.idConfigMap           = JSON_UNQUOTE(JSON_EXTRACT(core_sistemas.Config_Opciones, \'$.Config_motorMap\'))
                LEFT JOIN core_ia_provider       ON core_ia_provider.idIAProvider         = JSON_UNQUOTE(JSON_EXTRACT(core_sistemas.Config_Opciones, \'$.Config_IA_Provider\'))',
            'where'   => 'core_sistemas.idSistema = ?',
            'params'  => [1],
            'group'   => '',
            'having'  => '',
            'order'   => ''
        ];
        // Preparo los datos
        $xParams = ['query' => $query];
        // Ejecuto la query
        $rowData = $this->Base_GetByID($xParams);
        // Las opciones guardadas en el JSON Config_Opciones se dejan como claves planas (vistas sin cambios)
        if ($rowData['status'] === true) {
            $rowData['data'] = SystemConfigService::maskForView(SystemConfigService::flatten($rowData['data'], true));
        }

        /************************************/
        // Se genera la query
        $query = [
            'data'    => 'idCiudad AS ID,Nombre',
            'table'   => 'core_ubicacion_ciudad',
            'join'    => '',
            'where'   => '',
            'params'  => [],
            'group'   => '',
            'having'  => '',
            'order'   => 'Nombre ASC',
            'limit'   => ConfigAPP::APP["N_MaxItems"]
        ];
        // Preparo los datos
        $xParams   = ['query' => $query];
        // Ejecuto la query
        $arrCiudad = $this->Base_GetList($xParams);

        /************************************/
        // Se genera la query
        $query = [
            'data'    => 'idComuna AS ID1, idCiudad AS ID2, Nombre',
            'table'   => 'core_ubicacion_comunas',
            'join'    => '',
            'where'   => '',
            'params'  => [],
            'group'   => '',
            'having'  => '',
            'order'   => 'Nombre ASC',
            'limit'   => ConfigAPP::APP["N_MaxItems"]
        ];
        // Preparo los datos
        $xParams   = ['query' => $query];
        // Ejecuto la query
        $arrComuna = $this->Base_GetList($xParams);

        /************************************/
        // Se genera la query
        $query = [
            'data'    => 'idConfigEmail AS ID, Nombre',
            'table'   => 'core_config_email',
            'join'    => '',
            'where'   => '',
            'params'  => [],
            'group'   => '',
            'having'  => '',
            'order'   => 'Nombre ASC',
            'limit'   => ConfigAPP::APP["N_MaxItems"]
        ];
        // Preparo los datos
        $xParams   = ['query' => $query];
        // Ejecuto la query
        $arrConfigEmail = $this->Base_GetList($xParams);

        /************************************/
        // Se genera la query
        $query = [
            'data'    => 'idConfigMap AS ID, Nombre',
            'table'   => 'core_config_map',
            'join'    => '',
            'where'   => '',
            'params'  => [],
            'group'   => '',
            'having'  => '',
            'order'   => 'Nombre ASC',
            'limit'   => ConfigAPP::APP["N_MaxItems"]
        ];
        // Preparo los datos
        $xParams   = ['query' => $query];
        // Ejecuto la query
        $arrConfigMap = $this->Base_GetList($xParams);

        /************************************/
        // Se genera la query
        $query = [
            'data'    => 'idTema AS ID,Nombre',
            'table'   => 'core_temas',
            'join'    => '',
            'where'   => '',
            'params'  => [],
            'group'   => '',
            'having'  => '',
            'order'   => 'Nombre ASC',
            'limit'   => ConfigAPP::APP["N_MaxItems"]
        ];
        /************************************/
        // Preparo los datos
        $xParams  = ['query' => $query];
        // Ejecuto la query
        $arrTemas = $this->Base_GetList($xParams);

        /************************************/
        // Se genera la query
        $query = [
            'data'    => 'idIAProvider AS ID,Nombre',
            'table'   => 'core_ia_provider',
            'join'    => '',
            'where'   => '',
            'params'  => [],
            'group'   => '',
            'having'  => '',
            'order'   => 'Nombre ASC',
            'limit'   => ConfigAPP::APP["N_MaxItems"]
        ];
        // Preparo los datos
        $xParams       = ['query' => $query];
        // Ejecuto la query
        $arrIAProvider = $this->Base_GetList($xParams);

        /************************************/
        // Variables
        $MainViewData = [
            'Count_GestionProyectos'      => 0,
            'Count_GestionEntidades'      => 0,
            'Count_Productos'             => 0,
            'Count_Servicios'             => 0,
            'Count_DocumentosMercantiles' => 0,
            'Count_Externalizacion'       => 0,
            'Count_Maquinas'              => 0,
        ];
        // Se asignan datos a buscar
        $menuCounters = [
            'Gestión Proyectos' => [
                'Informe Tareas'   => 'Count_GestionProyectos',
                'Tareas en Curso'  => 'Count_GestionProyectos',
            ],
            'Administración' => [
                'Gestion Entidades - Listado' => 'Count_GestionEntidades',
                'Productos - Categorias'      => 'Count_Productos',
                'Productos - Listado'         => 'Count_Productos',
                'Productos - Tipos'           => 'Count_Productos',
                'Servicios - Categorias'      => 'Count_Servicios',
                'Servicios - Listado'         => 'Count_Servicios',
                'Maquinas - Listado'          => 'Count_Maquinas',
            ],
            'Gestión Documentos Mercantiles' => [
                'Buscar Documentos' => 'Count_DocumentosMercantiles',
                'Compras'           => 'Count_DocumentosMercantiles',
                'Ventas'            => 'Count_DocumentosMercantiles',
            ],
            'Externalización Servicios' => [
                'Clientes - Opciones Extras' => 'Count_Externalizacion',
            ],
        ];
        // Se recorren los permisos y se validan
        foreach ($menuCounters as $section => $names) {
            if (!empty($arrMenu[$section])) {
                foreach ($arrMenu[$section] as $asd) {
                    if (isset($names[$asd['Nombre']])) {
                        $MainViewData[$names[$asd['Nombre']]]++;
                    }
                }
            }
        }

        /*******************************************************************/
        /*                         Imprimir Datos                          */
        /*******************************************************************/
        // Si hay resultados
        if($rowData['status'] === true && $arrCiudad['status'] === true && $arrComuna['status'] === true && $arrTemas['status'] === true && $arrConfigEmail['status'] === true && $arrConfigMap['status'] === true && $arrIAProvider['status'] === true && is_array($MainViewData)){
            /************************************/
            // Datos enviados a la pagina
            $f3->data = [
                /*=========== Datos de la Pagina ===========*/
                'PageTitle'        => 'Configuracion Plataforma',
                'PageDescription'  => 'Configuracion Plataforma.',
                'PageAuthor'       => ConfigAPP::SOFTWARE['SoftwareName'],
                'PageKeywords'     => ConfigAPP::SOFTWARE['SoftwareName'],
                /*===========  Datos del usuario ===========*/
                'UserData'      => $this->getUserData($f3),
                'UserAccess'    => $this->getArrLevel($f3, $this->controllerName),
                /*===========   Funcionalidad   ===========*/
                'Fnc_FormInputs'       => $this->FormInputs,
                'Fnc_WidgetsCommon'    => $this->WidgetsCommon,
                'Fnc_WidgetsViews'     => $this->WidgetsViews,
                'Fnc_DataDate'         => $this->DataDate,
                'Fnc_DataNumbers'      => $this->DataNumbers,
                'Fnc_Codification'     => $this->Codification,
                'Fnc_WidgetsMaps'      => new UIWidgetsMaps(),
                /*=========== Datos Consultados ===========*/
                'rowData'          => $rowData['data'],
                'arrCiudad'        => $arrCiudad['data'],
                'arrComuna'        => $arrComuna['data'],
                'arrTemas'         => $arrTemas['data'],
                'arrConfigEmail'   => $arrConfigEmail['data'],
                'arrConfigMap'     => $arrConfigMap['data'],
                'arrIAProvider'    => $arrIAProvider['data'],
                'MainViewData'     => $MainViewData,
            ];

            /************************************/
            // Catalogo de LLM locales del copiloto (sin catalogo, la vista conserva su lista por defecto)
            $arrModelosLocales = InternalFunctionsAsistenteIAModelos::listGeneracion();
            if ($arrModelosLocales) {
                $dataView = $f3->data;
                $dataView['arrAsistenteModelosLocales'] = $arrModelosLocales;
                $f3->data = $dataView;
            }

            /************************************/
            // Se instancia la vista
            $this->showVista(1, $this->returnRutaVista(__DIR__, 'app').'/sistemaOpciones-Resumen.php');
        /************************************/
        // Si no hay resultados
        } else {
            // Busco errores de la consulta
            $result = $this->mergeResponses([$rowData,$arrCiudad,$arrComuna,$arrTemas,$arrConfigEmail,$arrConfigMap,$arrIAProvider]);
            // Despliegue de errores
            $this->showError(1, $f3, $result);
        }
    }

    /*******************************************************************/
    // Resumen Actualizar
    /*******************************************************************/
    public function ResumenUpdate($f3){

        /************************************/
        // Se genera la query
        $query = [
            'data'    => '
                core_sistemas.idSistema,
                core_sistemas.Sistema_Nombre,
                core_sistemas.Sistema_Email,
                core_sistemas.Sistema_Rut,
                core_sistemas.Sistema_idCiudad,
                core_sistemas.Sistema_idComuna,
                core_sistemas.Sistema_Direccion,
                core_sistemas.Sistema_IMGLogo,
                core_sistemas.Sistema_idTema,
                core_sistemas.Sistema_NotiWhatsapp,
                core_sistemas.Contacto_Nombre,
                core_sistemas.Contacto_Fono1,
                core_sistemas.Contacto_Fono2,
                core_sistemas.Contacto_Fax,
                core_sistemas.Contacto_Email,
                core_sistemas.Contacto_Web,
                core_sistemas.RepresentanteNombre,
                core_sistemas.RepresentanteRut,
                core_sistemas.RepresentanteFono,
                core_sistemas.RepresentanteEmail,
                core_sistemas.Config_Opciones,
                core_sistemas.Latitud,
                core_sistemas.Longitud,
                core_sistemas.Social_X,
                core_sistemas.Social_Facebook,
                core_sistemas.Social_Instagram,
                core_sistemas.Social_Linkedin,

                core_ubicacion_ciudad.Nombre AS Ciudad,
                core_ubicacion_comunas.Nombre AS Comuna,
                core_temas.Nombre AS Tema,
                core_config_email.Nombre AS ConfigEmail,
                core_config_map.Nombre AS ConfigMap,
                core_ia_provider.Nombre AS IAProvider',
            'table'   => 'core_sistemas',
            'join'    => '
                LEFT JOIN core_ubicacion_ciudad  ON core_ubicacion_ciudad.idCiudad        = core_sistemas.Sistema_idCiudad
                LEFT JOIN core_ubicacion_comunas ON core_ubicacion_comunas.idComuna       = core_sistemas.Sistema_idComuna
                LEFT JOIN core_temas             ON core_temas.idTema                     = core_sistemas.Sistema_idTema
                LEFT JOIN core_config_email      ON core_config_email.idConfigEmail       = JSON_UNQUOTE(JSON_EXTRACT(core_sistemas.Config_Opciones, \'$.Config_motorEmail\'))
                LEFT JOIN core_config_map        ON core_config_map.idConfigMap           = JSON_UNQUOTE(JSON_EXTRACT(core_sistemas.Config_Opciones, \'$.Config_motorMap\'))
                LEFT JOIN core_ia_provider       ON core_ia_provider.idIAProvider         = JSON_UNQUOTE(JSON_EXTRACT(core_sistemas.Config_Opciones, \'$.Config_IA_Provider\'))',
            'where'   => 'core_sistemas.idSistema = ?',
            'params'  => [1],
            'group'   => '',
            'having'  => '',
            'order'   => ''
        ];
        // Preparo los datos
        $xParams = ['query' => $query];
        // Ejecuto la query
        $rowData = $this->Base_GetByID($xParams);
        // Las opciones guardadas en el JSON Config_Opciones se dejan como claves planas (vistas sin cambios)
        if ($rowData['status'] === true) {
            $rowData['data'] = SystemConfigService::maskForView(SystemConfigService::flatten($rowData['data'], true));
        }

        /*******************************************************************/
        /*                         Imprimir Datos                          */
        /*******************************************************************/
        // Si hay resultados
        if ($rowData['status'] === true) {

            /************************************/
            // Datos enviados a la pagina
            $f3->data = [
                /*===========  Datos del usuario ===========*/
                'UserData'      => $this->getUserData($f3),
                'UserAccess'    => $this->getArrLevel($f3, $this->controllerName),
                /*===========   Funcionalidad   ===========*/
                'Fnc_DataDate'         => $this->DataDate,
                'Fnc_DataNumbers'      => $this->DataNumbers,
                'Fnc_WidgetsCommon'    => $this->WidgetsCommon,
                'Fnc_WidgetsViews'     => $this->WidgetsViews,
                'Fnc_WidgetsMaps'      => new UIWidgetsMaps(),
                /*=========== Datos Consultados ===========*/
                'rowData'          => $rowData['data'],
            ];

            /************************************/
            // Se instancia la vista
            $this->showVista(2, $this->returnRutaVista(__DIR__, 'app').'/sistemaOpciones-Resumen-Update.php');
        /************************************/
        // Si no hay resultados
        } else {
            // Busco errores de la consulta
            $result = $this->mergeResponses([$rowData]);
            // Despliegue de errores
            $this->showError(2, $f3, $result);
        }
    }

    /******************************************************************************/
    /*                                  DATOS                                     */
    /******************************************************************************/
    /*******************************************************************/
    // Editar por put (solo modificar datos)
    // Editar por post (modificar y subir archivos)
    /*******************************************************************/
    public function Update($f3){

        /************************************/
        // Validación del método HTTP
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            Response::error('Error en el Request Method', 405);
        }

        /************************************/
        // Se inicia la transacción
        $this->Base_transactionBegin();

        /************************************/
        //Si hay datos
        if(isset($_POST['Sistema_Direccion'])&&$_POST['Sistema_Direccion']!=''){
            //Se obtiene la direccion
            $Ubicacion =  $_POST['Sistema_Direccion'];
            //Si existe comuna
            if(isset($_POST['Sistema_idComuna'])&&$_POST['Sistema_idComuna']!=''){
                /************************************/
                // Se genera la query
                $query = [
                    'data'    => 'Nombre',
                    'table'   => 'core_ubicacion_comunas',
                    'join'    => '',
                    'where'   => 'idComuna = ?',
                    'params'  => [$_POST['Sistema_idComuna']],
                    'group'   => '',
                    'having'  => '',
                    'order'   => ''
                ];
                // Preparo los datos
                $xParams = ['query' => $query];
                // Ejecuto la query
                $rowData = $this->Base_GetByID($xParams);
                // Si hay resultados
                if ($rowData['status'] === true) {
                    $Ubicacion .= ', '.$rowData['data']['Nombre'];
                }
            }
            //Si existe ciudad
            if(isset($_POST['Sistema_idCiudad'])&&$_POST['Sistema_idCiudad']!=''){
                /************************************/
                // Se genera la query
                $query = [
                    'data'    => 'Nombre',
                    'table'   => 'core_ubicacion_ciudad',
                    'join'    => '',
                    'where'   => 'idCiudad = ?',
                    'params'  => [$_POST['Sistema_idCiudad']],
                    'group'   => '',
                    'having'  => '',
                    'order'   => ''
                ];
                // Preparo los datos
                $xParams = ['query' => $query];
                // Ejecuto la query
                $rowData = $this->Base_GetByID($xParams);
                // Si hay resultados
                if ($rowData['status'] === true) {
                    $Ubicacion .= ', '.$rowData['data']['Nombre'];
                }
            }
            //Pais
            $Ubicacion .= ', Chile';
            // Se instancia
            $fncLocation = new FunctionsLocation;
            //Se hace la busqueda de lat y long por su direccion
            $result = $fncLocation->geocodeAddress($Ubicacion);
            // Si hay resultados se guarda
            if (is_array($result) && isset($result['lat'], $result['lon'])) {
                //Se guarda el ultimo dato
                $_POST['Latitud']  = $result['lat'];
                $_POST['Longitud'] = $result['lon'];
            }
        }

        /************************************/
        // Las opciones de configuracion se guardan en el JSON Config_Opciones (lee y escribe):
        // se bloquea la fila y se funden los datos recibidos con los ya guardados
        $idSistemaLock = (int) ($_POST['idSistema'] ?? 1);
        $Lock = $this->lockRowsForUpdate('core_sistemas', 'idSistema', [$idSistemaLock]);
        if ($Lock['status'] === false) {
            // Se revierte la transaccion activa (no-op si no hay transaccion)
            $this->Base_transactionRollback();
            // Se reporta el error
            Response::error('Error al operar con la Base de Datos', 500, $Lock['error'] ?? '');
        }
        // Se cargan las opciones actuales
        $query = [
            'data'    => 'Config_Opciones',
            'table'   => 'core_sistemas',
            'join'    => '',
            'where'   => 'idSistema = ?',
            'params'  => [$idSistemaLock],
            'group'   => '',
            'having'  => '',
            'order'   => ''
        ];
        $xParams     = ['query' => $query];
        $rowOpciones = $this->Base_GetByID($xParams);
        if ($rowOpciones['status'] === false) {
            // Se revierte la transaccion activa (no-op si no hay transaccion)
            $this->Base_transactionRollback();
            // Se reporta el error
            Response::error('Error al operar con la Base de Datos', 500, $rowOpciones['error'] ?? '');
        }
        // Opciones del copiloto asistenteIA: validacion y cifrado de la clave (antes de empaquetar el JSON)
        $errAsistente = SystemConfigService::prepareAsistenteIA($_POST);
        if ($errAsistente !== null) {
            // Se revierte la transaccion activa (no-op si no hay transaccion)
            $this->Base_transactionRollback();
            Response::error('Datos inválidos', 400, [['message' => $errAsistente]]);
        }
        $_POST['Config_Opciones'] = SystemConfigService::pack($_POST, $rowOpciones['data']['Config_Opciones'] ?? null);

        /************************************/
        // Se genera la query
        $query = [
            'data'      => 'idSistema,Sistema_Nombre,Sistema_Email,Sistema_Rut,Sistema_idCiudad,Sistema_idComuna,Sistema_Direccion,Sistema_idTema,Sistema_NotiWhatsapp,Contacto_Nombre,Contacto_Fono1,Contacto_Fono2,Contacto_Fax,Contacto_Email,Contacto_Web,RepresentanteNombre,RepresentanteRut,RepresentanteFono,RepresentanteEmail,Config_Opciones,Latitud,Longitud,Social_X,Social_Facebook,Social_Instagram,Social_Linkedin',
            'required'  => 'idSistema,Sistema_Nombre',
            'unique'    => '',
            'encode'    => '',
            'table'     => 'core_sistemas',
            'where'     => 'idSistema',
            'Post'      => $_POST,
            'files'     => [
                [
                    'Identificador' => 'Sistema_IMGLogo',
                    'SubCarpeta'    => '',
                    'NombreArchivo' => '',
                    'SufijoArchivo' => 'LogoSis_',
                    'ValidarTipo'   => 'image',
                    'ValidarPeso'   => 10,
                    'Base64'        => true
                ],
            ]
        ];
        /************************************/
        // Se genera el chequeo
        $DataCheck = $this->dataCheck($_POST);
        // Preparo los datos
        $xParams  = ['DataCheck' => $DataCheck, 'query' => $query];
        // Ejecuto la query
        $Response = $this->Base_update($xParams);

        /************************************/
        // Si falla la ejecucion, se revierte de inmediato
        if ($Response['status'] === false) {
            // Se revierte la transaccion activa (no-op si no hay transaccion)
            $this->Base_transactionRollback();
            // Se diferencian los errores de validación de los de base de datos
            if (is_array($Response['error'] ?? null)) {
                Response::error('Datos inválidos', 400, $Response['error']);
            }
            // Se reporta el error
            Response::error('Error al operar con la Base de Datos', 500, $Response['error'] ?? '');
        }

        /************************************/
        // Confirmar transacción
        $ResponseCommit = $this->Base_transactionCommit();

        /************************************/
        // Si falla la la ejecucion, se revierte de inmediato
        if ($ResponseCommit['status'] === false) {
            // Se revierte la transaccion activa (no-op si no hay transaccion)
            $this->Base_transactionRollback();
            // Se reporta el error
            Response::error('Error al operar con la Base de Datos', 500, $ResponseCommit['error'] ?? '');
        }

        /************************************/
        // Se cargan las clases
        $authenticationService = new AuthenticationService();
        $sessionService        = new SessionService();
        $Client                = new FunctionsServerClient();
        //Se actualiza la sesion del usuario
        $authenticationService->updateSession($f3, $_SESSION['DataInfo']['UserID'], $sessionService, $Client);

        /************************************/
        // Devuelvo $Response con código 200 (OK)
        Response::success($Response['data']);

    }

    /*******************************************************************/
    // Borrar archivos
    /*******************************************************************/
    public function delFiles(){

        /************************************/
        // Validación del método HTTP
        if ($_SERVER['REQUEST_METHOD'] !== 'PUT') {
            Response::error('Error en el Request Method', 405);
        }

        /************************************/
        // Obtener datos
        parse_str(file_get_contents("php://input"),$dataPut);

        /************************************/
        // Se inicia la transacción
        $this->Base_transactionBegin();

        /************************************/
        // Se genera la query
        $query = [
            'files'       => 'Sistema_IMGLogo',
            'table'       => 'core_sistemas',
            'where'       => 'idSistema',
            'SubCarpeta'  => '',
            'Post'        => $dataPut
        ];
        /************************************/
        // Preparo los datos
        $xParams  = ['query' => $query];
        // Ejecuto la query
        $Response = $this->Base_delFiles($xParams);

        /************************************/
        // Si falla la ejecucion, se revierte de inmediato
        if ($Response['status'] === false) {
            // Se revierte la transaccion activa (no-op si no hay transaccion)
            $this->Base_transactionRollback();
            // Se diferencian los errores de validación de los de base de datos
            if (is_array($Response['error'] ?? null)) {
                Response::error('Datos inválidos', 400, $Response['error']);
            }
            // Se reporta el error
            Response::error('Error al operar con la Base de Datos', 500, $Response['error'] ?? '');
        }

        /************************************/
        // Confirmar transacción
        $ResponseCommit = $this->Base_transactionCommit();

        /************************************/
        // Si falla la la ejecucion, se revierte de inmediato
        if ($ResponseCommit['status'] === false) {
            // Se revierte la transaccion activa (no-op si no hay transaccion)
            $this->Base_transactionRollback();
            // Se reporta el error
            Response::error('Error al operar con la Base de Datos', 500, $ResponseCommit['error'] ?? '');
        }

        /************************************/
        // Devuelvo $Response con código 200 (OK)
        Response::success($Response['data']);

    }

    /******************************************************************************/
    /*                             Métodos privados                               */
    /******************************************************************************/
    /*******************************************************************/
    // Se validan los datos
    /*******************************************************************/
    private function dataCheck($POST){
        // Variables
        $DataChecking = [
            'emptyData'                 => '',
            'encode'                    => '',
            'ValidarEmail'              => 'Sistema_Email,Contacto_Email,RepresentanteEmail',
            'ValidarNumero'             => '',
            'ValidarEntero'             => 'AsistenteIA_Uso,AsistenteIA_Timeout,AsistenteIA_MaxTokens,AsistenteIA_RateMax,AsistenteIA_Modo',
            'ValidarRut'                => 'Sistema_Rut,RepresentanteRut',
            'ValidarPatente'            => '',
            'ValidarFecha'              => '',
            'ValidarHora'               => '',
            'ValidarURL'                => 'Social_X,Social_Facebook,Social_Instagram,Social_Linkedin',
            'ValidarLargoMinimo'        => 'Sistema_Email,Contacto_Email,RepresentanteEmail,Sistema_Nombre,Sistema_Direccion,Contacto_Nombre,RepresentanteNombre',
            'ValidarLargoMinimoN'       => 3,
            'ValidarLargoMaximoPorCampo' => [
                'Sistema_Email'       => 60,
                'Contacto_Email'      => 120,
                'RepresentanteEmail'  => 120,
                'AsistenteIA_Endpoint'     => 255,
                'AsistenteIA_Model'        => 255,
                'AsistenteIA_ResponsePath' => 255,
                'AsistenteIA_Temperature'  => 5,
                'AsistenteIA_ModeloLocal'  => 48,
                'Sistema_Nombre'      => 120,
                'Sistema_Direccion'   => 180,
                'Contacto_Nombre'     => 120,
                'RepresentanteNombre' => 120,
            ],
            'ValidarPalabrasCensuradas' => 'Sistema_Nombre,Sistema_Direccion,Contacto_Nombre,RepresentanteNombre',
            'ValidarEspaciosVacios'     => 'Sistema_Email,Contacto_Email,RepresentanteEmail,Social_X,Social_Facebook,Social_Instagram,Social_Linkedin',
            'ValidarMayusculas'         => 'Sistema_Email,Contacto_Email,RepresentanteEmail',
            'ValidarCoincidencias'      => '',
            'ValidarDominioEmail'       => 'Sistema_Email,Contacto_Email,RepresentanteEmail',
            'ValidarPasswordSegura'     => '',
            'ValidarFechaRango'         => '',
            'ValidarEdadMinima'         => '',
            'ValidarJSON'               => '',
            'ValidarUUID'               => '',
            'ValidarIP'                 => '',
            'ValidarSoloAlfanumerico'   => '',
            'ValidarSoloLetras'         => '',
            'Post'                      => $POST,
        ];
        // Retorno los datos
        return $DataChecking;
    }


}
