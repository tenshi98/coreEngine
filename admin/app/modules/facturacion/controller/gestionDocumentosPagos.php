<?php
/*******************************************************************************************************************/
/*                                              Se define la clase                                                 */
/*******************************************************************************************************************/
class gestionDocumentosPagos extends ControllerBase {

    /*******************************************************************/
    // Variables
    /*******************************************************************/
    private $controllerName;
    private $FormInputs;
    private $Codification;
    private $DataNumbers;
    private $DataDate;
    private $ServerServer;

    /*******************************************************************/
    // Constructor
    /*******************************************************************/
    public function __construct(){
        /*=========== Se instancian los datos ===========*/
        $DB_conn_1     = Database::getSQLConnection(ConfigDataBase::MySQL_1);
        $queryBuilder  = new QueryBuilder();
        $checkData     = new CheckData();
        /*================== Instancias =================*/
        $this->controllerName = 'gestionDocumentos';
		$this->FormInputs     = new UIFormInputs();
		$this->Codification   = new FunctionsSecurityCodification();
		$this->DataNumbers    = new FunctionsDataNumbers();
		$this->DataDate       = new FunctionsDataDate();
		$this->ServerServer   = new FunctionsServerServer();
        /*========== Datos para la clase padre ==========*/
        parent::__construct($DB_conn_1, $queryBuilder, $checkData);
    }

    /******************************************************************************/
    /*                                  VISTAS                                    */
    /******************************************************************************/
    /*******************************************************************/
    // Listar
    /*******************************************************************/
    public function New_1($f3, $params){$this->New($f3, $params, 1);}
    public function New_2($f3, $params){$this->New($f3, $params, 2);}
    // Listar Todo
    public function UpdateList_1($f3, $params){$this->UpdateList($f3, $params, 1);}
    public function UpdateList_2($f3, $params){$this->UpdateList($f3, $params, 2);}
    // Listar Todo
    public function GetID_1($f3, $params){$this->GetID($f3, $params, 1);}
    public function GetID_2($f3, $params){$this->GetID($f3, $params, 2);}

    /******************************************************************************/
    /*                                  VISTAS                                    */
    /******************************************************************************/
    /*******************************************************************/
    // Crear nuevo
    /*******************************************************************/
    public function New($f3, $params, $idTipo){

        /************************************/
        // Se no existe el ID
        if (!isset($params['id'])) {
            Response::error('Registro ID inexistente', 400);
        }

        /************************************/
        // Se obtiene el ID
        $FacturacionID = $this->Codification->encryptDecrypt('decrypt', $params['id']);
        // Se verifica
        if (!$this->isValidDecrypted($FacturacionID, 'id')) {
            Response::error('Registro inválido', 400);
        }

        /************************************/
        // Se verifica movimiento
        $tsrxName = $this->tsrxName($idTipo);

        /************************************/
        // Se genera la query
        $query = [
            'data'    => 'idFacturacion',
            'table'   => 'facturacion_listado',
            'join'    => '',
            'where'   => 'idFacturacion = ?',
            'params'  => [$FacturacionID['data']],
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
            'data'    => 'idDocumentoPago AS ID,Nombre',
            'table'   => 'core_documentos_pago',
            'join'    => '',
            'where'   => '',
            'params'  => [],
            'group'   => '',
            'having'  => '',
            'order'   => 'Nombre ASC',
            'limit'   => ConfigAPP::APP["N_MaxItems"]
        ];
        // Preparo los datos
        $xParams          = ['query' => $query];
        // Ejecuto la query
        $arrDocumentoPago = $this->Base_GetList($xParams);

        /*******************************************************************/
        /*                         Imprimir Datos                          */
        /*******************************************************************/
        // Si hay resultados
        if($rowData['status'] === true && $arrDocumentoPago['status'] === true){
            /************************************/
            // Datos enviados a la pagina
            $f3->data = [
                /*===========  Datos del usuario ===========*/
                'UserData'      => $this->getUserData($f3),
                'UserAccess'    => $this->getArrLevel($f3, $tsrxName),
                /*===========   Funcionalidad   ===========*/
                'Fnc_FormInputs'      => $this->FormInputs,
                'Fnc_Codification'    => $this->Codification,
                'Fnc_ServerServer'    => $this->ServerServer,
                /*=========== Datos Consultados ===========*/
                'rowData'           => $rowData['data'],
                'arrDocumentoPago'  => $arrDocumentoPago['data'],
                'idTipo'            => $idTipo,
            ];

            /************************************/
            // Se instancia la vista
            $this->showVista(2, $this->returnRutaVista(__DIR__, 'app').'/'.$this->controllerName.'-Resumen-Pagos-formNew.php');
        /************************************/
        // Si no hay resultados
        } else {
            // Busco errores de la consulta
            $result = $this->mergeResponses([$rowData,$arrDocumentoPago]);
            // Despliegue de errores
            $this->showError(2, $f3, $result);
        }
    }

    /*******************************************************************/
    // Actualizar Listar
    /*******************************************************************/
    public function UpdateList($f3, $params, $idTipo){

        /************************************/
        // Se no existe el ID
        if (!isset($params['id'])) {
            Response::error('Registro ID inexistente', 400);
        }

        /************************************/
        // Se obtiene el ID
        $FacturacionID = $this->Codification->encryptDecrypt('decrypt', $params['id']);
        // Se verifica
        if (!$this->isValidDecrypted($FacturacionID, 'id')) {
            Response::error('Registro inválido', 400);
        }

        /************************************/
        // Carga incremental: offset y tamaño de bloque (N_MaxItems + 1 fila para saber si hay más)
        $page = $this->getPageParams();

        /************************************/
        // Se verifica movimiento
        $tsrxName = $this->tsrxName($idTipo);

        /************************************/
        // Se genera la query
        $query = [
            'data'    => 'idEstadoPago',
            'table'   => 'facturacion_listado',
            'join'    => '',
            'where'   => 'idFacturacion = ?',
            'params'  => [$FacturacionID['data']],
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
            'data'    => '
                facturacion_listado_pagos.idPago,
                facturacion_listado_pagos.N_Doc,
                facturacion_listado_pagos.MontoPagado,
                facturacion_listado_pagos.FechaPago,
                usuarios_listado.Nombre AS UsuarioPago,
                core_documentos_pago.Nombre AS DocPago',
            'table'   => 'facturacion_listado_pagos',
            'join'    => '
                LEFT JOIN usuarios_listado     ON usuarios_listado.idUsuario            = facturacion_listado_pagos.idUsuario
                LEFT JOIN core_documentos_pago ON core_documentos_pago.idDocumentoPago  = facturacion_listado_pagos.idDocumentoPago',
            'where'   => 'facturacion_listado_pagos.idFacturacion = ?',
            'params'  => [$FacturacionID['data']],
            'group'   => '',
            'having'  => '',
            'order'   => 'facturacion_listado_pagos.idPago ASC',
            'limit'   => $page['limit']
        ];
        /************************************/
        // Preparo los datos
        $xParams  = ['query' => $query];
        // Ejecuto la query
        $arrPagos = $this->Base_GetList($xParams);

        /*******************************************************************/
        /*                         Imprimir Datos                          */
        /*******************************************************************/
        // Si hay resultados
        if($rowData['status'] === true && $arrPagos['status'] === true){

            /************************************/
            // Se recorta la fila extra y se calcula si quedan más datos
            $more = $this->sliceMore($arrPagos['data'], $page);

            /************************************/
            // Datos enviados a la pagina
            $f3->data = [
                /*===========  Datos del usuario ===========*/
                'UserData'      => $this->getUserData($f3),
                'UserAccess'    => $this->getArrLevel($f3, $tsrxName),
                /*===========   Funcionalidad   ===========*/
                'Fnc_Codification'    => $this->Codification,
                'Fnc_DataNumbers'     => $this->DataNumbers,
                'Fnc_DataDate'        => $this->DataDate,
                /*=========== Datos Consultados ===========*/
                'rowData'     => $rowData['data'],
                'arrPagos'    => $more['rows'],
                'hasMore'    => $more['hasMore'],
                'nextOffset' => $more['next'],
                'DataID'     => $params['id'],
                'idTipo'      => $idTipo,
            ];

            /************************************/
            // Fragmento (solo filas) para la carga incremental, o tabla completa
            if ($page['fragment']) {
                header('X-Has-More: '.($more['hasMore'] ? '1' : '0'));
                header('X-Next-Offset: '.$more['next']);
                $this->showVista(2, $this->returnRutaVista(__DIR__, 'app').'/'.$this->controllerName.'-Resumen-Pagos-UpdateListRows.php');
            } else {
                $this->showVista(2, $this->returnRutaVista(__DIR__, 'app').'/'.$this->controllerName.'-Resumen-Pagos-UpdateList.php');
            }
        /************************************/
        // Si no hay resultados
        } else {
            // Busco errores de la consulta
            $result = $this->mergeResponses([$rowData,$arrPagos]);
            // Despliegue de errores
            $this->showError(2, $f3, $result);
        }
    }

    /*******************************************************************/
    // Editar
    /*******************************************************************/
    public function GetID($f3, $params, $idTipo){

        /************************************/
        // Se no existe el ID
        if (!isset($params['id'])) {
            Response::error('Registro ID inexistente', 400);
        }

        /************************************/
        // Se obtiene el ID
        $PagoID = $this->Codification->encryptDecrypt('decrypt', $params['id']);
        // Se verifica
        if (!$this->isValidDecrypted($PagoID, 'id')) {
            Response::error('Registro inválido', 400);
        }

        /************************************/
        // Se verifica movimiento
        $tsrxName = $this->tsrxName($idTipo);

        /************************************/
        // Se genera la query
        $query = [
            'data'    => '
                facturacion_listado_pagos.idPago,
                facturacion_listado_pagos.idFacturacion,
                facturacion_listado_pagos.idDocumentoPago,
                facturacion_listado_pagos.N_Doc,
                facturacion_listado_pagos.MontoPagado,
                facturacion_listado_pagos.FechaPago,
                usuarios_listado.Nombre AS UsuarioPago',
            'table'   => 'facturacion_listado_pagos',
            'join'    => 'LEFT JOIN usuarios_listado ON usuarios_listado.idUsuario = facturacion_listado_pagos.idUsuario',
            'where'   => 'facturacion_listado_pagos.idPago = ?',
            'params'  => [$PagoID['data']],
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
            'data'    => 'idDocumentoPago AS ID,Nombre',
            'table'   => 'core_documentos_pago',
            'join'    => '',
            'where'   => '',
            'params'  => [],
            'group'   => '',
            'having'  => '',
            'order'   => 'Nombre ASC',
            'limit'   => ConfigAPP::APP["N_MaxItems"]
        ];
        // Preparo los datos
        $xParams          = ['query' => $query];
        // Ejecuto la query
        $arrDocumentoPago = $this->Base_GetList($xParams);

        /*******************************************************************/
        /*                         Imprimir Datos                          */
        /*******************************************************************/
        // Si hay resultados
        if($rowData['status'] === true && $arrDocumentoPago['status'] === true){
            /************************************/
            // Datos enviados a la pagina
            $f3->data = [
                /*===========  Datos del usuario ===========*/
                'UserData'      => $this->getUserData($f3),
                'UserAccess'    => $this->getArrLevel($f3, $tsrxName),
                /*===========   Funcionalidad   ===========*/
                'Fnc_FormInputs'    => $this->FormInputs,
                'Fnc_Codification'  => $this->Codification,
                'Fnc_DataNumbers'   => $this->DataNumbers,
                'Fnc_ServerServer'  => $this->ServerServer,
                /*=========== Datos Consultados ===========*/
                'rowData'           => $rowData['data'],
                'arrDocumentoPago'  => $arrDocumentoPago['data'],
            ];

            /************************************/
            // Se instancia la vista
            $this->showVista(2, $this->returnRutaVista(__DIR__, 'app').'/'.$this->controllerName.'-Resumen-Pagos-formEdit.php');
        /************************************/
        // Si no hay resultados
        } else {
            // Busco errores de la consulta
            $result = $this->mergeResponses([$rowData,$arrDocumentoPago]);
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
    public function Insert($f3){

        /************************************/
        // Validación del método HTTP
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            Response::error('Error en el Request Method', 405);
        }

        /************************************/
        // Usuario creador
        $_POST['idUsuario'] = $f3->get('SESSION.DataInfo.UserID');

        /************************************/
        // Envio los datos recibidos
        $ResponseUp = $this->insertPago($_POST);

        /************************************/
        // Si falla la la ejecucion, se muestra alerta
        if($ResponseUp['code'] != 200){
            Response::error($ResponseUp['message'], $ResponseUp['code'], $ResponseUp['error'] ?? '');
        }

        /************************************/
        // Si es un ID numérico, encripta y envía con código 200 (OK)
        Response::success($ResponseUp['data']['data']);

    }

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
        // Usuario creador
        $_POST['idUsuario'] = $f3->get('SESSION.DataInfo.UserID');

        /************************************/
        // Se inicia la transacción
        $this->Base_transactionBegin();

        /************************************/
        // Se genera la query
        $query = [
            'data'    => '
            facturacion_listado.idFacturacion,
            facturacion_listado.ValorTotal,
            (SELECT SUM(MontoPagado) FROM facturacion_listado_pagos WHERE idFacturacion='.(int)$_POST['idFacturacion'].' AND idPago!='.(int)$_POST['idPago'].') AS MontoPagado',
            'table'   => 'facturacion_listado',
            'join'    => '',
            'where'   => 'idFacturacion = ?',
            'params'  => [$_POST['idFacturacion']],
            'group'   => '',
            'having'  => '',
            'order'   => ''
        ];
        // Preparo los datos
        $xParams = ['query' => $query];
        // Ejecuto la query
        $rowData = $this->Base_GetByID($xParams);

        /************************************/
        // Si falla la ejecucion, se revierte de inmediato
        if ($rowData['status'] === false) {
            // Se revierte la transaccion activa (no-op si no hay transaccion)
            $this->Base_transactionRollback();
            // Se diferencian los errores de validación de los de base de datos
            if (is_array($rowData['error'] ?? null)) {
                Response::error('Datos inválidos', 400, $rowData['error']);
            }
            // Se reporta el error
            Response::error('Error al operar con la Base de Datos', 500, $rowData['error'] ?? '');
        }

        /************************************/
        // Se verifica que el monto sea numerico antes de compararlo
        if(isset($_POST['MontoPagado'])&&!is_numeric($_POST['MontoPagado'])){
            // Se revierte la transaccion activa (no-op si no hay transaccion)
            $this->Base_transactionRollback();
            // Se reporta el error
            Response::error('El monto ingresado no es un número válido', 500);
        }

        /************************************/
        //Se verifica si el monto es superior al valor del documento
        if(isset($rowData['data']['ValorTotal'], $rowData['data']['MontoPagado'], $_POST['MontoPagado'])&&$rowData['data']['ValorTotal']<($rowData['data']['MontoPagado']+$_POST['MontoPagado'])){
            // Se revierte la transaccion activa (no-op si no hay transaccion)
            $this->Base_transactionRollback();
            // Se reporta el error
            Response::error('Ha ingresado un monto superior al valor total del documento', 500);
        }else{
            /************************************/
            // Se genera la query
            $query = [
                'data'      => 'idPago,idFacturacion,idUsuario,idDocumentoPago,N_Doc,MontoPagado,FechaPago',
                'required'  => 'idPago,idFacturacion,idUsuario,idDocumentoPago,MontoPagado,FechaPago',
                'unique'    => '',
                'encode'    => '',
                'table'     => 'facturacion_listado_pagos',
                'where'     => 'idPago',
                'Post'      => $_POST
            ];
            /************************************/
            // Se genera el chequeo
            $dataCheck_1 = $this->dataCheck_1($_POST);
            // Preparo los datos
            $xParams  = ['DataCheck' => $dataCheck_1, 'query' => $query];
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
            // Se actualiza el estado de la factura
            $ResponseUp = $this->updatePago($_POST['idFacturacion'], $this->getDBConn());

            /************************************/
            // Si falla la la ejecucion, se muestra alerta
            if($ResponseUp['code'] != 200){
                // Se revierte la transaccion activa (no-op si no hay transaccion)
                $this->Base_transactionRollback();
                // Se reporta el error
                Response::error($ResponseUp['message'], $ResponseUp['code'], $ResponseUp['error'] ?? '');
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
        // Se obtiene el ID
        $PagoID = $this->Codification->encryptDecrypt('decrypt', $dataDelete['idPago']);
        // Se verifica
        if (!$this->isValidDecrypted($PagoID, 'id')) {
            Response::error('Registro inválido', 400);
        }

        /************************************/
        // Se inicia la transacción
        $this->Base_transactionBegin();

        /************************************/
        // Se genera la query
        $query = [
            'data'    => 'idFacturacion',
            'table'   => 'facturacion_listado_pagos',
            'join'    => '',
            'where'   => 'idPago = ?',
            'params'  => [$PagoID['data']],
            'group'   => '',
            'having'  => '',
            'order'   => ''
        ];
        // Preparo los datos
        $xParams        = ['query' => $query];
        // Ejecuto la query
        $rowFacturacion = $this->Base_GetByID($xParams);

        /************************************/
        // Si falla la ejecucion, se revierte de inmediato
        if ($rowFacturacion['status'] === false) {
            // Se revierte la transaccion activa (no-op si no hay transaccion)
            $this->Base_transactionRollback();
            // Se diferencian los errores de validación de los de base de datos
            if (is_array($rowFacturacion['error'] ?? null)) {
                Response::error('Datos inválidos', 400, $rowFacturacion['error']);
            }
            // Se reporta el error
            Response::error('Error al operar con la Base de Datos', 500, $rowFacturacion['error'] ?? '');
        }

        /************************************/
        // Se genera la query
        $query = [
            'files'       => '',
            'table'       => 'facturacion_listado_pagos',
            'where'       => 'idPago',
            'SubCarpeta'  => '',
            'Post'        => $dataDelete
        ];
        /************************************/
        // Preparo los datos
        $xParams  = ['query' => $query];
        // Ejecuto la query
        $Response = $this->Base_delete($xParams);

        /************************************/
        // Si falla la la ejecucion, se muestra alerta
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
        // Se actualiza el estado de la factura
        $ResponseUp = $this->updatePago($rowFacturacion['data']['idFacturacion'], $this->getDBConn());

        /************************************/
        // Si falla la la ejecucion, se muestra alerta
        if($ResponseUp['code'] != 200){
            // Se revierte la transaccion activa (no-op si no hay transaccion)
            $this->Base_transactionRollback();
            // Se reporta el error
            Response::error($ResponseUp['message'], $ResponseUp['code'], $ResponseUp['error'] ?? '');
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
    /*                             EJECUCION OTROS                                */
    /******************************************************************************/
    /*******************************************************************/
    // Se actualizan los montos
    /*******************************************************************/
    public function updatePago($FacturacionID, $NewDBConn = null): array{

        /************************************/
        // Verifico si se ejecuta otro hilo
        $DBConn = $NewDBConn ?? $this->getDBConn();

        /************************************/
        // Se bloquea la fila madre para serializar recálculos del estado de
        // pago del mismo documento. El llamador gestiona la transacción.
        $lock = $this->lockRowsForUpdate('facturacion_listado', 'idFacturacion', [(int)$FacturacionID], $DBConn);
        if ($lock['status'] === false) {
            return ['code' => 500, 'message' => 'Error al operar con la Base de Datos', 'error' => $lock['error'] ?? ''];
        }

        /************************************/
        // Se genera la query
        $query = [
            'data'    => '
            facturacion_listado.idFacturacion,
            facturacion_listado.ValorTotal,
            (SELECT SUM(MontoPagado) FROM facturacion_listado_pagos WHERE idFacturacion='.(int)$FacturacionID.') AS MontoPagado',
            'table'   => 'facturacion_listado',
            'join'    => '',
            'where'   => 'idFacturacion = ?',
            'params'  => [$FacturacionID],
            'group'   => '',
            'having'  => '',
            'order'   => ''
        ];
        // Preparo los datos
        $xParams = ['query' => $query, 'newBDConn' => $DBConn];
        // Ejecuto la query
        $rowData = $this->Base_GetByID($xParams);

        /************************************/
        // Si falla la ejecucion, se revierte de inmediato
        if ($rowData['status'] === false) {
            return ['code' => 500, 'message' => 'Error al operar con la Base de Datos', 'error' => $rowData['error'] ?? ''];
        }

        /************************************/
        //Se determina si esta pagado
        if(isset($rowData['data']['ValorTotal'], $rowData['data']['MontoPagado'])&&$rowData['data']['ValorTotal']<=$rowData['data']['MontoPagado']){
            $idEstadoPago = 2; // Pagado
        }else{
            $idEstadoPago = 1; //No Pagado
        }
        // Se agrega respuesta
        $arrTareas = [
            'idFacturacion'   => $rowData['data']['idFacturacion'],
            'idEstadoPago'    => $idEstadoPago,
            'MontoPagado'     => $rowData['data']['MontoPagado'] ?? 0,
        ];
        /************************************/
        // Se genera la query
        $query = [
            'data'      => 'idFacturacion,idEstadoPago,MontoPagado',
            'required'  => 'idFacturacion,idEstadoPago,MontoPagado',
            'unique'    => '',
            'encode'    => '',
            'table'     => 'facturacion_listado',
            'where'     => 'idFacturacion',
            'Post'      => $arrTareas
        ];
        /************************************/
        // Se genera el chequeo
        $dataCheck_2 = $this->dataCheck_2($arrTareas);
        // Preparo los datos
        $xParams = ['DataCheck' => $dataCheck_2, 'query' => $query, 'newBDConn' => $DBConn];
        // Ejecuto la query
        $Response = $this->Base_update($xParams);

        /************************************/
        // Si falla la ejecucion, se revierte de inmediato
        if ($Response['status'] === false) {
            return ['code' => 500, 'message' => 'Error al operar con la Base de Datos', 'error' => $Response['error'] ?? ''];
        }

        /************************************/
        // Retorno los datos
        return ['code' => 200, 'data' => $Response];

    }

    /*******************************************************************/
    // Se genera el pago
    /*******************************************************************/
    public function insertPago($Data, $NewDBConn = null){

        /************************************/
        // Verifico si se ejecuta otro hilo
        $DBConn = $NewDBConn ?? $this->getDBConn();

        /************************************/
        // Se inicia la transacción solo si corresponde
        if($NewDBConn === null){
            $this->Base_transactionBegin(['newBDConn' => $DBConn]);
        }

        /************************************/
        // Se bloquea la fila madre para serializar la validación de sobrepago
        // del mismo documento ante pagos concurrentes.
        $lock = $this->lockRowsForUpdate('facturacion_listado', 'idFacturacion', [(int)$Data['idFacturacion']], $DBConn);
        if ($lock['status'] === false) {
            // Se revierte la transaccion activa (no-op si no hay transaccion)
            $this->Base_transactionRollback(['newBDConn' => $DBConn]);
            // Se reporta el error
            return ['code' => 500, 'message' => 'Error al operar con la Base de Datos', 'error' => $lock['error'] ?? ''];
        }

        /************************************/
        // Se genera la query
        $query = [
            'data'    => '
            facturacion_listado.idFacturacion,
            facturacion_listado.ValorTotal,
            (SELECT SUM(MontoPagado) FROM facturacion_listado_pagos WHERE idFacturacion='.(int)$Data['idFacturacion'].') AS MontoPagado',
            'table'   => 'facturacion_listado',
            'join'    => '',
            'where'   => 'idFacturacion = ?',
            'params'  => [$Data['idFacturacion']],
            'group'   => '',
            'having'  => '',
            'order'   => ''
        ];
        // Preparo los datos
        $xParams = ['query' => $query, 'newBDConn' => $DBConn];
        // Ejecuto la query
        $rowData = $this->Base_GetByID($xParams);

        /************************************/
        // Si falla la ejecucion, se revierte de inmediato
        if ($rowData['status'] === false) {
            // Se revierte la transaccion activa (no-op si no hay transaccion)
            $this->Base_transactionRollback(['newBDConn' => $DBConn]);
            // Se reporta el error
            return ['code' => 500, 'message' => 'Error al operar con la Base de Datos', 'error' => $rowData['error'] ?? ''];
        }

        /************************************/
        // Se verifica que el monto sea numerico antes de compararlo
        if(isset($Data['MontoPagado'])&&!is_numeric($Data['MontoPagado'])){
            // Se revierte la transaccion activa (no-op si no hay transaccion)
            $this->Base_transactionRollback(['newBDConn' => $DBConn]);
            // Se reporta el error
            return ['code' => 500, 'message' => 'El monto ingresado no es un número válido'];
        }

        /************************************/
        //Se verifica si el monto es superior al valor del documento
        if(isset($rowData['data']['ValorTotal'], $Data['MontoPagado'])&&$rowData['data']['ValorTotal']<($rowData['data']['MontoPagado']+$Data['MontoPagado'])){
            // Se revierte la transaccion activa (no-op si no hay transaccion)
            $this->Base_transactionRollback(['newBDConn' => $DBConn]);
            // Se reporta el error
            return ['code' => 500, 'message' => 'Ha ingresado un monto superior al valor total del documento'];
        }

        /************************************/
        // Anti-duplicado (ADR-0034, capa B): la misma referencia de pago (N_Doc) del mismo medio
        // de pago no se registra dos veces sobre el mismo documento. El lock de la fila madre,
        // tomado arriba, serializa el check-then-insert. Sin referencia no se puede distinguir
        // un duplicado de una cuota legitima: ahi solo actua la clave de idempotencia (capa A).
        if(isset($Data['N_Doc'], $Data['idDocumentoPago']) && trim((string)$Data['N_Doc']) !== ''){
            // Se genera la query
            $query = [
                'data'    => 'idPago',
                'table'   => 'facturacion_listado_pagos',
                'join'    => '',
                'where'   => 'idFacturacion = ? AND idDocumentoPago = ? AND N_Doc = ?',
                'params'  => [(int)$Data['idFacturacion'], (int)$Data['idDocumentoPago'], trim((string)$Data['N_Doc'])],
                'group'   => '',
                'having'  => '',
                'order'   => ''
            ];
            // Preparo los datos
            $xParams = ['query' => $query, 'newBDConn' => $DBConn];
            // Ejecuto la query
            $rowDup  = $this->Base_GetByID($xParams);
            // Si falla la ejecucion, se revierte de inmediato
            if ($rowDup['status'] === false) {
                // Se revierte la transaccion activa (no-op si no hay transaccion)
                $this->Base_transactionRollback(['newBDConn' => $DBConn]);
                // Se reporta el error
                return ['code' => 500, 'message' => 'Error al operar con la Base de Datos', 'error' => $rowDup['error'] ?? ''];
            }
            // Si ya existe, se rechaza
            if (!empty($rowDup['data'])) {
                // Se revierte la transaccion activa (no-op si no hay transaccion)
                $this->Base_transactionRollback(['newBDConn' => $DBConn]);
                // Se reporta el error
                return ['code' => 409, 'message' => 'Ya existe un pago con la misma referencia para este documento'];
            }
        }

        /************************************/
        // Se genera la query
        $query = [
            'data'      => 'idFacturacion,idUsuario,idDocumentoPago,N_Doc,MontoPagado,FechaPago',
            'required'  => 'idFacturacion,idUsuario,idDocumentoPago,MontoPagado,FechaPago',
            'unique'    => '',
            'encode'    => '',
            'table'     => 'facturacion_listado_pagos',
            'Post'      => $Data
        ];
        /************************************/
        // Se genera el chequeo
        $dataCheck_1 = $this->dataCheck_1($Data);
        // Preparo los datos
        $xParams  = ['DataCheck' => $dataCheck_1, 'query' => $query, 'newBDConn' => $DBConn];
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

        /************************************/
        // Se actualiza el estado de la factura
        $ResponsePago = $this->updatePago($Data['idFacturacion'], $DBConn);
        if($ResponsePago['code'] != 200){
            // Se revierte la transaccion activa (no-op si no hay transaccion)
            $this->Base_transactionRollback(['newBDConn' => $DBConn]);
            // Se reporta el error
            return $ResponsePago;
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
        // Si es un ID numérico, se envía con código 200 (OK)
        return ['code' => 200, 'data' => $Response];

    }

    /******************************************************************************/
    /*                             Métodos privados                               */
    /******************************************************************************/
    /*******************************************************************/
    // Se validan los datos
    /*******************************************************************/
    private function dataCheck_1($POST){
        // Variables
        $DataChecking = [
            'emptyData'                  => '',
            'encode'                     => '',
            'ValidarEmail'               => '',
            'ValidarNumero'              => 'idPago,idFacturacion,idUsuario,idDocumentoPago,N_Doc,MontoPagado',
            'ValidarEntero'              => 'idPago,idFacturacion,idUsuario,idDocumentoPago',
            'ValidarRut'                 => '',
            'ValidarPatente'             => '',
            'ValidarFecha'               => 'FechaPago',
            'ValidarHora'                => '',
            'ValidarURL'                 => '',
            'ValidarLargoMinimo'         => '',
            'ValidarLargoMinimoN'        => 3,
            'ValidarLargoMaximoPorCampo' => [
                'N_Doc' => 60,
            ],
            'ValidarPalabrasCensuradas' => '',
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

    /*******************************************************************/
    // Se validan los datos
    /*******************************************************************/
    private function dataCheck_2($POST){
        // Variables
        $DataChecking = [
            'emptyData'                  => '',
            'encode'                     => '',
            'ValidarEmail'               => '',
            'ValidarNumero'              => 'idFacturacion,idEstadoPago,MontoPagado',
            'ValidarEntero'              => 'idFacturacion,idEstadoPago',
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
    // Se validan los datos
    /*******************************************************************/
    private function tsrxName(int $idTipo): string{
        // Normalizar y mapear tipo a nombre de permiso (más eficiente que switch)
        $tsrxMap = [
            1 => 'gestionDocumentosCompras',
            2 => 'gestionDocumentosVentas'
        ];
        // Por defecto usar ventas si no viene un tipo válido
        return $tsrxMap[$idTipo] ?? $tsrxMap[2];
    }

}
