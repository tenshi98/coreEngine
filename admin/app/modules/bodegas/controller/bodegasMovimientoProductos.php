<?php
/*******************************************************************************************************************/
/*                                              Se define la clase                                                 */
/*******************************************************************************************************************/
class bodegasMovimientoProductos extends ControllerBase {

    /*******************************************************************/
    // Variables
    /*******************************************************************/
    private $controllerName;
    private $FormInputs;
    private $Codification;
    private $DataNumbers;

    /*******************************************************************/
    // Constructor
    /*******************************************************************/
    public function __construct(){
        /*=========== Se instancian los datos ===========*/
        $DB_conn_1     = Database::getSQLConnection(ConfigDataBase::MySQL_1);
        $queryBuilder  = new QueryBuilder();
        $checkData     = new CheckData();
        /*================== Instancias =================*/
        $this->controllerName = 'bodegasMovimiento';
		$this->FormInputs     = new UIFormInputs();
		$this->Codification   = new FunctionsSecurityCodification();
		$this->DataNumbers    = new FunctionsDataNumbers();
        /*========== Datos para la clase padre ==========*/
        parent::__construct($DB_conn_1, $queryBuilder, $checkData);
    }

    /******************************************************************************/
    /*                                  RUTAS                                     */
    /******************************************************************************/
    /*******************************************************************/
    // Listar
    /*******************************************************************/
    public function New_1($f3, $params){$this->New($f3, $params, 1);}
    public function New_2($f3, $params){$this->New($f3, $params, 2);}
    public function New_3($f3, $params){$this->New($f3, $params, 3);}
    // Listar Todo
    public function UpdateList_1($f3, $params){$this->UpdateList($f3, $params, 1);}
    public function UpdateList_2($f3, $params){$this->UpdateList($f3, $params, 2);}
    public function UpdateList_3($f3, $params){$this->UpdateList($f3, $params, 3);}
    // Listar Todo
    public function GetID_1($f3, $params){$this->GetID($f3, $params, 1);}
    public function GetID_2($f3, $params){$this->GetID($f3, $params, 2);}
    public function GetID_3($f3, $params){$this->GetID($f3, $params, 3);}

    /******************************************************************************/
    /*                                  VISTAS                                    */
    /******************************************************************************/
    /*******************************************************************/
    // Crear nuevo
    /*******************************************************************/
    public function New($f3, $params, $idTipoIngreso){

        /************************************/
        // Se no existe el ID
        if (!isset($params['id'])) {
            Response::error('Registro ID inexistente', 400);
        }

        /************************************/
        // Se obtiene el ID
        $MovimientoID = $this->Codification->encryptDecrypt('decrypt', $params['id']);
        // Se verifica
        if (!$this->isValidDecrypted($MovimientoID, 'id')) {
            Response::error('Registro inválido', 400);
        }

        /************************************/
        // Se verifica movimiento
        $TipoDocs = $this->TipoIngreso($idTipoIngreso);

        /************************************/
        // Se genera la query
        $query = [
            'data'    => 'idMovimiento,idBodegasIngreso,idBodegasEgreso',
            'table'   => 'bodegas_movimientos',
            'join'    => '',
            'where'   => 'idMovimiento = ?',
            'params'  => [$MovimientoID['data']],
            'group'   => '',
            'having'  => '',
            'order'   => ''
        ];
        // Preparo los datos
        $xParams = ['query' => $query];
        // Ejecuto la query
        $rowData = $this->Base_GetByID($xParams);

        /************************************/
        // Se instancia
        $arrUserData = $this->getUserData($f3);

        // Se verifica si se tiene el permiso para visualizar el dato
        if($arrUserData["usuariosPermisosBodegas"] === 2 && $arrUserData['UserType'] != 1){
            $X_join  = 'INNER JOIN bodegas_listado_permisos_usuarios ON bodegas_listado_permisos_usuarios.idBodegas = bodegas_listado.idBodegas';
            $X_where  = 'bodegas_listado.idEstado = ? AND bodegas_listado_permisos_usuarios.idUsuario = ?';
            $X_params = [1, $arrUserData['UserID']];
        // Si se permite junto con la creacion de tareas
        }else{
            $X_join   = '';
            $X_where  = 'bodegas_listado.idEstado = ?';
            $X_params = [1];
        }
        /************************************/
        // Se genera la query
        $query = [
            'data'    => 'bodegas_listado.idBodegas AS ID, bodegas_listado.Nombre',
            'table'   => 'bodegas_listado',
            'join'    => $X_join,
            'where'   => $X_where,
            'params'  => $X_params,
            'group'   => '',
            'having'  => '',
            'order'   => 'bodegas_listado.Nombre ASC',
            'limit'   => ConfigAPP::APP["N_MaxItems"]
        ];
        // Preparo los datos
        $xParams    = ['query' => $query];
        // Ejecuto la query
        $arrBodegas = $this->Base_GetList($xParams);

        /************************************/
        // Se genera la query
        $query = [
            'data'    => 'idProducto AS ID,Nombre',
            'table'   => 'productos_listado',
            'join'    => '',
            'where'   => 'idEstado = ?',
            'params'  => [1],
            'group'   => '',
            'having'  => '',
            'order'   => 'Nombre ASC',
            'limit'   => ConfigAPP::APP["N_MaxItems"]
        ];
        // Preparo los datos
        $xParams      = ['query' => $query];
        // Ejecuto la query
        $arrProductos = $this->Base_GetList($xParams);

        /************************************/
        // Se genera la query
        $query = [
            'data'    => 'idEstadoIngreso AS ID,Nombre',
            'table'   => 'core_estados_ingreso',
            'join'    => '',
            'where'   => 'idEstadoIngreso != ?',
            'params'  => [3],
            'group'   => '',
            'having'  => '',
            'order'   => 'Nombre ASC',
            'limit'   => ConfigAPP::APP["N_MaxItems"]
        ];
        // Preparo los datos
        $xParams    = ['query' => $query];
        // Ejecuto la query
        $arrTipoMov = $this->Base_GetList($xParams);

        /************************************/
        // Se determinan las bodegas cuyas posiciones se ofrecen
        $idBodegasPos = match ($idTipoIngreso) {
            1       => array_filter([(int)($rowData['data']['idBodegasIngreso'] ?? 0)]),
            2       => array_filter([(int)($rowData['data']['idBodegasEgreso'] ?? 0)]),
            default => array_filter([(int)($rowData['data']['idBodegasIngreso'] ?? 0), (int)($rowData['data']['idBodegasEgreso'] ?? 0)]),
        };

        /************************************/
        // Se genera la query (posiciones de las bodegas del movimiento)
        if (!empty($idBodegasPos)) {
            // Se preparan los placeholders del IN
            $placeholders = implode(',', array_fill(0, count($idBodegasPos), '?'));
            $query = [
                'data'    => 'bodegas_posiciones.idPosicion AS ID, bodegas_posiciones.Codigo AS Nombre',
                'table'   => 'bodegas_posiciones',
                'join'    => '',
                'where'   => 'bodegas_posiciones.idBodegas IN ('.$placeholders.')',
                'params'  => array_values($idBodegasPos),
                'group'   => '',
                'having'  => '',
                'order'   => 'bodegas_posiciones.Codigo ASC',
                'limit'   => ConfigAPP::APP["N_MaxItems"]
            ];
            // Preparo los datos
            $xParams      = ['query' => $query];
            // Ejecuto la query
            $arrPosicion = $this->Base_GetList($xParams);
        // Si no hay bodegas, no hay posiciones que ofrecer
        } else {
            $arrPosicion = ['status' => true, 'data' => [], 'error' => ''];
        }

        /*******************************************************************/
        /*                         Imprimir Datos                          */
        /*******************************************************************/
        // Si hay resultados
        if($rowData['status'] === true && $arrBodegas['status'] === true && $arrProductos['status'] === true && $arrTipoMov['status'] === true && $arrPosicion['status'] === true){
            /************************************/
            // Datos enviados a la pagina
            $f3->data = [
                /*===========  Datos del usuario ===========*/
                'UserData'      => $this->getUserData($f3),
                'UserAccess'    => $this->getArrLevel($f3, $TipoDocs['tsrxName']),
                /*===========   Funcionalidad   ===========*/
                'Fnc_FormInputs'       => $this->FormInputs,
                'Fnc_Codification'     => $this->Codification,
                /*=========== Datos Consultados ===========*/
                'rowData'         => $rowData['data'],
                'arrBodegas'      => $arrBodegas['data'],
                'arrProductos'    => $arrProductos['data'],
                'arrTipoMov'      => $arrTipoMov['data'],
                'arrPosicion'     => $arrPosicion['data'],
                'idTipoIngreso'   => $idTipoIngreso,
            ];

            /************************************/
            // Se instancia la vista
            $this->showVista(2, $this->returnRutaVista(__DIR__, 'app').'/'.$this->controllerName.'-Resumen-Productos-formNew.php');
        /************************************/
        // Si no hay resultados
        } else {
            // Busco errores de la consulta
            $result = $this->mergeResponses([$rowData,$arrBodegas,$arrProductos,$arrTipoMov,$arrPosicion]);
            // Despliegue de errores
            $this->showError(2, $f3, $result);
        }
    }

    /*******************************************************************/
    // Actualizar Listar
    /*******************************************************************/
    public function UpdateList($f3, $params, $idTipoIngreso){

        /************************************/
        // Se no existe el ID
        if (!isset($params['id'])) {
            Response::error('Registro ID inexistente', 400);
        }

        /************************************/
        // Se obtiene el ID
        $MovimientoID = $this->Codification->encryptDecrypt('decrypt', $params['id']);
        // Se verifica
        if (!$this->isValidDecrypted($MovimientoID, 'id')) {
            Response::error('Registro inválido', 400);
        }

        /************************************/
        // Se verifica movimiento
        $TipoDocs = $this->TipoIngreso($idTipoIngreso);

        /************************************/
        // Carga incremental: offset y tamaño de bloque (N_MaxItems + 1 fila para saber si hay más)
        $page = $this->getPageParams();

        /************************************/
        // Se genera la query
        $query = [
            'data'    => '
                bodegas_movimientos_productos.idExistencia,
                core_estados_ingreso.Nombre AS TipoMovimiento,
                bodegas_listado.Nombre AS Bodega,
                productos_listado.Nombre AS ProductoNombre,
                bodegas_movimientos_productos.Number AS ProductoCantidad,
                bodegas_posiciones.Codigo AS Posicion,
                core_unidades_medida.Nombre AS UnidadMedida',
            'table'   => 'bodegas_movimientos_productos',
            'join'    => '
                LEFT JOIN core_estados_ingreso  ON core_estados_ingreso.idEstadoIngreso  = bodegas_movimientos_productos.idEstadoIngreso
                LEFT JOIN bodegas_listado       ON bodegas_listado.idBodegas             = bodegas_movimientos_productos.idBodegas
                LEFT JOIN productos_listado     ON productos_listado.idProducto          = bodegas_movimientos_productos.idProducto
                LEFT JOIN bodegas_posiciones    ON bodegas_posiciones.idPosicion         = bodegas_movimientos_productos.idPosicion
                LEFT JOIN core_unidades_medida  ON core_unidades_medida.idUniMed         = productos_listado.idUniMed',
            'where'   => 'bodegas_movimientos_productos.idMovimiento = ?',
            'params'  => [$MovimientoID['data']],
            'group'   => '',
            'having'  => '',
            'order'   => 'bodegas_movimientos_productos.idExistencia ASC',
            'limit'   => $page['limit']
        ];
        // Preparo los datos
        $xParams      = ['query' => $query];
        // Ejecuto la query
        $arrProductos = $this->Base_GetList($xParams);

        /*******************************************************************/
        /*                         Imprimir Datos                          */
        /*******************************************************************/
        // Si hay resultados
        if ($arrProductos['status'] === true) {

            /************************************/
            // Se recorta la fila extra y se calcula si quedan más datos
            $more = $this->sliceMore($arrProductos['data'], $page);

            /************************************/
            // Datos enviados a la pagina
            $f3->data = [
                /*===========  Datos del usuario ===========*/
                'UserData'      => $this->getUserData($f3),
                'UserAccess'    => $this->getArrLevel($f3, $TipoDocs['tsrxName']),
                /*===========   Funcionalidad   ===========*/
                'Fnc_Codification'    => $this->Codification,
                'Fnc_DataNumbers'     => $this->DataNumbers,
                /*=========== Datos Consultados ===========*/
                'arrProductos' => $more['rows'],
                'hasMore' => $more['hasMore'],
                'nextOffset' => $more['next'],
                'moreId' => $params['id'],
                'idTipoIngreso'   => $idTipoIngreso,
            ];

            /************************************/
            // Se instancia la vista
            // Fragmento (solo filas) para la carga incremental, o tabla completa
            if ($page['fragment']) {
                header('X-Has-More: '.($more['hasMore'] ? '1' : '0'));
                header('X-Next-Offset: '.$more['next']);
                $this->showVista(2, $this->returnRutaVista(__DIR__, 'app').'/'.$this->controllerName.'-Resumen-Productos-UpdateListRows.php');
            } else {
                $this->showVista(2, $this->returnRutaVista(__DIR__, 'app').'/'.$this->controllerName.'-Resumen-Productos-UpdateList.php');
            }
        /************************************/
        // Si no hay resultados
        } else {
            // Busco errores de la consulta
            $result = $this->mergeResponses([$arrProductos]);
            // Despliegue de errores
            $this->showError(2, $f3, $result);
        }
    }

    /*******************************************************************/
    // Editar
    /*******************************************************************/
    public function GetID($f3, $params, $idTipoIngreso){

        /************************************/
        // Se no existe el ID
        if (!isset($params['id'])) {
            Response::error('Registro ID inexistente', 400);
        }

        /************************************/
        // Se obtiene el ID
        $ExistenciaID = $this->Codification->encryptDecrypt('decrypt', $params['id']);
        // Se verifica
        if (!$this->isValidDecrypted($ExistenciaID, 'id')) {
            Response::error('Registro inválido', 400);
        }

        /************************************/
        // Se verifica movimiento
        $TipoDocs = $this->TipoIngreso($idTipoIngreso);

        /************************************/
        // Se genera la query
        $query = [
            'data'    => '
                bodegas_movimientos_productos.idExistencia,
                bodegas_movimientos_productos.idMovimiento,
                bodegas_movimientos_productos.idEstadoIngreso,
                bodegas_movimientos_productos.idBodegas,
                bodegas_movimientos_productos.idPosicion,
                bodegas_movimientos_productos.idProducto,
                bodegas_movimientos_productos.Number,
                core_estados_ingreso.Nombre AS TipoMovimiento,
                bodegas_listado.Nombre AS Bodega,
                bodegas_posiciones.Codigo AS Posicion,
                productos_listado.Nombre AS ProductoNombre',
            'table'   => 'bodegas_movimientos_productos',
            'join'    => '
                LEFT JOIN core_estados_ingreso  ON core_estados_ingreso.idEstadoIngreso  = bodegas_movimientos_productos.idEstadoIngreso
                LEFT JOIN bodegas_listado       ON bodegas_listado.idBodegas             = bodegas_movimientos_productos.idBodegas
                LEFT JOIN bodegas_posiciones    ON bodegas_posiciones.idPosicion         = bodegas_movimientos_productos.idPosicion
                LEFT JOIN productos_listado     ON productos_listado.idProducto          = bodegas_movimientos_productos.idProducto',
            'where'   => 'bodegas_movimientos_productos.idExistencia = ?',
            'params'  => [$ExistenciaID['data']],
            'group'   => '',
            'having'  => '',
            'order'   => ''
        ];
        // Preparo los datos
        $xParams = ['query' => $query];
        // Ejecuto la query
        $rowData = $this->Base_GetByID($xParams);

        /************************************/
        // Se genera la query (posiciones de la bodega de la linea)
        $arrPosicion = ['status' => true, 'data' => [], 'error' => ''];
        if ($rowData['status'] === true && !empty($rowData['data']['idBodegas'])) {
            $query = [
                'data'    => 'bodegas_posiciones.idPosicion AS ID, bodegas_posiciones.Codigo AS Nombre',
                'table'   => 'bodegas_posiciones',
                'join'    => '',
                'where'   => 'bodegas_posiciones.idBodegas = ?',
                'params'  => [$rowData['data']['idBodegas']],
                'group'   => '',
                'having'  => '',
                'order'   => 'bodegas_posiciones.Codigo ASC',
                'limit'   => ConfigAPP::APP["N_MaxItems"]
            ];
            // Preparo los datos
            $xParams      = ['query' => $query];
            // Ejecuto la query
            $arrPosicion = $this->Base_GetList($xParams);
        }

        /*******************************************************************/
        /*                         Imprimir Datos                          */
        /*******************************************************************/
        // Si hay resultados
        if ($rowData['status'] === true && $arrPosicion['status'] === true) {

            /************************************/
            // Datos enviados a la pagina
            $f3->data = [
                /*===========  Datos del usuario ===========*/
                'UserData'      => $this->getUserData($f3),
                'UserAccess'    => $this->getArrLevel($f3, $TipoDocs['tsrxName']),
                /*===========   Funcionalidad   ===========*/
                'Fnc_FormInputs'    => $this->FormInputs,
                'Fnc_Codification'  => $this->Codification,
                'Fnc_DataNumbers'   => $this->DataNumbers,
                /*=========== Datos Consultados ===========*/
                'rowData'       => $rowData['data'],
                'arrPosicion'   => $arrPosicion['data'],
            ];

            /************************************/
            // Se instancia la vista
            $this->showVista(2, $this->returnRutaVista(__DIR__, 'app').'/'.$this->controllerName.'-Resumen-Productos-formEdit.php');
        /************************************/
        // Si no hay resultados
        } else {
            // Busco errores de la consulta
            $result = $this->mergeResponses([$rowData,$arrPosicion]);
            // Despliegue de errores
            $this->showError(2, $f3, $result);
        }
    }

    /******************************************************************************/
    /*                                  DATOS                                     */
    /******************************************************************************/
    /*******************************************************************/
    // Crear producto asociado a un movimiento.
    /*******************************************************************/
    public function Insert() {

        /************************************/
        // Validación del método HTTP
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            Response::error('Error en el Request Method', 405);
        }

        /************************************/
        // Se llama al movimiento de materiales
        $Response = $this->insertMov($_POST);

        /************************************/
        // Si falla la la ejecucion, se muestra alerta
        if($Response['code'] != 200){
            Response::error($Response['message'], $Response['code'], $Response['error'] ?? '');
        }

        /************************************/
        // Se envía respuesta con código 200 (OK)
        Response::success($Response['data']['data']);

    }

    /*******************************************************************/
    // Editar producto asociado a un movimiento.
    /*******************************************************************/
    public function Update(): void {

        /************************************/
        // Validación del método HTTP
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            Response::error('Error en el Request Method', 405);
        }

        /************************************/
        // Se llama al movimiento de materiales
        $Response = $this->updateMov($_POST);

        /************************************/
        // Si falla la la ejecucion, se muestra alerta
        if($Response['code'] != 200){
            Response::error($Response['message'], $Response['code'], $Response['error'] ?? '');
        }

        /************************************/
        // Se envía respuesta con código 200 (OK)
        Response::success($Response['data']['data']);

    }

    /*******************************************************************/
    // Elimina un producto del movimiento y revierte su stock.
    /*******************************************************************/
    public function Delete(): void {

        /************************************/
        // Validación del método HTTP
        if ($_SERVER['REQUEST_METHOD'] !== 'DELETE') {
            Response::error('Error en el Request Method', 405);
        }

        /************************************/
        // Obtener datos
        parse_str(file_get_contents('php://input'), $dataDelete);

        /************************************/
        // Se llama al movimiento de materiales
        $Response = $this->deleteMov($dataDelete);

        /************************************/
        // Si falla la la ejecucion, se muestra alerta
        if($Response['code'] != 200){
            Response::error($Response['message'], $Response['code'], $Response['error'] ?? '');
        }

        /************************************/
        // Se envía respuesta con código 200 (OK)
        Response::success($Response['data']['data']);

    }

    /******************************************************************************/
    /*                             EJECUCION OTROS                                */
    /******************************************************************************/
    /*******************************************************************/
    // Crear producto asociado a un movimiento.
    /*******************************************************************/
    public function insertMov($PostData, $NewDBConn = null): array {

        /************************************/
        // Verifico si se ejecuta otro hilo
        $DBConn = $NewDBConn ?? $this->getDBConn();

        /*******************************************************************/
        // Valores
        /*******************************************************************/
        $idMovimiento    = (int)($PostData['idMovimiento'] ?? 0);
        $idEstadoIngreso = (int)($PostData['idEstadoIngreso'] ?? 0);
        $idBodega        = (int)($PostData['idBodegas'] ?? 0);
        $idPosicion      = (int)($PostData['idPosicion'] ?? 0);
        $idProducto      = (int)($PostData['idProducto'] ?? 0);
        // Normalizacion coma decimal (formato chileno): (float) solo entiende punto
        $cantidad        = (float)str_replace(',', '.', ($PostData['Number'] ?? 0));

        /*******************************************************************/
        // Validaciones
        /*******************************************************************/
        // 1. Validar que el movimiento existe
        /************************************/
        $queryMov = [
            'data'    => 'idMovimiento,idBodegasIngreso,idBodegasEgreso,idEstadoIngreso',
            'table'   => 'bodegas_movimientos',
            'where'   => 'idMovimiento = ?',
            'params'  => [$idMovimiento],
            'group'   => '',
            'having'  => '',
            'order'   => '',
            'limit'   => 1
        ];
        $xParamsMov = ['query' => $queryMov];
        if ($NewDBConn !== null) { $xParamsMov['newBDConn'] = $NewDBConn; }
        $RowMov = $this->Base_GetByID($xParamsMov);
        /************************************/
        if ($RowMov['status'] !== true || empty($RowMov['data'])) {
            return ['code' => 400, 'message' => 'Movimiento inexistente'];
        }
        $dataMov = $RowMov['data'];
        /************************************/
        // 2. Validar que el movimiento tiene estado válido (1=Ingreso, 2=Egreso, 3=Traspaso)
        /************************************/
        if (!in_array($idEstadoIngreso, [1, 2, 3], true)) {
            return ['code' => 400, 'message' => 'Tipo de movimiento inválido'];
        }
        /************************************/
        // 3. Validar que la bodega corresponde al movimiento
        /************************************/
        $idBodegaValida = false;
        if ($idEstadoIngreso === 1) {
            // Ingreso: la bodega debe ser la de idBodegasIngreso
            if ($idBodega === $dataMov['idBodegasIngreso']) {
                $idBodegaValida = true;
            }
        } elseif ($idEstadoIngreso === 2) {
            // Egreso: la bodega debe ser la de idBodegasEgreso
            if ($idBodega === $dataMov['idBodegasEgreso']) {
                $idBodegaValida = true;
            }
        } elseif ($idEstadoIngreso === 3) {
            // Traspaso: la bodega debe ser una de las dos bodegas (ingreso o egreso)
            if ($idBodega === $dataMov['idBodegasIngreso'] || $idBodega === $dataMov['idBodegasEgreso']) {
                $idBodegaValida = true;
            }
        }
        if (!$idBodegaValida) {
            return ['code' => 400, 'message' => 'La bodega indicada no corresponde al movimiento'];
        }
        /************************************/
        // Traspaso: el movimiento debe tener bodega de origen (egreso) y destino (ingreso) distintas
        $idBodegaIngresoMov = (int)($dataMov['idBodegasIngreso'] ?? 0);
        $idBodegaEgresoMov  = (int)($dataMov['idBodegasEgreso'] ?? 0);
        if ($idEstadoIngreso === 3) {
            if ($idBodegaIngresoMov <= 0 || $idBodegaEgresoMov <= 0) {
                return ['code' => 400, 'message' => 'Debe indicar las bodegas de origen y destino'];
            }
            if ($idBodegaIngresoMov === $idBodegaEgresoMov) {
                return ['code' => 400, 'message' => 'La bodega de origen y destino no pueden ser iguales'];
            }
        }
        /************************************/
        // 4. Validaciones básicas previas (mantener las existentes)
        /************************************/
        if ($idMovimiento <= 0) {                           return ['code' => 400, 'message' => 'Movimiento inválido'];}
        if (!in_array($idEstadoIngreso, [1, 2, 3], true)) { return ['code' => 400, 'message' => 'Tipo de movimiento inválido'];}
        if ($idBodega <= 0) {                               return ['code' => 400, 'message' => 'Debe indicar una bodega válida'];}
        if ($idProducto <= 0) {                             return ['code' => 400, 'message' => 'Producto inválido'];}
        if ($cantidad <= 0) {                               return ['code' => 400, 'message' => 'La cantidad debe ser mayor que cero'];}
        /************************************/
        // La posición es opcional, pero si se indica debe existir y ser de la bodega
        if ($idPosicion > 0 && !$this->existePosicionEnBodega($idPosicion, $idBodega, $DBConn)) {
            return ['code' => 400, 'message' => 'La posición indicada no existe o no pertenece a la bodega seleccionada'];
        }

        /************************************/
        // Se inicia la transacción solo si corresponde
        if($NewDBConn === null){
            $this->Base_transactionBegin(['newBDConn' => $DBConn]);
        }

        /************************************/
        // Se bloquea el producto para serializar escrituras concurrentes de
        // stock (el stock se lee y se recalcula en PHP: SELECT previo)
        $lockProd = $this->lockRowsForUpdate('productos_listado', 'idProducto', [$idProducto], $DBConn);
        /************************************/
        // Si falla la ejecucion, se revierte de inmediato
        if ($lockProd['status'] === false) {
            // Se revierte la transaccion activa (no-op si no hay transaccion)
            $this->Base_transactionRollback(['newBDConn' => $DBConn]);
            // Se reporta el error
            return ['code' => 500, 'message' => 'Error al operar con la Base de Datos', 'error' => $lockProd['error'] ?? ''];
        }

        /************************************/
        // Ejecucion
        try {

            /*******************************************************************/
            // Insertar producto del movimiento
            /*******************************************************************/
            // Ingreso/Egreso: una fila. Traspaso (3): par de filas como createMov
            // (egreso 2 en la bodega de origen + ingreso 1 en la de destino).
            // La posición solo aplica a la fila de la bodega indicada.
            $filasMov = ($idEstadoIngreso === 3)
                ? [
                    ['idEstadoIngreso' => 2, 'idBodegas' => $idBodegaEgresoMov],
                    ['idEstadoIngreso' => 1, 'idBodegas' => $idBodegaIngresoMov],
                ]
                : [
                    ['idEstadoIngreso' => $idEstadoIngreso, 'idBodegas' => $idBodega],
                ];
            foreach ($filasMov as $filaMov) {
                // Se crean los datos
                $arrTareas = [
                    'idMovimiento'    => $idMovimiento,
                    'idEstadoIngreso' => $filaMov['idEstadoIngreso'],
                    'idBodegas'       => $filaMov['idBodegas'],
                    'idPosicion'      => ($idPosicion > 0 && $filaMov['idBodegas'] === $idBodega) ? $idPosicion : '',
                    'idProducto'      => $idProducto,
                    'Number'          => $cantidad
                ];
                /************************************/
                // Se genera la query
                $query = [
                    'data'      => 'idMovimiento,idEstadoIngreso,idBodegas,idPosicion,idProducto,Number',
                    'required'  => 'idMovimiento,idEstadoIngreso,idBodegas,idProducto,Number',
                    'unique'    => '',
                    'encode'    => '',
                    'table'     => 'bodegas_movimientos_productos',
                    'Post'      => $arrTareas
                ];
                /************************************/
                // Se genera el chequeo
                $DataCheck = $this->dataCheck_1($arrTareas);
                // Preparo los datos
                $xParams  = ['DataCheck' => $DataCheck, 'query' => $query, 'newBDConn' => $DBConn];
                // Ejecuto la query
                $Response = $this->Base_insert($xParams);

                /************************************/
                // Si falla la ejecucion, se revierte de inmediato
                if ($Response['status'] === false) {
                    // Se revierte la transaccion activa (no-op si no hay transaccion)
                    $this->Base_transactionRollback(['newBDConn' => $DBConn]);
                    // Se reporta el error
                    return ['code' => 500, 'message' => 'Error al operar con la Base de Datos', 'error' => $Response['error'] ?? ''];
                }
            }

            /*******************************************************************/
            // Obtener stock actual
            /*******************************************************************/
            // Variable (traspaso: Cantidad = destino/ingreso, CantidadOrigen = origen/egreso)
            $campoStock = ', bodegas_productos_stocks.Cantidad_idBodegas_' . $idBodega . ' AS Cantidad';
            if ($idEstadoIngreso === 3) {
                $campoStock  = ', bodegas_productos_stocks.Cantidad_idBodegas_' . $idBodegaIngresoMov . ' AS Cantidad';
                $campoStock .= ', bodegas_productos_stocks.Cantidad_idBodegas_' . $idBodegaEgresoMov . ' AS CantidadOrigen';
            }
            //Se consultan los stocks
            $query = [
                'data'    => '
                    bodegas_productos_stocks.idStocks,
                    bodegas_productos_stocks.idProducto,
                    productos_listado.Nombre AS Producto'
                    .$campoStock,
                'table'   => 'bodegas_productos_stocks',
                'join'    => 'LEFT JOIN productos_listado ON productos_listado.idProducto = bodegas_productos_stocks.idProducto',
                'where'   => 'bodegas_productos_stocks.idProducto = ?',
                'params'  => [$idProducto],
                'group'   => '',
                'having'  => '',
                'order'   => 'bodegas_productos_stocks.idProducto ASC',
                'limit'   => ConfigAPP::APP["N_MaxItems"]
            ];
            // Preparo los datos
            $xParams   = ['query' => $query, 'newBDConn' => $DBConn];
            // Ejecuto la query
            $arrStocks = $this->Base_GetList($xParams);

            /************************************/
            // Si falla la ejecucion, se revierte de inmediato
            if ($arrStocks['status'] === false) {
                // Se revierte la transaccion activa (no-op si no hay transaccion)
                $this->Base_transactionRollback(['newBDConn' => $DBConn]);
                // Se reporta el error
                return ['code' => 500, 'message' => 'Error al consultar el stock', 'error' => $arrStocks['error'] ?? ''];
            }

            /*******************************************************************/
            // Preparar stock
            /*******************************************************************/
            $idStocks        = null;
            $stockActual     = 0;
            $stockOrigen     = 0;
            $ProductoNombre  = null;

            if (!empty($arrStocks['data'])) {
                $stock          = $arrStocks['data'][0];
                $idStocks       = $stock['idStocks'] ?? null;
                $stockActual    = (float)($stock['Cantidad'] ?? 0);
                $stockOrigen    = (float)($stock['CantidadOrigen'] ?? 0);
                $ProductoNombre = ($stock['Producto'] ?? 'Producto ID '.$idProducto);
            }

            /*******************************************************************/
            // Traspaso (3): resta en la bodega de egreso (origen) y suma en la de ingreso (destino)
            /*******************************************************************/
            if ($idEstadoIngreso === 3) {
                // Validar stock del origen
                if ($cantidad > $stockOrigen) {
                    // Se revierte la transaccion activa (no-op si no hay transaccion)
                    $this->Base_transactionRollback(['newBDConn' => $DBConn]);
                    // Se reporta el error
                    return ['code' => 400, 'message' => 'Stock insuficiente para realizar el traspaso del producto ' . $ProductoNombre . ' ('.$stockOrigen.' Actual)'];
                }
                // Actualizar / crear stock de ambas bodegas
                $bodegasMovimiento    = new bodegasMovimiento();
                $guardarStockTraspaso = $bodegasMovimiento->guardarStockTraspaso($idStocks, $idProducto, $idBodegaIngresoMov, $stockActual + $cantidad, $idBodegaEgresoMov, $stockOrigen - $cantidad, $DBConn);
                if($guardarStockTraspaso['code'] != 200){
                    // Se revierte la transaccion activa (no-op si no hay transaccion)
                    $this->Base_transactionRollback(['newBDConn' => $DBConn]);
                    // Se reporta el error
                    return $guardarStockTraspaso;
                }
                // Confirmar transacción solo si corresponde
                if($NewDBConn === null){
                    $ResponseCommit = $this->Base_transactionCommit(['newBDConn' => $DBConn]);
                    if ($ResponseCommit['status'] === false) {
                        // Se revierte la transaccion activa (no-op si no hay transaccion)
                        $this->Base_transactionRollback(['newBDConn' => $DBConn]);
                        // Se reporta el error
                        return ['code' => 500, 'message' => 'Error al operar con la Base de Datos', 'error' => $ResponseCommit['error'] ?? ''];
                    }
                }
                // Retorno los datos
                return ['code' => 200, 'data' => $Response];
            }

            /*******************************************************************/
            // Calcular nuevo stock (Ingreso/Egreso)
            /*******************************************************************/
            $nuevoStock = match ($idEstadoIngreso) {
                1 => $stockActual + $cantidad,
                2 => $stockActual - $cantidad,
                default => throw new \LogicException('Tipo de movimiento no soportado: ' . $idEstadoIngreso)
            };

            /*******************************************************************/
            // Validar stock para egreso
            /*******************************************************************/
            if ($idEstadoIngreso === 2 && $nuevoStock < 0) {
                // Se revierte la transaccion activa (no-op si no hay transaccion)
                $this->Base_transactionRollback(['newBDConn' => $DBConn]);
                // Se reporta el error
                return ['code' => 400, 'message' => 'Stock insuficiente para el producto ' . $ProductoNombre . ' ('.$stockActual.' Actual)'];
            }

            /*******************************************************************/
            // Actualizar / crear stock
            /*******************************************************************/
            $bodegasMovimiento = new bodegasMovimiento();
            $guardarStock      = $bodegasMovimiento->guardarStock($idStocks, $idProducto, $idBodega, $nuevoStock, $DBConn);
            if($guardarStock['code'] != 200){
                // Se revierte la transaccion activa (no-op si no hay transaccion)
                $this->Base_transactionRollback(['newBDConn' => $DBConn]);
                // Se reporta el error
                return $guardarStock;
            }

            /************************************/
            // Confirmar transacción solo si corresponde
            if($NewDBConn === null){
                /************************************/
                // Confirmar transacción
                $ResponseCommit = $this->Base_transactionCommit(['newBDConn' => $DBConn]);

                /************************************/
                // Si falla la la ejecucion, se revierte de inmediato
                if ($ResponseCommit['status'] === false) {
                    // Se revierte la transaccion activa (no-op si no hay transaccion)
                    $this->Base_transactionRollback(['newBDConn' => $DBConn]);
                    // Se reporta el error
                    return ['code' => 500, 'message' => 'Error al operar con la Base de Datos', 'error' => $ResponseCommit['error'] ?? ''];
                }
            }

            /************************************/
            // Retorno los datos
            return ['code' => 200, 'data' => $Response];

        } catch (\Throwable $e) {

            /************************************/
            // Se revierte toda la operación ante cualquier error
            // Se revierte la transaccion activa (no-op si no hay transaccion)
            $this->Base_transactionRollback(['newBDConn' => $DBConn]);
            // Se reporta el error
            return ['code' => 500, 'message' => 'Error al operar con la Base de Datos', 'error' => $e->getMessage() ?? ''];

        }
    }

    /*******************************************************************/
    // Editar producto asociado a un movimiento.
    /*******************************************************************/
    public function updateMov($PostData, $NewDBConn = null): array {

        /************************************/
        // Verifico si se ejecuta otro hilo
        $DBConn = $NewDBConn ?? $this->getDBConn();

        /*******************************************************************/
        // Valores
        /*******************************************************************/
        $idExistencia     = (int)($PostData['idExistencia'] ?? 0);
        $idMovimiento     = (int)($PostData['idMovimiento'] ?? 0);
        $idEstadoIngreso  = (int)($PostData['idEstadoIngreso'] ?? 0);
        $idBodega         = (int)($PostData['idBodegas'] ?? 0);
        $idPosicion       = (int)($PostData['idPosicion'] ?? 0);
        $idProducto       = (int)($PostData['idProducto'] ?? 0);
        // Normalizacion coma decimal (formato chileno): (float) solo entiende punto
        $cantidadNueva    = (float)str_replace(',', '.', ($PostData['Number'] ?? 0));

        /************************************/
        // Validación adicional: verificar que el registro pertenezca al movimiento
        /************************************/
        $queryCheck = [
            'data'   => 'idMovimiento,idEstadoIngreso,Number,idBodegas,idProducto',
            'table'  => 'bodegas_movimientos_productos',
            'where'  => 'idExistencia = ?',
            'params' => [$idExistencia],
        ];
        /************************************/
        // Preparo los datos
        $xParamsCheck = ['query' => $queryCheck, 'newBDConn' => $DBConn];
        // Ejecuto la query
        $arrCheck = $this->Base_GetList($xParamsCheck);
        // Verificacion
        if ($arrCheck['status'] === false || empty($arrCheck['data'])) {
            return ['code' => 400, 'message' => 'Registro inválido o no pertenece al movimiento'];
        }
        // Se verifica que el registro pertenece al movimiento
        $idMovimientoDB = (int)$arrCheck['data'][0]['idMovimiento'];
        if ($idMovimientoDB !== $idMovimiento) {
            return ['code' => 400, 'message' => 'El registro no pertenece al movimiento especificado'];
        }
        /************************************/
        // Validar NumberOld contra la base de datos
        /************************************/
        $numberOldBD = (float)str_replace(',', '.', $arrCheck['data'][0]['Number'] ?? 0);
        if (abs($numberOldBD - (float)str_replace(',', '.', ($PostData['NumberOld'] ?? 0))) > 0.01) {
            return ['code' => 400, 'message' => 'Datos modificados fuera de sesión. Actualice la página e intente nuevamente.'];
        }
        $cantidadAnterior = $numberOldBD;
        /************************************/
        // Recuperar datos originales del producto (bodega y producto anteriores)
        /************************************/
        $idBodegaOrig   = (int)$arrCheck['data'][0]['idBodegas'];
        $idProductoOrig = (int)$arrCheck['data'][0]['idProducto'];
        $numberOldOrig  = (float)$arrCheck['data'][0]['Number'];

        /************************************/
        // Bandera para indicar si se debe revertir stock en origen
        /************************************/
        $moverBodegaProducto = ($idBodegaOrig != $idBodega || $idProductoOrig != $idProducto);

        /*******************************************************************/
        // Validaciones
        /*******************************************************************/
        if ($moverBodegaProducto) {                       return ['code' => 400, 'message' => 'Se cambio la bodega o producto'];}
        if ($idExistencia <= 0) {                         return ['code' => 400, 'message' => 'Registro inválido'];}
        if ($idMovimiento <= 0) {                         return ['code' => 400, 'message' => 'Movimiento inválido'];}
        if (!in_array($idEstadoIngreso, [1, 2, 3], true)) { return ['code' => 400, 'message' => 'Tipo de movimiento inválido'];}
        if ($idBodega <= 0) {                             return ['code' => 400, 'message' => 'Debe indicar una bodega válida'];}
        if ($idProducto <= 0) {                           return ['code' => 400, 'message' => 'Producto inválido'];}
        if ($cantidadNueva <= 0) {                        return ['code' => 400, 'message' => 'La cantidad debe ser mayor que cero'];}
        if ($cantidadAnterior < 0) {                      return ['code' => 400, 'message' => 'La cantidad anterior no es válida'];}
        /************************************/
        // La posición es opcional, pero si se indica debe existir y ser de la bodega
        if ($idPosicion > 0 && !$this->existePosicionEnBodega($idPosicion, $idBodega, $DBConn)) {
            return ['code' => 400, 'message' => 'La posición indicada no existe o no pertenece a la bodega seleccionada'];
        }

        /*******************************************************************/
        // Traspaso (3): la fila editada es una de las dos patas del par
        // (egreso 2 en origen / ingreso 1 en destino); se valida contra el movimiento
        /*******************************************************************/
        $idEstadoFila       = $idEstadoIngreso; // estado que se guarda en la fila (nunca 3)
        $idBodegaIngresoMov = 0;
        $idBodegaEgresoMov  = 0;
        if ($idEstadoIngreso === 3) {
            // Se consulta el movimiento
            $queryMov = [
                'data'    => 'idMovimiento,idBodegasIngreso,idBodegasEgreso',
                'table'   => 'bodegas_movimientos',
                'where'   => 'idMovimiento = ?',
                'params'  => [$idMovimiento],
                'group'   => '',
                'having'  => '',
                'order'   => '',
                'limit'   => 1
            ];
            $xParamsMov = ['query' => $queryMov];
            if ($NewDBConn !== null) { $xParamsMov['newBDConn'] = $NewDBConn; }
            $RowMov = $this->Base_GetByID($xParamsMov);
            if ($RowMov['status'] !== true || empty($RowMov['data'])) {
                return ['code' => 400, 'message' => 'Movimiento inexistente'];
            }
            $idBodegaIngresoMov = (int)($RowMov['data']['idBodegasIngreso'] ?? 0);
            $idBodegaEgresoMov  = (int)($RowMov['data']['idBodegasEgreso'] ?? 0);
            if ($idBodegaIngresoMov <= 0 || $idBodegaEgresoMov <= 0) {
                return ['code' => 400, 'message' => 'Debe indicar las bodegas de origen y destino'];
            }
            if ($idBodegaIngresoMov === $idBodegaEgresoMov) {
                return ['code' => 400, 'message' => 'La bodega de origen y destino no pueden ser iguales'];
            }
            // La fila debe ser la pata de ingreso (destino) o la de egreso (origen) del traspaso
            $idEstadoFila = (int)$arrCheck['data'][0]['idEstadoIngreso'];
            if (!(($idEstadoFila === 1 && $idBodega === $idBodegaIngresoMov) || ($idEstadoFila === 2 && $idBodega === $idBodegaEgresoMov))) {
                return ['code' => 400, 'message' => 'El registro no corresponde a una pata del traspaso'];
            }
        }

        /*******************************************************************/
        // Calcular diferencia
        /*******************************************************************/
        $diferencia = $cantidadNueva - $cantidadAnterior;

        /************************************/
        // Se inicia la transacción solo si corresponde
        if($NewDBConn === null){
            $this->Base_transactionBegin(['newBDConn' => $DBConn]);
        }

        /************************************/
        // Se bloquea el producto para serializar escrituras concurrentes de
        // stock (el stock se lee y se recalcula en PHP: SELECT previo)
        $lockProd = $this->lockRowsForUpdate('productos_listado', 'idProducto', [$idProducto], $DBConn);
        /************************************/
        // Si falla la ejecucion, se revierte de inmediato
        if ($lockProd['status'] === false) {
            // Se revierte la transaccion activa (no-op si no hay transaccion)
            $this->Base_transactionRollback(['newBDConn' => $DBConn]);
            // Se reporta el error
            return ['code' => 500, 'message' => 'Error al operar con la Base de Datos', 'error' => $lockProd['error'] ?? ''];
        }

        /************************************/
        // Ejecucion
        try {

            /*******************************************************************/
            // Actualizar detalle del movimiento
            /*******************************************************************/
            // Se crean los datos
            $arrTareas = [
                'idExistencia'    => $idExistencia,
                'idMovimiento'    => $idMovimiento,
                'idEstadoIngreso' => $idEstadoFila,
                'idBodegas'       => $idBodega,
                'idPosicion'      => ($idPosicion > 0) ? $idPosicion : '',
                'idProducto'      => $idProducto,
                'Number'          => $cantidadNueva
            ];
            /************************************/
            // Se genera la query
            $query = [
                'data'      => 'idExistencia,idMovimiento,idEstadoIngreso,idBodegas,idPosicion,idProducto,Number',
                'required'  => 'idExistencia,idMovimiento,idEstadoIngreso,idBodegas,idProducto,Number',
                'unique'    => '',
                'encode'    => '',
                'table'     => 'bodegas_movimientos_productos',
                'where'     => 'idExistencia',
                'Post'      => $arrTareas
            ];
            /************************************/
            // Se genera el chequeo
            $DataCheck = $this->DataCheck_1($arrTareas);
            // Preparo los datos
            $xParams  = ['DataCheck' => $DataCheck, 'query' => $query, 'newBDConn' => $DBConn];
            // Ejecuto la query
            $Response = $this->Base_update($xParams);

            /************************************/
            // Si falla la ejecucion, se revierte de inmediato
            if ($Response['status'] === false) {
                // Se revierte la transaccion activa (no-op si no hay transaccion)
                $this->Base_transactionRollback(['newBDConn' => $DBConn]);
                // Se reporta el error
                return ['code' => 500, 'message' => 'Error al operar con la Base de Datos', 'error' => $Response['error'] ?? ''];
            }

            /*******************************************************************/
            // Si el formulario envio la posicion vacia, se limpia explicitamente
            // (queryUpdate omite vacios y no pisaria el valor anterior);
            // los llamadores internos que no envian la clave no alteran la posicion
            /*******************************************************************/
            if (array_key_exists('idPosicion', $PostData) && $idPosicion <= 0) {
                /************************************/
                // Consulta
                $ActionSQL = 'UPDATE bodegas_movimientos_productos SET idPosicion = NULL WHERE idExistencia = ?';
                // Preparo los datos
                $xParams = [
                    'query'     => $ActionSQL,
                    'newBDConn' => $this->getDBConn(),
                    'showQuery' => false,
                    'singleRow' => false,
                    'params'    => [$idExistencia],
                ];
                // Ejecuto la query
                $ResponseNull = $this->Base_queryExecute($xParams);

                /************************************/
                // Si falla la ejecucion, se revierte de inmediato
                if ($ResponseNull['status'] === false) {
                    // Se revierte la transaccion activa (no-op si no hay transaccion)
                    $this->Base_transactionRollback(['newBDConn' => $DBConn]);
                    // Se reporta el error
                    return ['code' => 500, 'message' => 'Error al operar con la Base de Datos', 'error' => $ResponseNull['error'] ?? ''];
                }
            }

            /*******************************************************************/
            // Si no cambió la cantidad, no es necesario modificar stock
            /*******************************************************************/
            if ($diferencia == 0) {
                /************************************/
                // Confirmar transacción solo si corresponde
                if($NewDBConn === null){
                    /************************************/
                    // Confirmar transacción
                    $ResponseCommit = $this->Base_transactionCommit(['newBDConn' => $DBConn]);

                    /************************************/
                    // Si falla la la ejecucion, se revierte de inmediato
                    if ($ResponseCommit['status'] === false) {
                        // Se revierte la transaccion activa (no-op si no hay transaccion)
                        $this->Base_transactionRollback(['newBDConn' => $DBConn]);
                        // Se reporta el error
                        return ['code' => 500, 'message' => 'Error al operar con la Base de Datos', 'error' => $ResponseCommit['error'] ?? ''];
                    }
                }

                /************************************/
                // Devuelvo $Response con código 200 (OK)
                return ['code' => 200, 'data' => $Response];
            }

            /*******************************************************************/
            // Obtener stock actual
            /*******************************************************************/
            // Variable (traspaso: Cantidad = destino/ingreso, CantidadOrigen = origen/egreso)
            $campoStock = ', bodegas_productos_stocks.Cantidad_idBodegas_' . $idBodega. ' AS Cantidad';
            if ($idEstadoIngreso === 3) {
                $campoStock  = ', bodegas_productos_stocks.Cantidad_idBodegas_' . $idBodegaIngresoMov . ' AS Cantidad';
                $campoStock .= ', bodegas_productos_stocks.Cantidad_idBodegas_' . $idBodegaEgresoMov . ' AS CantidadOrigen';
            }
            // Se consultan los stocks
            $query = [
                'data'    => '
                    bodegas_productos_stocks.idStocks,
                    bodegas_productos_stocks.idProducto,
                    productos_listado.Nombre AS Producto'
                    .$campoStock,
                'table'   => 'bodegas_productos_stocks',
                'join'    => 'LEFT JOIN productos_listado ON productos_listado.idProducto = bodegas_productos_stocks.idProducto',
                'where'   => 'bodegas_productos_stocks.idProducto = ?',
                'params'  => [$idProducto],
                'group'   => '',
                'having'  => '',
                'order'   => 'bodegas_productos_stocks.idProducto ASC',
                'limit'   => ConfigAPP::APP["N_MaxItems"]
            ];
            // Preparo los datos
            $xParams   = ['query' => $query, 'newBDConn' => $DBConn];
            // Ejecuto la query
            $arrStocks = $this->Base_GetList($xParams);

            /************************************/
            // Si falla la ejecucion, se revierte de inmediato
            if ($arrStocks['status'] === false) {
                // Se revierte la transaccion activa (no-op si no hay transaccion)
                $this->Base_transactionRollback(['newBDConn' => $DBConn]);
                // Se reporta el error
                return ['code' => 500, 'message' => 'Error al consultar el stock', 'error' => $arrStocks['error'] ?? ''];
            }

            /*******************************************************************/
            // Preparar stock
            /*******************************************************************/
            $idStocks        = null;
            $stockActual     = 0;
            $stockOrigen     = 0;
            $ProductoNombre  = null;

            if (!empty($arrStocks['data'])) {
                $stock          = $arrStocks['data'][0];
                $idStocks       = $stock['idStocks'] ?? null;
                $stockActual    = (float)($stock['Cantidad'] ?? 0);
                $stockOrigen    = (float)($stock['CantidadOrigen'] ?? 0);
                $ProductoNombre = ($stock['Producto'] ?? 'Producto ID '.$idProducto);
            }

            /*******************************************************************/
            // Traspaso (3): revierte el efecto previo y aplica el nuevo con la diferencia
            // (origen/egreso -= diferencia, destino/ingreso += diferencia)
            /*******************************************************************/
            if ($idEstadoIngreso === 3) {
                $nuevoStockDestino = $stockActual + $diferencia;
                $nuevoStockOrigen  = $stockOrigen - $diferencia;
                // Validar stock (origen y destino no pueden quedar negativos)
                if ($nuevoStockOrigen < 0 || $nuevoStockDestino < 0) {
                    // Se revierte la transaccion activa (no-op si no hay transaccion)
                    $this->Base_transactionRollback(['newBDConn' => $DBConn]);
                    // Se reporta el error
                    return ['code' => 400, 'message' => 'Stock insuficiente para modificar el traspaso del producto ' . $ProductoNombre . ' ('.$stockOrigen.' Actual en origen)'];
                }

                // Se localiza la fila contraparte del par (misma cantidad previa, estado y bodega opuestos)
                $esFilaIngreso = ($idEstadoFila === 1);
                $query = [
                    'data'    => 'idExistencia',
                    'table'   => 'bodegas_movimientos_productos',
                    'join'    => '',
                    'where'   => 'idMovimiento = ? AND idProducto = ? AND idEstadoIngreso = ? AND idBodegas = ? AND Number = ? AND idExistencia != ?',
                    'params'  => [$idMovimiento, $idProducto, ($esFilaIngreso ? 2 : 1), ($esFilaIngreso ? $idBodegaEgresoMov : $idBodegaIngresoMov), $cantidadAnterior, $idExistencia],
                    'group'   => '',
                    'having'  => '',
                    'order'   => 'idExistencia ASC',
                    'limit'   => 1
                ];
                $xParams    = ['query' => $query, 'newBDConn' => $DBConn];
                $arrPareja  = $this->Base_GetList($xParams);
                if ($arrPareja['status'] === false) {
                    $this->Base_transactionRollback(['newBDConn' => $DBConn]);
                    return ['code' => 500, 'message' => 'Error al operar con la Base de Datos', 'error' => $arrPareja['error'] ?? ''];
                }
                if (empty($arrPareja['data'])) {
                    $this->Base_transactionRollback(['newBDConn' => $DBConn]);
                    return ['code' => 400, 'message' => 'No se encontró la fila contraparte del traspaso'];
                }

                // Se actualiza la cantidad de la fila contraparte
                $arrTareasPar = [
                    'idExistencia'    => (int)$arrPareja['data'][0]['idExistencia'],
                    'idMovimiento'    => $idMovimiento,
                    'idEstadoIngreso' => ($esFilaIngreso ? 2 : 1),
                    'idBodegas'       => ($esFilaIngreso ? $idBodegaEgresoMov : $idBodegaIngresoMov),
                    'idProducto'      => $idProducto,
                    'Number'          => $cantidadNueva
                ];
                $query = [
                    'data'      => 'idExistencia,idMovimiento,idEstadoIngreso,idBodegas,idProducto,Number',
                    'required'  => 'idExistencia,idMovimiento,idEstadoIngreso,idBodegas,idProducto,Number',
                    'unique'    => '',
                    'encode'    => '',
                    'table'     => 'bodegas_movimientos_productos',
                    'where'     => 'idExistencia',
                    'Post'      => $arrTareasPar
                ];
                $DataCheckPar = $this->dataCheck_1($arrTareasPar);
                $ResponsePar  = $this->Base_update(['DataCheck' => $DataCheckPar, 'query' => $query, 'newBDConn' => $DBConn]);
                if ($ResponsePar['status'] === false) {
                    $this->Base_transactionRollback(['newBDConn' => $DBConn]);
                    return ['code' => 500, 'message' => 'Error al operar con la Base de Datos', 'error' => $ResponsePar['error'] ?? ''];
                }

                // Actualizar / crear stock de ambas bodegas
                $bodegasMovimiento    = new bodegasMovimiento();
                $guardarStockTraspaso = $bodegasMovimiento->guardarStockTraspaso($idStocks, $idProducto, $idBodegaIngresoMov, $nuevoStockDestino, $idBodegaEgresoMov, $nuevoStockOrigen, $DBConn);
                if($guardarStockTraspaso['code'] != 200){
                    // Se revierte la transaccion activa (no-op si no hay transaccion)
                    $this->Base_transactionRollback(['newBDConn' => $DBConn]);
                    // Se reporta el error
                    return $guardarStockTraspaso;
                }

                // Confirmar transacción solo si corresponde
                if($NewDBConn === null){
                    $ResponseCommit = $this->Base_transactionCommit(['newBDConn' => $DBConn]);
                    if ($ResponseCommit['status'] === false) {
                        // Se revierte la transaccion activa (no-op si no hay transaccion)
                        $this->Base_transactionRollback(['newBDConn' => $DBConn]);
                        // Se reporta el error
                        return ['code' => 500, 'message' => 'Error al operar con la Base de Datos', 'error' => $ResponseCommit['error'] ?? ''];
                    }
                }
                // Retorno los datos
                return ['code' => 200, 'data' => $Response];
            }

            /*******************************************************************/
            // Calcular nuevo stock (Ingreso/Egreso)
            /*******************************************************************/
            $nuevoStock = match ($idEstadoIngreso) {
                1 => $stockActual + $diferencia,
                2 => $stockActual - $diferencia,
                default => throw new \LogicException('Tipo de movimiento no soportado: ' . $idEstadoIngreso)
            };

            /*******************************************************************/
            // Validar stock
            /*******************************************************************/
            if ($idEstadoIngreso === 2 && $nuevoStock < 0) {
                // Se revierte la transaccion activa (no-op si no hay transaccion)
                $this->Base_transactionRollback(['newBDConn' => $DBConn]);
                // Se reporta el error
                return ['code' => 400, 'message' => 'Stock insuficiente para modificar el producto ' . $ProductoNombre . ' ('.$stockActual.' Actual)'];
            }

            /*******************************************************************/
            // Actualizar stock
            /*******************************************************************/
            $bodegasMovimiento = new bodegasMovimiento();
            $guardarStock      = $bodegasMovimiento->guardarStock($idStocks, $idProducto, $idBodega, $nuevoStock, $DBConn);
            if($guardarStock['code'] != 200){
                // Se revierte la transaccion activa (no-op si no hay transaccion)
                $this->Base_transactionRollback(['newBDConn' => $DBConn]);
                // Se reporta el error
                return $guardarStock;
            }

            /************************************/
            // Confirmar transacción solo si corresponde
            if($NewDBConn === null){
                /************************************/
                // Confirmar transacción
                $ResponseCommit = $this->Base_transactionCommit(['newBDConn' => $DBConn]);

                /************************************/
                // Si falla la la ejecucion, se revierte de inmediato
                if ($ResponseCommit['status'] === false) {
                    // Se revierte la transaccion activa (no-op si no hay transaccion)
                    $this->Base_transactionRollback(['newBDConn' => $DBConn]);
                    // Se reporta el error
                    return ['code' => 500, 'message' => 'Error al operar con la Base de Datos', 'error' => $ResponseCommit['error'] ?? ''];
                }
            }

            /************************************/
            // Retorno los datos
            return ['code' => 200, 'data' => $Response];

        } catch (\Throwable $e) {

            /************************************/
            // Se revierte toda la operación ante cualquier error
            // Se revierte la transaccion activa (no-op si no hay transaccion)
            $this->Base_transactionRollback(['newBDConn' => $DBConn]);
            // Se reporta el error
            return ['code' => 500, 'message' => 'Error al operar con la Base de Datos', 'error' => $e->getMessage() ?? ''];

        }

    }

    /*******************************************************************/
    // Elimina un producto del movimiento y revierte su stock.
    /*******************************************************************/
    public function deleteMov($PostData, $NewDBConn = null): array {

        /************************************/
        // Verifico si se ejecuta otro hilo
        $DBConn = $NewDBConn ?? $this->getDBConn();

        /************************************/
        // Se obtiene el ID real del movimiento
        $ExistenciaID = $this->Codification->encryptDecrypt('decrypt', $PostData['idExistencia']);
        // Se verifica
        if (!$this->isValidDecrypted($ExistenciaID, 'id')) {
            return ['code' => 400, 'message' => 'Registro inválido'];
        }

        /************************************/
        // Se inicia la transacción solo si corresponde
        if($NewDBConn === null){
            $this->Base_transactionBegin(['newBDConn' => $DBConn]);
        }

        /************************************/
        // Ejecucion
        try {

            /*******************************************************************/
            // Obtener información del producto antes de eliminarlo
            /*******************************************************************/
            // Consulta
            $query = [
                'data' => 'idExistencia, idMovimiento, idEstadoIngreso, idBodegas, idProducto, Number',
                'table'  => 'bodegas_movimientos_productos',
                'join'   => '',
                'where'  => 'idExistencia = ?',
                'params' => [$ExistenciaID['data']],
                'group'  => '',
                'having' => '',
                'order'  => '',
                'limit'  => 1
            ];
            // Preparo los datos
            $xParams      = ['query' => $query, 'newBDConn' => $DBConn];
            // Ejecuto la query
            $arrProducto = $this->Base_GetList($xParams);

            /************************************/
            // Si falla la ejecucion, se revierte de inmediato
            if ($arrProducto['status'] === false) {
                // Se revierte la transaccion activa (no-op si no hay transaccion)
                $this->Base_transactionRollback(['newBDConn' => $DBConn]);
                // Se reporta el error
                return ['code' => 500, 'message' => 'Error al consultar el producto del movimiento', 'error' => $arrProducto['error'] ?? ''];
            }
            if (empty($arrProducto['data'])) {
                // Se revierte la transaccion activa (no-op si no hay transaccion)
                $this->Base_transactionRollback(['newBDConn' => $DBConn]);
                // Se reporta el error
                return ['code' => 404, 'message' => 'No existe el producto indicado'];
            }

            $producto = $arrProducto['data'][0];

            /*******************************************************************/
            // Se bloquea el producto para serializar escrituras concurrentes de
            // stock (el stock se lee y se recalcula en PHP: SELECT previo).
            // Mejora-sobre-lectura: se lockea apenas se conoce el idProducto.
            /*******************************************************************/
            $lockProd = $this->lockRowsForUpdate('productos_listado', 'idProducto', [$producto['idProducto']], $DBConn);
            /************************************/
            // Si falla la ejecucion, se revierte de inmediato
            if ($lockProd['status'] === false) {
                // Se revierte la transaccion activa (no-op si no hay transaccion)
                $this->Base_transactionRollback(['newBDConn' => $DBConn]);
                // Se reporta el error
                return ['code' => 500, 'message' => 'Error al operar con la Base de Datos', 'error' => $lockProd['error'] ?? ''];
            }

            /*******************************************************************/
            // Normalizar datos
            /*******************************************************************/
            $idMovimiento    = (int)$producto['idMovimiento'];
            $idEstadoIngreso = (int)$producto['idEstadoIngreso'];
            $idBodega        = (int)$producto['idBodegas'];
            $idProducto      = (int)$producto['idProducto'];
            $cantidad        = (float)$producto['Number'];

            /*******************************************************************/
            // Validar producto
            /*******************************************************************/
            if ($idProducto <= 0 || $cantidad <= 0) {
                // Se revierte la transaccion activa (no-op si no hay transaccion)
                $this->Base_transactionRollback(['newBDConn' => $DBConn]);
                // Se reporta el error
                return ['code' => 400, 'message' => 'Los datos del producto no son válidos'];
            }

            if (!in_array($idEstadoIngreso, [1, 2], true)) {
                // Se revierte la transaccion activa (no-op si no hay transaccion)
                $this->Base_transactionRollback(['newBDConn' => $DBConn]);
                // Se reporta el error
                return ['code' => 400, 'message' => 'Estado de movimiento no válido: ' . $idEstadoIngreso];
            }

            if ($idBodega <= 0) {
                // Se revierte la transaccion activa (no-op si no hay transaccion)
                $this->Base_transactionRollback(['newBDConn' => $DBConn]);
                // Se reporta el error
                return ['code' => 400, 'message' => 'La bodega del movimiento no es válida'];
            }

            /*******************************************************************/
            // Se consulta el movimiento para detectar si es un traspaso
            // (bodega de ingreso y de egreso informadas y distintas)
            /*******************************************************************/
            $query = [
                'data'    => 'idMovimiento,idBodegasIngreso,idBodegasEgreso',
                'table'   => 'bodegas_movimientos',
                'where'   => 'idMovimiento = ?',
                'params'  => [$idMovimiento],
                'group'   => '',
                'having'  => '',
                'order'   => '',
                'limit'   => 1
            ];
            $RowMov = $this->Base_GetByID(['query' => $query, 'newBDConn' => $DBConn]);
            /************************************/
            // Si falla la ejecucion, se revierte de inmediato
            if ($RowMov['status'] !== true) {
                // Se revierte la transaccion activa (no-op si no hay transaccion)
                $this->Base_transactionRollback(['newBDConn' => $DBConn]);
                // Se reporta el error
                return ['code' => 500, 'message' => 'Error al consultar el movimiento', 'error' => $RowMov['error'] ?? ''];
            }
            $idBodegaIngresoMov = (int)($RowMov['data']['idBodegasIngreso'] ?? 0);
            $idBodegaEgresoMov  = (int)($RowMov['data']['idBodegasEgreso'] ?? 0);
            $esTraspaso         = ($idBodegaIngresoMov > 0 && $idBodegaEgresoMov > 0 && $idBodegaIngresoMov !== $idBodegaEgresoMov);

            /*******************************************************************/
            // Traspaso (3): se borra el par de filas (egreso 2 en origen + ingreso 1
            // en destino) y se revierte origen (suma) y destino (resta) a la vez
            /*******************************************************************/
            if ($esTraspaso) {

                /************************************/
                // La fila debe ser la pata de ingreso (destino) o la de egreso (origen)
                if (!(($idEstadoIngreso === 1 && $idBodega === $idBodegaIngresoMov) || ($idEstadoIngreso === 2 && $idBodega === $idBodegaEgresoMov))) {
                    // Se revierte la transaccion activa (no-op si no hay transaccion)
                    $this->Base_transactionRollback(['newBDConn' => $DBConn]);
                    // Se reporta el error
                    return ['code' => 400, 'message' => 'El registro no corresponde a una pata del traspaso'];
                }

                /************************************/
                // Se localiza la fila contraparte del par (mismo movimiento y producto, estado y bodega opuestos, misma cantidad)
                $esFilaIngreso = ($idEstadoIngreso === 1);
                $query = [
                    'data'    => 'idExistencia',
                    'table'   => 'bodegas_movimientos_productos',
                    'join'    => '',
                    'where'   => 'idMovimiento = ? AND idProducto = ? AND idEstadoIngreso = ? AND idBodegas = ? AND Number = ? AND idExistencia != ?',
                    'params'  => [$idMovimiento, $idProducto, ($esFilaIngreso ? 2 : 1), ($esFilaIngreso ? $idBodegaEgresoMov : $idBodegaIngresoMov), $cantidad, (int)$producto['idExistencia']],
                    'group'   => '',
                    'having'  => '',
                    'order'   => 'idExistencia ASC',
                    'limit'   => 1
                ];
                $arrPareja = $this->Base_GetList(['query' => $query, 'newBDConn' => $DBConn]);
                if ($arrPareja['status'] === false) {
                    $this->Base_transactionRollback(['newBDConn' => $DBConn]);
                    return ['code' => 500, 'message' => 'Error al operar con la Base de Datos', 'error' => $arrPareja['error'] ?? ''];
                }
                if (empty($arrPareja['data'])) {
                    $this->Base_transactionRollback(['newBDConn' => $DBConn]);
                    return ['code' => 400, 'message' => 'No se encontró la fila contraparte del traspaso'];
                }
                $idExistenciaPar = (int)$arrPareja['data'][0]['idExistencia'];

                /************************************/
                // Se consultan los stocks de ambas bodegas (Cantidad = destino, CantidadOrigen = origen)
                $query = [
                    'data'    => 'idStocks,idProducto,Cantidad_idBodegas_' . $idBodegaIngresoMov . ' AS Cantidad,Cantidad_idBodegas_' . $idBodegaEgresoMov . ' AS CantidadOrigen',
                    'table'   => 'bodegas_productos_stocks',
                    'join'    => '',
                    'where'   => 'idProducto = ?',
                    'params'  => [$idProducto],
                    'group'   => '',
                    'having'  => '',
                    'order'   => 'idProducto ASC',
                    'limit'   => 1
                ];
                $arrStocks = $this->Base_GetList(['query' => $query, 'newBDConn' => $DBConn]);
                if ($arrStocks['status'] === false) {
                    $this->Base_transactionRollback(['newBDConn' => $DBConn]);
                    return ['code' => 500, 'message' => 'Error al consultar el stock', 'error' => $arrStocks['error'] ?? ''];
                }
                if (empty($arrStocks['data']) || empty($arrStocks['data'][0]['idStocks'])) {
                    $this->Base_transactionRollback(['newBDConn' => $DBConn]);
                    return ['code' => 400, 'message' => 'No existe stock para el producto: ' . $idProducto];
                }
                $idStocks    = $arrStocks['data'][0]['idStocks'];
                $stockActual = (float)($arrStocks['data'][0]['Cantidad'] ?? 0);
                $stockOrigen = (float)($arrStocks['data'][0]['CantidadOrigen'] ?? 0);

                /************************************/
                // Reversion: el destino resta lo sumado y el origen suma lo restado
                $nuevoStockDestino = $stockActual - $cantidad;
                $nuevoStockOrigen  = $stockOrigen + $cantidad;
                if ($nuevoStockDestino < 0) {
                    // Se revierte la transaccion activa (no-op si no hay transaccion)
                    $this->Base_transactionRollback(['newBDConn' => $DBConn]);
                    // Se reporta el error
                    return ['code' => 400, 'message' => 'No es posible eliminar el movimiento porque el stock resultante sería negativo para el producto ' . $idProducto];
                }

                /************************************/
                // Se eliminan ambas filas del par
                $arrEliminar = [$PostData, ['idExistencia' => $this->Codification->encryptDecrypt('encrypt', $idExistenciaPar)['data'] ?? '']];
                foreach ($arrEliminar as $PostFila) {
                    $query = [
                        'files'      => '',
                        'table'      => 'bodegas_movimientos_productos',
                        'where'      => 'idExistencia',
                        'SubCarpeta' => '',
                        'Post'       => $PostFila
                    ];
                    $xParams  = ['query' => $query, 'newBDConn' => $DBConn];
                    $Response = $this->Base_delete($xParams);
                    if ($Response['status'] === false) {
                        $this->Base_transactionRollback(['newBDConn' => $DBConn]);
                        return ['code' => 500, 'message' => 'Error al eliminar el producto del movimiento', 'error' => $Response['error'] ?? ''];
                    }
                }

                /************************************/
                // Se revierte el stock de origen y destino
                $bodegasMovimiento    = new bodegasMovimiento();
                $guardarStockTraspaso = $bodegasMovimiento->guardarStockTraspaso($idStocks, $idProducto, $idBodegaIngresoMov, $nuevoStockDestino, $idBodegaEgresoMov, $nuevoStockOrigen, $DBConn);
                if($guardarStockTraspaso['code'] != 200){
                    // Se revierte la transaccion activa (no-op si no hay transaccion)
                    $this->Base_transactionRollback(['newBDConn' => $DBConn]);
                    // Se reporta el error
                    return $guardarStockTraspaso;
                }

                /************************************/
                // Confirmar transacción solo si corresponde
                if($NewDBConn === null){
                    $ResponseCommit = $this->Base_transactionCommit(['newBDConn' => $DBConn]);
                    if ($ResponseCommit['status'] === false) {
                        // Se revierte la transaccion activa (no-op si no hay transaccion)
                        $this->Base_transactionRollback(['newBDConn' => $DBConn]);
                        // Se reporta el error
                        return ['code' => 500, 'message' => 'Error al operar con la Base de Datos', 'error' => $ResponseCommit['error'] ?? ''];
                    }
                }
                // Retorno los datos
                return ['code' => 200, 'data' => $Response];
            }

            /*******************************************************************/
            // Obtener stock actual
            /*******************************************************************/
            // Variables
            $campoStock = 'Cantidad_idBodegas_' . $idBodega;
            // Consulta
            $query = [
                'data'    => 'idStocks,idProducto,' . $campoStock . ' AS Cantidad',
                'table'   => 'bodegas_productos_stocks',
                'join'    => '',
                'where'   => 'idProducto = ?',
                'params'  => [$idProducto],
                'group'   => '',
                'having'  => '',
                'order'   => 'idProducto ASC',
                'limit'   => 1
            ];
            // Preparo los datos
            $xParams   = ['query' => $query, 'newBDConn' => $DBConn];
            // Ejecuto la query
            $arrStocks = $this->Base_GetList($xParams);

            /************************************/
            // Si falla la ejecucion, se revierte de inmediato
            if ($arrStocks['status'] === false) {
                // Se revierte la transaccion activa (no-op si no hay transaccion)
                $this->Base_transactionRollback(['newBDConn' => $DBConn]);
                // Se reporta el error
                return ['code' => 500, 'message' => 'Error al consultar el stock', 'error' => $arrStocks['error'] ?? ''];
            }

            /*******************************************************************/
            // El stock debe existir para poder revertir el movimiento
            /*******************************************************************/
            if (empty($arrStocks['data'])) {
                // Se revierte la transaccion activa (no-op si no hay transaccion)
                $this->Base_transactionRollback(['newBDConn' => $DBConn]);
                // Se reporta el error
                return ['code' => 400, 'message' => 'No existe stock para el producto: ' . $idProducto];
            }

            $stock       = $arrStocks['data'][0];
            $idStocks    = $stock['idStocks'] ?? null;
            $stockActual = (float)($stock['Cantidad'] ?? 0);

            if (empty($idStocks)) {
                // Se revierte la transaccion activa (no-op si no hay transaccion)
                $this->Base_transactionRollback(['newBDConn' => $DBConn]);
                // Se reporta el error
                return ['code' => 400, 'message' => 'No existe un registro de stock para el producto: ' . $idProducto];
            }

            /*******************************************************************/
            // Revertir stock
            /*******************************************************************/

            switch ($idEstadoIngreso) {

                /***************************************************************/
                // INGRESO
                // El movimiento había sumado stock.
                // Al eliminarlo debemos restarlo.
                /***************************************************************/

                case 1:

                    $nuevoStock = $stockActual - $cantidad;

                    if ($nuevoStock < 0) {
                        // Se revierte la transaccion activa (no-op si no hay transaccion)
                        $this->Base_transactionRollback(['newBDConn' => $DBConn]);
                        // Se reporta el error
                        return ['code' => 400, 'message' => 'No es posible eliminar el movimiento porque el stock resultante sería negativo para el producto ' . $idProducto];
                    }

                    $arrTareas = [
                        'idStocks'   => $idStocks,
                        $campoStock  => $nuevoStock
                    ];

                    $bodegasMovimiento = new bodegasMovimiento();
                    $actualizarStock   = $bodegasMovimiento->actualizarStock($arrTareas, $campoStock, $DBConn);
                    if($actualizarStock['code'] != 200){
                        // Se revierte la transaccion activa (no-op si no hay transaccion)
                        $this->Base_transactionRollback(['newBDConn' => $DBConn]);
                        // Se reporta el error
                        return $actualizarStock;
                    }

                    break;

                /***************************************************************/
                // EGRESO
                // El movimiento había restado stock.
                // Al eliminarlo debemos devolverlo.
                /***************************************************************/

                case 2:

                    $nuevoStock = $stockActual + $cantidad;

                    $arrTareas = [
                        'idStocks'  => $idStocks,
                        $campoStock => $nuevoStock
                    ];

                    $bodegasMovimiento = new bodegasMovimiento();
                    $actualizarStock   = $bodegasMovimiento->actualizarStock($arrTareas, $campoStock, $DBConn);
                    if($actualizarStock['code'] != 200){
                        // Se revierte la transaccion activa (no-op si no hay transaccion)
                        $this->Base_transactionRollback(['newBDConn' => $DBConn]);
                        // Se reporta el error
                        return $actualizarStock;
                    }

                    break;
            }

            /*******************************************************************/
            // Eliminar producto del movimiento
            /*******************************************************************/

            /************************************/
            // Se genera la query
            $query = [
                'files'      => '',
                'table'      => 'bodegas_movimientos_productos',
                'where'      => 'idExistencia',
                'SubCarpeta' => '',
                'Post'       => $PostData
            ];
            // Preparo los datos
            $xParams  = ['query' => $query, 'newBDConn' => $DBConn];
            // Ejecuto la query
            $Response = $this->Base_delete($xParams);

            /************************************/
            // Si falla la ejecucion, se revierte de inmediato
            if ($Response['status'] === false) {
                // Se revierte la transaccion activa (no-op si no hay transaccion)
                $this->Base_transactionRollback(['newBDConn' => $DBConn]);
                // Se reporta el error
                return ['code' => 500, 'message' => 'Error al eliminar el producto del movimiento', 'error' => $Response['error'] ?? ''];
            }

            /************************************/
            // Confirmar transacción solo si corresponde
            if($NewDBConn === null){
                /************************************/
                // Confirmar transacción
                $ResponseCommit = $this->Base_transactionCommit(['newBDConn' => $DBConn]);

                /************************************/
                // Si falla la la ejecucion, se revierte de inmediato
                if ($ResponseCommit['status'] === false) {
                    // Se revierte la transaccion activa (no-op si no hay transaccion)
                    $this->Base_transactionRollback(['newBDConn' => $DBConn]);
                    // Se reporta el error
                    return ['code' => 500, 'message' => 'Error al operar con la Base de Datos', 'error' => $ResponseCommit['error'] ?? ''];
                }
            }

            /************************************/
            // Retorno los datos
            return ['code' => 200, 'data' => $Response];

        } catch (\Throwable $e) {

            /************************************/
            // Se revierte toda la operación ante cualquier error
            // Se revierte la transaccion activa (no-op si no hay transaccion)
            $this->Base_transactionRollback(['newBDConn' => $DBConn]);
            // Se reporta el error
            return ['code' => 500, 'message' => 'Error al operar con la Base de Datos', 'error' => $e->getMessage() ?? ''];

        }

    }

    /******************************************************************************/
    /*                             Métodos privados                               */
    /******************************************************************************/
    /*******************************************************************/
    // Verifica que la posición exista y pertenezca a la bodega indicada
    /*******************************************************************/
    private function existePosicionEnBodega(int $idPosicion, int $idBodega, $DBConn = null): bool {

        /************************************/
        // Se genera la query
        $query = [
            'data'    => 'idPosicion,idBodegas',
            'table'   => 'bodegas_posiciones',
            'join'    => '',
            'where'   => 'idPosicion = ? AND idBodegas = ?',
            'params'  => [$idPosicion, $idBodega],
            'group'   => '',
            'having'  => '',
            'order'   => '',
            'limit'   => 1
        ];
        // Preparo los datos
        $xParams = ['query' => $query];
        // Se indica la conexión cuando la entrega el llamador
        if ($DBConn !== null) {
            $xParams['newBDConn'] = $DBConn;
        }
        // Ejecuto la query
        $Row = $this->Base_GetByID($xParams);

        /************************************/
        // Retorno el resultado
        return ($Row['status'] === true && !empty($Row['data']));
    }

    /*******************************************************************/
    // Se validan los datos
    /*******************************************************************/
    private function dataCheck_1($POST){
        // Variables
        $DataChecking = [
            'emptyData'                  => '',
            'encode'                     => '',
            'ValidarEmail'               => '',
            'ValidarNumero'              => 'idMovimiento,idEstadoIngreso,idBodegas,idPosicion,idProducto,Number',
            'ValidarEntero'              => 'idMovimiento,idEstadoIngreso,idBodegas,idPosicion,idProducto',
            'ValidarRut'                 => '',
            'ValidarPatente'             => '',
            'ValidarFecha'               => '',
            'ValidarHora'                => '',
            'ValidarURL'                 => '',
            'ValidarLargoMinimo'         => '',
            'ValidarLargoMinimoN'        => 3,
            'ValidarLargoMaximoPorCampo' => [],
            'ValidarPalabrasCensuradas'  => '',
            'ValidarEspaciosVacios'      => '',
            'ValidarMayusculas'          => '',
            'ValidarCoincidencias'       => '',
            'ValidarDominioEmail'        => '',
            'ValidarPasswordSegura'      => '',
            'ValidarFechaRango'          => '',
            'ValidarEdadMinima'          => '',
            'ValidarJSON'                => '',
            'ValidarUUID'                => '',
            'ValidarIP'                  => '',
            'ValidarSoloAlfanumerico'    => '',
            'ValidarSoloLetras'          => '',
            'Post'                       => $POST,
        ];
        // Retorno los datos
        return $DataChecking;
    }

    /*******************************************************************/
    // Tipo de documento
    /*******************************************************************/
    private function TipoIngreso($idTipoIngreso){
        // Variable vacia
        $arrData['tsrxName'] = '';
        $arrData['TipoMov']  = '';
        // Se verifica movimiento
        switch ($idTipoIngreso) {
            case 1: $arrData['tsrxName'] = 'bodegasMovimientoIngreso';  $arrData['TipoMov'] = 'Ingresos a';    break;//Ingreso
            case 2: $arrData['tsrxName'] = 'bodegasMovimientoEgreso';   $arrData['TipoMov'] = 'Egresos a';     break;//Egreso
            case 3: $arrData['tsrxName'] = 'bodegasMovimientoTraspaso'; $arrData['TipoMov'] = 'Traspasos de';  break;//Traspaso
        }
        // Retorno datos
        return $arrData;
    }

}
