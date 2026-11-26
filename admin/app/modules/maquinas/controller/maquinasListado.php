<?php
/*******************************************************************************************************************/
/*                                              Se define la clase                                                 */
/*******************************************************************************************************************/
class maquinasListado extends ControllerBase {

    /*******************************************************************/
    // Variables
    /*******************************************************************/
    private $controllerName;
    private $FormInputs;
    private $Codification;
    private $DataDate;
    private $WidgetsCommon;
    private $WidgetsViews;

    /*******************************************************************/
    // Constructor
    /*******************************************************************/
    public function __construct(){
        /*=========== Se instancian los datos ===========*/
        $DB_conn_1     = Database::getSQLConnection(ConfigDataBase::MySQL_1);
        $queryBuilder  = new QueryBuilder();
        $checkData     = new CheckData();
        /*================== Instancias =================*/
        $this->controllerName = 'maquinasListado';
		$this->FormInputs     = new UIFormInputs();
		$this->Codification   = new FunctionsSecurityCodification();
		$this->DataDate       = new FunctionsDataDate();
		$this->WidgetsCommon  = new UIWidgetsCommon();
		$this->WidgetsViews   = new UIWidgetsViews();
        /*========== Datos para la clase padre ==========*/
        parent::__construct($DB_conn_1, $queryBuilder, $checkData);
    }

    /******************************************************************************/
    /*                                  VISTAS                                    */
    /******************************************************************************/
    /*******************************************************************/
    // Listar
    /*******************************************************************/
    public function listAll($f3){

        /************************************/
        // Carga incremental: offset y tamaño de bloque (N_MaxItems + 1 fila para saber si hay más)
        $page = $this->getPageParams();

        /************************************/
        // Se genera la query
        $query = [
            'data'    => '
                maquinas_listado.idMaquina,
                maquinas_listado.Nombre,
                core_estados.Nombre AS Estado,
                core_estados.Color AS EstadoColor',
            'table'   => 'maquinas_listado',
            'join'    => 'LEFT JOIN core_estados ON core_estados.idEstado = maquinas_listado.idEstado',
            'where'   => '',
            'params'  => [],
            'group'   => '',
            'having'  => '',
            'order'   => 'maquinas_listado.idEstado ASC, maquinas_listado.Nombre ASC, maquinas_listado.idMaquina ASC',
            'limit'   => $page['limit']
        ];
        // Preparo los datos
        $xParams = ['query' => $query];
        // Ejecuto la query
        $arrList = $this->Base_GetList($xParams);

        /************************************/
        // Se genera la query
        $query = [
            'data'    => 'idEstado AS ID,Nombre',
            'table'   => 'core_estados',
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
        $arrEstado = $this->Base_GetList($xParams);

        /*******************************************************************/
        /*                         Imprimir Datos                          */
        /*******************************************************************/
        // Si hay resultados
        if($arrList['status'] === true && $arrEstado['status'] === true){

            /************************************/
            // Se recorta la fila extra y se calcula si quedan más datos
            $more = $this->sliceMore($arrList['data'], $page);

            /************************************/
            // Datos enviados a la pagina
            $f3->data = [
                /*=========== Datos de la Pagina ===========*/
                'PageTitle'       => 'Listado Maquinas',
                'PageDescription' => 'Listado Maquinas.',
                'PageAuthor'      => ConfigAPP::SOFTWARE['SoftwareName'],
                'PageKeywords'    => ConfigAPP::SOFTWARE['SoftwareName'],
                'TableTitle'      => 'Listado de Maquinas',
                /*===========  Datos del usuario ===========*/
                'UserData'      => $this->getUserData($f3),
                'UserAccess'    => $this->getArrLevel($f3, $this->controllerName),
                /*===========   Funcionalidad   ===========*/
                'Fnc_FormInputs'      => $this->FormInputs,
                'Fnc_Codification'    => $this->Codification,
                /*=========== Datos Consultados ===========*/
                'arrList'         => $more['rows'],
                'hasMore'         => $more['hasMore'],
                'nextOffset'      => $more['next'],
                'arrEstado'       => $arrEstado['data'],
            ];

            /************************************/
            // Se instancia la vista
            $this->showVista(1, $this->returnRutaVista(__DIR__, 'app').'/'.$this->controllerName.'-List.php');
        /************************************/
        // Si no hay resultados
        } else {
            // Busco errores de la consulta
            $result = $this->mergeResponses([$arrList,$arrEstado]);
            // Despliegue de errores
            $this->showError(1, $f3, $result);
        }
    }

    /*******************************************************************/
    // Actualizar Listar
    /*******************************************************************/
    public function UpdateList($f3){

        /************************************/
        // Variables
        $WhereData_int     = 'idEstado';  // Datos búsqueda exacta
        $WhereData_string  = 'Nombre';    // Datos búsqueda relativa
        $WhereData_between = '';          // Datos búsqueda Between
        $whereInt          = '';          // Se crea cadena
        $whereParams       = [];          // Valores bindeados asociados a $whereInt
        /************************************/
        // Se validan las fechas
        $RespDataBetween = $this->searchValidateDates($WhereData_between);
        if($RespDataBetween!=''){
            Response::error($RespDataBetween, 400);
        }
        /************************************/
        // Agrego variable busqueda
        $r = $this->searchWhere($whereInt, $whereParams, $WhereData_int, 'maquinas_listado', 1);
        $whereInt = $r['where']; $whereParams = $r['params'];
        $r = $this->searchWhere($whereInt, $whereParams, $WhereData_string, 'maquinas_listado', 2);
        $whereInt = $r['where']; $whereParams = $r['params'];
        $r = $this->searchWhere($whereInt, $whereParams, $WhereData_between, 'maquinas_listado', 3);
        $whereInt = $r['where']; $whereParams = $r['params'];

        /************************************/
        // Carga incremental: offset y tamaño de bloque (N_MaxItems + 1 fila para saber si hay más)
        $page = $this->getPageParams();

        /************************************/
        // Se genera la query
        $query = [
            'data'    => '
                maquinas_listado.idMaquina,
                maquinas_listado.Nombre,
                core_estados.Nombre AS Estado,
                core_estados.Color AS EstadoColor',
            'table'   => 'maquinas_listado',
            'join'    => 'LEFT JOIN core_estados ON core_estados.idEstado = maquinas_listado.idEstado',
            'where'   => $whereInt,
            'params'  => $whereParams,
            'group'   => '',
            'having'  => '',
            'order'   => 'maquinas_listado.idEstado ASC, maquinas_listado.Nombre ASC, maquinas_listado.idMaquina ASC',
            'limit'   => $page['limit']
        ];
        // Preparo los datos
        $xParams = ['query' => $query];
        // Ejecuto la query
        $arrList = $this->Base_GetList($xParams);

        /*******************************************************************/
        /*                         Imprimir Datos                          */
        /*******************************************************************/
        // Si hay resultados
        if ($arrList['status'] === true) {

            /************************************/
            // Se recorta la fila extra y se calcula si quedan más datos
            $more = $this->sliceMore($arrList['data'], $page);

            /************************************/
            // Datos enviados a la pagina
            $f3->data = [
                /*=========== Datos de la Pagina ===========*/
                'TableTitle'      => 'Listado de Maquinas',
                /*===========  Datos del usuario ===========*/
                'UserData'      => $this->getUserData($f3),
                'UserAccess'    => $this->getArrLevel($f3, $this->controllerName),
                /*===========   Funcionalidad   ===========*/
                'Fnc_Codification'    => $this->Codification,
                /*=========== Datos Consultados ===========*/
                'arrList'         => $more['rows'],
                'hasMore'         => $more['hasMore'],
                'nextOffset'      => $more['next'],
            ];

            /************************************/
            // Fragmento (solo filas) para la carga incremental, o tabla completa
            if ($page['fragment']) {
                header('X-Has-More: '.($more['hasMore'] ? '1' : '0'));
                header('X-Next-Offset: '.$more['next']);
                $this->showVista(2, $this->returnRutaVista(__DIR__, 'app').'/'.$this->controllerName.'-UpdateListRows.php');
            } else {
                $this->showVista(2, $this->returnRutaVista(__DIR__, 'app').'/'.$this->controllerName.'-UpdateList.php');
            }
        /************************************/
        // Si no hay resultados
        } else {
            // Busco errores de la consulta
            $result = $this->mergeResponses([$arrList]);
            // Despliegue de errores
            $this->showError(2, $f3, $result);
        }
    }

    /*******************************************************************/
    // View
    /*******************************************************************/
    public function View($f3, $params){

        /************************************/
        // Se no existe el ID
        if (!isset($params['id'])) {
            Response::error('Registro ID inexistente', 400);
        }

        /************************************/
        // Se obtiene el ID
        $MaquinaID = $this->Codification->encryptDecrypt('decrypt', $params['id']);
        // Se verifica
        if (!$this->isValidDecrypted($MaquinaID, 'id')) {
            Response::error('Registro inválido', 400);
        }

        /************************************/
        // Se instancia
        $arrUserData = $this->getUserData($f3);

        /************************************/
        // Se genera la query
        $query = [
            'data'    => '
                maquinas_listado.idMaquina,
                maquinas_listado.Nombre,
                maquinas_listado.CodIdentificador,
                maquinas_listado.Descripcion,
                maquinas_listado.Direccion_img,
                maquinas_listado.Sim_Num_Tel,
                maquinas_listado.Sim_Compania,
                maquinas_listado.TiempoFueraLinea,
                maquinas_listado.idTab,
                maquinas_listado.id_Geo,
                maquinas_listado.id_Sensores,
                maquinas_listado.idBackup,
                maquinas_listado.NregBackup,
                maquinas_listado.idAlertaTemprana,
                maquinas_listado.AlertaTemprCritica,
                maquinas_listado.AlertaTemprNormal,

                core_estados.Nombre AS Estado,
                core_estados.Color AS EstadoColor,
                core_telemetria_tabs.Nombre AS Tabs,
                Ops_1.Nombre AS UsoGeo,
                Ops_2.Nombre AS UsoSensores,
                Ops_3.Nombre AS UsoBackup,
                Ops_4.Nombre AS UsoAlertaTemprana',
            'table'   => 'maquinas_listado',
            'join'    => '
                LEFT JOIN core_estados           ON core_estados.idEstado        = maquinas_listado.idEstado
                LEFT JOIN core_telemetria_tabs   ON core_telemetria_tabs.idTab   = maquinas_listado.idTab
                LEFT JOIN core_opciones Ops_1    ON Ops_1.idOpciones             = maquinas_listado.id_Geo
                LEFT JOIN core_opciones Ops_2    ON Ops_2.idOpciones             = maquinas_listado.id_Sensores
                LEFT JOIN core_opciones Ops_3    ON Ops_3.idOpciones             = maquinas_listado.idBackup
                LEFT JOIN core_opciones Ops_4    ON Ops_4.idOpciones             = maquinas_listado.idAlertaTemprana',
            'where'   => 'maquinas_listado.idMaquina = ?',
            'params'  => [$MaquinaID['data']],
            'group'   => '',
            'having'  => '',
            'order'   => ''
        ];
        // Preparo los datos
        $xParams = ['query' => $query];
        // Ejecuto la query
        $rowData = $this->Base_GetByID($xParams);

        /************************************/
        // Se verifica si se tiene el permiso para visualizar el dato
        if($arrUserData["maquinasListadoVerDocumentos"] === 2){
            /************************************/
            // Se genera la query
            $query = [
                'data'    => 'idDocumentos,Nombre,NombreArchivo,FVencimiento',
                'table'   => 'maquinas_listado_documentos',
                'join'    => '',
                'where'   => 'idMaquina = ?',
                'params'  => [$MaquinaID['data']],
                'group'   => '',
                'having'  => '',
                'order'   => 'Nombre ASC',
                'limit'   => ConfigAPP::APP["N_MaxItems"]
            ];
            // Preparo los datos
            $xParams       = ['query' => $query];
            // Ejecuto la query
            $arrDocumentos = $this->Base_GetList($xParams);
        // Si se permite junto con la creacion de tareas
        }else{
            $arrDocumentos['status'] = true;
            $arrDocumentos['data']   = [];
        }

        /************************************/
        // Se genera la query
        $query = [
            'data'    => '
                maquinas_listado_observaciones.Observacion,
                maquinas_listado_observaciones.FechaCreacion,
                maquinas_listado_observaciones.FechaEdicion,
                usuarios_listado.Nombre AS Usuario,
                usuarios_edicion.Nombre AS UsuarioEdicion',
            'table'   => 'maquinas_listado_observaciones',
            'join'    => '
                LEFT JOIN usuarios_listado                     ON usuarios_listado.idUsuario  = maquinas_listado_observaciones.idUsuario
                LEFT JOIN usuarios_listado AS usuarios_edicion ON usuarios_edicion.idUsuario  = maquinas_listado_observaciones.idUsuarioEdicion',
            'where'   => 'maquinas_listado_observaciones.idMaquina = ?',
            'params'  => [$MaquinaID['data']],
            'group'   => '',
            'having'  => '',
            'order'   => 'maquinas_listado_observaciones.idObservaciones ASC',
            'limit'   => ConfigAPP::APP["N_MaxItems"]
        ];
        // Preparo los datos
        $xParams          = ['query' => $query];
        // Ejecuto la query
        $arrObservaciones = $this->Base_GetList($xParams);

        /*******************************************************************/
        /*                         Imprimir Datos                          */
        /*******************************************************************/
        // Si hay resultados
        if($rowData['status'] === true && $arrDocumentos['status'] === true && $arrObservaciones['status'] === true){
            /************************************/
            // Datos enviados a la pagina
            $f3->data = [
                /*===========  Datos del usuario ===========*/
                'UserData'      => $this->getUserData($f3),
                'UserAccess'    => $this->getArrLevel($f3, $this->controllerName),
                /*===========   Funcionalidad   ===========*/
                'Fnc_DataDate'         => $this->DataDate,
                'Fnc_WidgetsCommon'    => $this->WidgetsCommon,
                'Fnc_WidgetsViews'  => $this->WidgetsViews,
                'Fnc_Codification'     => $this->Codification,
                /*=========== Datos Consultados ===========*/
                'rowData'          => $rowData['data'],
                'arrDocumentos'    => $arrDocumentos['data'],
                'arrObservaciones' => $arrObservaciones['data'],
            ];

            /************************************/
            // Se instancia la vista
            $this->showVista(2, $this->returnRutaVista(__DIR__, 'app').'/'.$this->controllerName.'-View.php');
        /************************************/
        // Si no hay resultados
        } else {
            // Busco errores de la consulta
            $result = $this->mergeResponses([$rowData,$arrDocumentos,$arrObservaciones]);
            // Despliegue de errores
            $this->showError(2, $f3, $result);
        }
    }

    /*******************************************************************/
    // Resumen
    /*******************************************************************/
    public function Resumen($f3, $params){

        /************************************/
        // Se no existe el ID
        if (!isset($params['id'])) {
            Response::error('Registro ID inexistente', 400);
        }

        /************************************/
        // Se obtiene el ID
        $MaquinaID = $this->Codification->encryptDecrypt('decrypt', $params['id']);
        // Se verifica
        if (!$this->isValidDecrypted($MaquinaID, 'id')) {
            Response::error('Registro inválido', 400);
        }

        /************************************/
        // Se genera la query
        $query = [
            'data'    => '
                maquinas_listado.idMaquina,
                maquinas_listado.idEstado,
                maquinas_listado.Nombre,
                maquinas_listado.CodIdentificador,
                maquinas_listado.Descripcion,
                maquinas_listado.Direccion_img,
                maquinas_listado.Sim_Num_Tel,
                maquinas_listado.Sim_Compania,
                maquinas_listado.TiempoFueraLinea,
                maquinas_listado.idTab,
                maquinas_listado.id_Geo,
                maquinas_listado.id_Sensores,
                maquinas_listado.idBackup,
                maquinas_listado.NregBackup,
                maquinas_listado.idAlertaTemprana,
                maquinas_listado.AlertaTemprCritica,
                maquinas_listado.AlertaTemprNormal,
                maquinas_listado.Latitud,
                maquinas_listado.Longitud,

                core_estados.Nombre AS Estado,
                core_estados.Color AS EstadoColor,
                core_telemetria_tabs.Nombre AS Tabs,
                Ops_1.Nombre AS UsoGeo,
                Ops_2.Nombre AS UsoSensores,
                Ops_3.Nombre AS UsoBackup,
                Ops_4.Nombre AS UsoAlertaTemprana',
            'table'   => 'maquinas_listado',
            'join'    => '
                LEFT JOIN core_estados           ON core_estados.idEstado        = maquinas_listado.idEstado
                LEFT JOIN core_telemetria_tabs   ON core_telemetria_tabs.idTab   = maquinas_listado.idTab
                LEFT JOIN core_opciones Ops_1    ON Ops_1.idOpciones             = maquinas_listado.id_Geo
                LEFT JOIN core_opciones Ops_2    ON Ops_2.idOpciones             = maquinas_listado.id_Sensores
                LEFT JOIN core_opciones Ops_3    ON Ops_3.idOpciones             = maquinas_listado.idBackup
                LEFT JOIN core_opciones Ops_4    ON Ops_4.idOpciones             = maquinas_listado.idAlertaTemprana',
            'where'   => 'maquinas_listado.idMaquina = ?',
            'params'  => [$MaquinaID['data']],
            'group'   => '',
            'having'  => '',
            'order'   => ''
        ];
        // Preparo los datos
        $xParams = ['query' => $query];
        // Ejecuto la query
        $rowData = $this->Base_GetByID($xParams);

        /************************************/
        // Se genera la query
        $query = [
            'data'    => 'idEstado AS ID,Nombre',
            'table'   => 'core_estados',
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
        $arrEstado = $this->Base_GetList($xParams);

        /************************************/
        // Se genera la query
        $query = [
            'data'    => 'idOpciones AS ID,Nombre',
            'table'   => 'core_opciones',
            'join'    => '',
            'where'   => '',
            'params'  => [],
            'group'   => '',
            'having'  => '',
            'order'   => 'Nombre ASC',
            'limit'   => ConfigAPP::APP["N_MaxItems"]
        ];
        // Preparo los datos
        $xParams     = ['query' => $query];
        // Ejecuto la query
        $arrOpciones = $this->Base_GetList($xParams);

        /************************************/
        // Se genera la query
        $query = [
            'data'    => 'idTab AS ID,Nombre',
            'table'   => 'core_telemetria_tabs',
            'join'    => '',
            'where'   => '',
            'params'  => [],
            'group'   => '',
            'having'  => '',
            'order'   => 'Nombre ASC',
            'limit'   => ConfigAPP::APP["N_MaxItems"]
        ];
        // Preparo los datos
        $xParams = ['query' => $query];
        // Ejecuto la query
        $arrTabs = $this->Base_GetList($xParams);

        /*******************************************************************/
        /*                         Imprimir Datos                          */
        /*******************************************************************/
        // Si hay resultados
        if($rowData['status'] === true && $arrEstado['status'] === true && $arrOpciones['status'] === true && $arrTabs['status'] === true){
            /************************************/
            // Comuna por coordenadas (solo si ambas son numericas y distintas de 0)
            $geoLat    = $rowData['data']['Latitud']  ?? null;
            $geoLng    = $rowData['data']['Longitud'] ?? null;
            $GeoComuna = null;
            if(is_numeric($geoLat) && is_numeric($geoLng) && (float)$geoLat != 0 && (float)$geoLng != 0){
                $GeoComuna = (new FunctionsLocation)->comunaPorCoordenadas($geoLat, $geoLng);
            }

            /************************************/
            // Datos enviados a la pagina
            $f3->data = [
                /*=========== Datos de la Pagina ===========*/
                'PageTitle'        => 'Resumen Maquinas',
                'PageDescription'  => 'Resumen Maquinas.',
                'PageAuthor'       => ConfigAPP::SOFTWARE['SoftwareName'],
                'PageKeywords'     => ConfigAPP::SOFTWARE['SoftwareName'],
                /*===========  Datos del usuario ===========*/
                'UserData'      => $this->getUserData($f3),
                'UserAccess'    => $this->getArrLevel($f3, $this->controllerName),
                /*===========   Funcionalidad   ===========*/
                'Fnc_FormInputs'       => $this->FormInputs,
                'Fnc_WidgetsCommon'    => $this->WidgetsCommon,
                'Fnc_WidgetsViews'  => $this->WidgetsViews,
                'Fnc_DataDate'         => $this->DataDate,
                'Fnc_Codification'     => $this->Codification,
                'Fnc_WidgetsMaps'      => new UIWidgetsMaps(),
                /*=========== Datos Consultados ===========*/
                'rowData'         => $rowData['data'],
                'GeoComuna'       => $GeoComuna,
                'arrEstado'       => $arrEstado['data'],
                'arrOpciones'     => $arrOpciones['data'],
                'arrTabs'         => $arrTabs['data'],
            ];

            /************************************/
            // Se instancia la vista
            $this->showVista(1, $this->returnRutaVista(__DIR__, 'app').'/'.$this->controllerName.'-Resumen.php');
        /************************************/
        // Si no hay resultados
        } else {
            // Busco errores de la consulta
            $result = $this->mergeResponses([$rowData,$arrEstado,$arrOpciones,$arrTabs]);
            // Despliegue de errores
            $this->showError(1, $f3, $result);
        }
    }

    /*******************************************************************/
    // Resumen Actualizar
    /*******************************************************************/
    public function ResumenUpdate($f3, $params){

        /************************************/
        // Se no existe el ID
        if (!isset($params['id'])) {
            Response::error('Registro ID inexistente', 400);
        }

        /************************************/
        // Se obtiene el ID
        $MaquinaID = $this->Codification->encryptDecrypt('decrypt', $params['id']);
        // Se verifica
        if (!$this->isValidDecrypted($MaquinaID, 'id')) {
            Response::error('Registro inválido', 400);
        }

        /************************************/
        // Se genera la query
        $query = [
            'data'    => '
                maquinas_listado.idMaquina,
                maquinas_listado.Nombre,
                maquinas_listado.CodIdentificador,
                maquinas_listado.Descripcion,
                maquinas_listado.Direccion_img,
                maquinas_listado.Sim_Num_Tel,
                maquinas_listado.Sim_Compania,
                maquinas_listado.TiempoFueraLinea,
                maquinas_listado.idTab,
                maquinas_listado.id_Geo,
                maquinas_listado.id_Sensores,
                maquinas_listado.idBackup,
                maquinas_listado.NregBackup,
                maquinas_listado.idAlertaTemprana,
                maquinas_listado.AlertaTemprCritica,
                maquinas_listado.AlertaTemprNormal,
                maquinas_listado.Latitud,
                maquinas_listado.Longitud,

                core_estados.Nombre AS Estado,
                core_estados.Color AS EstadoColor,
                core_telemetria_tabs.Nombre AS Tabs,
                Ops_1.Nombre AS UsoGeo,
                Ops_2.Nombre AS UsoSensores,
                Ops_3.Nombre AS UsoBackup,
                Ops_4.Nombre AS UsoAlertaTemprana',
            'table'   => 'maquinas_listado',
            'join'    => '
                LEFT JOIN core_estados           ON core_estados.idEstado        = maquinas_listado.idEstado
                LEFT JOIN core_telemetria_tabs   ON core_telemetria_tabs.idTab   = maquinas_listado.idTab
                LEFT JOIN core_opciones Ops_1    ON Ops_1.idOpciones             = maquinas_listado.id_Geo
                LEFT JOIN core_opciones Ops_2    ON Ops_2.idOpciones             = maquinas_listado.id_Sensores
                LEFT JOIN core_opciones Ops_3    ON Ops_3.idOpciones             = maquinas_listado.idBackup
                LEFT JOIN core_opciones Ops_4    ON Ops_4.idOpciones             = maquinas_listado.idAlertaTemprana',
            'where'   => 'maquinas_listado.idMaquina = ?',
            'params'  => [$MaquinaID['data']],
            'group'   => '',
            'having'  => '',
            'order'   => ''
        ];
        // Preparo los datos
        $xParams = ['query' => $query];
        // Ejecuto la query
        $rowData = $this->Base_GetByID($xParams);

        /*******************************************************************/
        /*                         Imprimir Datos                          */
        /*******************************************************************/
        // Si hay resultados
        if ($rowData['status'] === true) {

            /************************************/
            // Comuna por coordenadas (solo si ambas son numericas y distintas de 0)
            $geoLat    = $rowData['data']['Latitud']  ?? null;
            $geoLng    = $rowData['data']['Longitud'] ?? null;
            $GeoComuna = null;
            if(is_numeric($geoLat) && is_numeric($geoLng) && (float)$geoLat != 0 && (float)$geoLng != 0){
                $GeoComuna = (new FunctionsLocation)->comunaPorCoordenadas($geoLat, $geoLng);
            }

            /************************************/
            // Datos enviados a la pagina
            $f3->data = [
                /*===========  Datos del usuario ===========*/
                'UserData'      => $this->getUserData($f3),
                'UserAccess'    => $this->getArrLevel($f3, $this->controllerName),
                /*===========   Funcionalidad   ===========*/
                'Fnc_DataDate'         => $this->DataDate,
                'Fnc_WidgetsCommon'    => $this->WidgetsCommon,
                'Fnc_WidgetsViews'  => $this->WidgetsViews,
                'Fnc_WidgetsMaps'      => new UIWidgetsMaps(),
                /*=========== Datos Consultados ===========*/
                'rowData'          => $rowData['data'],
                'GeoComuna'        => $GeoComuna,
            ];

            /************************************/
            // Se instancia la vista
            $this->showVista(2, $this->returnRutaVista(__DIR__, 'app').'/'.$this->controllerName.'-Resumen-Update.php');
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
    // Insertar
    /*******************************************************************/
    public function Insert(){

        /************************************/
        // Validación del método HTTP
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            Response::error('Error en el Request Method', 405);
        }

        /************************************/
        // Se inicia la transacción
        $this->Base_transactionBegin();

        /************************************/
        // Se genera la query
        $query = [
            'data'      => 'idEstado,Nombre,CodIdentificador,Descripcion,Sim_Num_Tel,Sim_Compania,TiempoFueraLinea,idTab,id_Geo,id_Sensores,idBackup,NregBackup,idAlertaTemprana,AlertaTemprCritica,AlertaTemprNormal',
            'required'  => 'idEstado,Nombre',
            'unique'    => 'Nombre,CodIdentificador',
            'encode'    => '',
            'table'     => 'maquinas_listado',
            'Post'      => $_POST
        ];
        /************************************/
        // Se genera el chequeo
        $DataCheck = $this->dataCheck($_POST);
        // Preparo los datos
        $xParams  = ['DataCheck' => $DataCheck, 'query' => $query];
        // Ejecuto la query
        $Response = $this->Base_insert($xParams);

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
        // Si es un ID numérico, encripta y envía con código 200 (OK)
        $DataID = $this->Codification->encryptDecrypt('encrypt', $Response['data']);
        // Se verifica
        if (!$this->isValidDecrypted($DataID, 'text')) {
            Response::error('Registro inválido', 400);
        }

        /************************************/
        // Devuelvo $Response con código 200 (OK)
        Response::success($DataID['data']);

    }

    /*******************************************************************/
    // Editar por put (solo modificar datos)
    // Editar por post (modificar y subir archivos)
    /*******************************************************************/
    public function Update(){

        /************************************/
        // Validación del método HTTP
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            Response::error('Error en el Request Method', 405);
        }

        /************************************/
        // Se inicia la transacción
        $this->Base_transactionBegin();

        /************************************/
        // Se genera la query
        $query = [
            'data'      => 'idMaquina,idEstado,Nombre,CodIdentificador,Descripcion,Sim_Num_Tel,Sim_Compania,TiempoFueraLinea,idTab,id_Geo,id_Sensores,idBackup,NregBackup,idAlertaTemprana,AlertaTemprCritica,AlertaTemprNormal,Latitud,Longitud',
            'required'  => 'idMaquina,idEstado,Nombre',
            'unique'    => 'Nombre,CodIdentificador',
            'encode'    => '',
            'table'     => 'maquinas_listado',
            'where'     => 'idMaquina',
            'Post'      => $_POST,
            'files'     => [
                [
                    'Identificador' => 'Direccion_img',
                    'SubCarpeta'    => '',
                    'NombreArchivo' => '',
                    'SufijoArchivo' => 'MaquinasIMG_',
                    'ValidarTipo'   => 'image',
                    'ValidarPeso'   => 10,
                    'Base64'        => true
                ],
            ]
        ];
        /************************************/
        // Se genera el chequeo
        $DataCheck = $this->dataCheck($_POST);

        /************************************/
        // Se validan las coordenadas (rango y par completo)
        $errCoord = $this->checkCoordenadas($_POST);
        if ($errCoord !== null) {
            // Se revierte la transaccion activa
            $this->Base_transactionRollback();
            Response::error($errCoord, 400);
        }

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
        // Devuelvo $Response con código 200 (OK)
        Response::success($Response['data']);

    }

    /*******************************************************************/
    // Borrar dato y archivos
    /*******************************************************************/
    public function Delete(){

        /************************************/
        // Validación del método HTTP
        if ($_SERVER['REQUEST_METHOD'] !== 'DELETE') {
            Response::error('Error en el Request Method', 405);
        }

        /************************************/
        // Obtener datos
        parse_str(file_get_contents("php://input"),$dataDelete);

        /************************************/
        // Se inicia la transacción
        $this->Base_transactionBegin();

        /************************************/
        // Se genera la query
        $query = [
            'files'       => 'Direccion_img',
            'table'       => 'maquinas_listado',
            'where'       => 'idMaquina',
            'SubCarpeta'  => '',
            'Post'        => $dataDelete
        ];
        /************************************/
        // Preparo los datos
        $xParams  = ['query' => $query];
        // Ejecuto la query
        $Response = $this->Base_delete($xParams);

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
        // Limpieza del pivote tareas-componente: la tabla no tiene idMaquina,
        // se resuelve por subquery sobre los componentes de la máquina
        // Consulta
        $ActionSQL = 'DELETE FROM maquinas_componentes_tareas_rel WHERE idComponente IN (SELECT idComponentes FROM maquinas_listado_componentes WHERE idMaquina = ?)';
        // Preparo los datos
        $xParams = [
            'query'     => $ActionSQL,
            'newBDConn' => $this->getDBConn(),
            'showQuery' => false,
            'singleRow' => false,
            'params'    => [$dataDelete['idMaquina'] ?? 0],
        ];
        // Ejecuto la query
        $Response = $this->Base_queryExecute($xParams);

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
        // Listado de las tablas a eliminar los datos relacionados
        $arrTableDel  = array();
        $arrTableDel[] = ['files' => 'NombreArchivo', 'table' => 'maquinas_listado_componentes'];
        $arrTableDel[] = ['files' => 'NombreArchivo', 'table' => 'maquinas_listado_documentos'];
        $arrTableDel[] = ['files' => '',              'table' => 'maquinas_listado_observaciones'];

        /************************************/
        // Verifico si existe
        if (!empty($arrTableDel)) {
            // Recorro
            foreach ($arrTableDel as $tblDel) {
                /************************************/
                // Se genera la query
                $query = ['files' => $tblDel['files'], 'table' => $tblDel['table'], 'where' => 'idMaquina', 'SubCarpeta' => '', 'Post' => $dataDelete];
                // Preparo los datos
                $xParams    = ['query' => $query];
                // Ejecuto la query
                $respDelRel = $this->Base_delete($xParams);
                /************************************/
                // Si falla la ejecucion, se revierte de inmediato
                if ($respDelRel['status'] === false) {
                    // Se revierte la transaccion activa (no-op si no hay transaccion)
                    $this->Base_transactionRollback();
                    // Se diferencian los errores de validación de los de base de datos
                    if (is_array($respDelRel['error'] ?? null)) {
                        Response::error('Datos inválidos', 400, $respDelRel['error']);
                    }
                    // Se reporta el error
                    Response::error('Error al operar con la Base de Datos', 500, $respDelRel['error'] ?? '');
                }
            }
        }

        /************************************/
        // Se confirma la transacción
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
            'files'       => 'Direccion_img',
            'table'       => 'maquinas_listado',
            'where'       => 'idMaquina',
            'SubCarpeta'  => '',
            'Post'        => $dataPut
        ];
        /************************************/
        // Preparo los datos
        $xParams  = ['query' => $query];
        // Ejecuto la query
        $Response = $this->Base_delFiles($xParams);

        /************************************/
        // Si falla la ejecucion, se revierte de inmediato (no-op sin transacción)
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
    // Valida el par de coordenadas (rango y par completo)
    /*******************************************************************/
    private function checkCoordenadas(array $POST): ?string {
        // Variables
        $lat  = trim((string) ($POST['Latitud']  ?? ''));
        $long = trim((string) ($POST['Longitud'] ?? ''));
        // Ambas vacias: valido
        if($lat === '' && $long === ''){
            return null;
        }
        // Solo una informada
        if($lat === '' || $long === ''){
            return 'Debe indicar latitud y longitud.';
        }
        // Rango
        $fncLocation = new FunctionsLocation;
        // coordenadasValidas: valida = true (con firma ?string PHP lo coacciona a '1') o null; resto = mensaje
        $rango = $fncLocation->coordenadasValidas($lat, $long);
        if($rango !== null && $rango !== true && $rango !== '1'){
            return 'Latitud o longitud fuera de rango.';
        }
        return null;
    }

    /*******************************************************************/
    // Se validan los datos
    /*******************************************************************/
    private function dataCheck($POST){
        // Variables
        $DataChecking = [
            'emptyData'                  => '',
            'encode'                     => '',
            'ValidarEmail'               => '',
            'ValidarNumero'              => 'idMaquina,idEstado,Sim_Num_Tel,idTab,id_Geo,id_Sensores,idBackup,NregBackup,idAlertaTemprana,Latitud,Longitud',
            'ValidarEntero'              => 'idMaquina,idEstado,idTab,id_Geo,id_Sensores,idBackup,NregBackup,idAlertaTemprana',
            'ValidarRut'                 => '',
            'ValidarPatente'             => '',
            'ValidarFecha'               => '',
            'ValidarHora'                => 'TiempoFueraLinea,AlertaTemprCritica,AlertaTemprNormal',
            'ValidarURL'                 => '',
            'ValidarLargoMinimo'         => 'Nombre,CodIdentificador,Descripcion,Sim_Compania',
            'ValidarLargoMinimoN'        => 3,
            'ValidarLargoMaximoPorCampo' => [
                'Sim_Num_Tel'      => 255,
                'Nombre'           => 255,
                'CodIdentificador' => 255,
                'Sim_Compania'     => 255,
            ],
            'ValidarPalabrasCensuradas' => 'Nombre,CodIdentificador,Descripcion,Sim_Compania',
            'ValidarEspaciosVacios'     => '',
            'ValidarMayusculas'         => '',
            'ValidarCoincidencias'      => '',
            'ValidarDominioEmail'       => '',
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
