<?php
/*******************************************************************************************************************/
/*                                              Se define la clase                                                 */
/*******************************************************************************************************************/
class usuariosListadoPermisosMaquinas extends ControllerBase {

    /*******************************************************************/
    // Variables
    /*******************************************************************/
    private $Codification;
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
		$this->Codification   = new FunctionsSecurityCodification();
		$this->ServerServer   = new FunctionsServerServer();
        /*========== Datos para la clase padre ==========*/
        parent::__construct($DB_conn_1, $queryBuilder, $checkData);
    }

    /******************************************************************************/
    /*                                  DATOS                                     */
    /******************************************************************************/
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
        // Se valida el ID de usuario (entero positivo)
        if (!isset($_POST['idUsuario']) || !is_scalar($_POST['idUsuario']) || !ctype_digit((string)$_POST['idUsuario']) || (int)$_POST['idUsuario'] < 1) {
            Response::error('ID de usuario inválido', 400);
        }
        $_POST['idUsuario'] = (int)$_POST['idUsuario'];

        /************************************/
        // Se verifica que el usuario exista y no sea el superadministrador (tipo 1)
        $query = [
            'data'    => 'idUsuario',
            'table'   => 'usuarios_listado',
            'join'    => '',
            'where'   => 'idUsuario = ? AND idTipoUsuario != ?',
            'params'  => [$_POST['idUsuario'], 1],
            'group'   => '',
            'having'  => '',
            'order'   => ''
        ];
        // Preparo los datos
        $xParams    = ['query' => $query];
        // Ejecuto la query
        $arrUsuario = $this->Base_GetByID($xParams);
        // Se verifica
        if ($arrUsuario['status'] === false) {
            Response::error('Error al operar con la Base de Datos', 500, $arrUsuario['error'] ?? '');
        }
        if (empty($arrUsuario['data'])) {
            Response::error('Usuario inválido', 400);
        }

        /*******************************************************************/
        //Se traen los permisos
        $query = [
            'data'    => '
                idMaquina,
                idMaquina AS ID,
                (SELECT COUNT(idPermisoUsuario) FROM maquinas_listado_permisos_usuarios WHERE idMaquina = ID AND idUsuario = ? LIMIT 1) AS cuentaPerms',
            'table'   => 'maquinas_listado',
            'join'    => '',
            'where'   => 'idEstado = ?',
            'params'  => [$_POST['idUsuario'], 1],
            'group'   => '',
            'having'  => '',
            'order'   => 'idMaquina ASC',
            'limit'   => ConfigAPP::APP["N_MaxItems"]
        ];
        // Preparo los datos
        $xParams     = ['query' => $query];
        // Ejecuto la query
        $arrPermisos = $this->Base_GetList($xParams);

        /************************************/
        // Se inicia la transacción
        $this->Base_transactionBegin();

        /*******************************************************************/
        // Si hay datos
        if ($arrPermisos['status']){
            // Se acumulan las filas a insertar para evitar un INSERT por cada permiso nuevo (N+1)
            $rowsPermisosNuevos = [];
            // Recorro los permisos
            foreach ($arrPermisos['data'] as $permisos){
                // Se verifica si esta marcado
                switch ($_POST['switch_'.$permisos['idMaquina']] ?? 0) {
                    /*******************************************************************/
                    // Inactivo
                    case 1:
                        // Se verifica si permiso existe
                        switch ($permisos['cuentaPerms']) {
                            /*******************************************************************/
                            // No existe permiso previo
                            case 0:
                                // Nada
                                break;
                            /*******************************************************************/
                            // Si hay al menos un permiso
                            default:
                                /************************************/
                                // Se obtiene el ID
                                $UsuarioID  = $this->Codification->encryptDecrypt('encrypt',$_POST['idUsuario']);
                                $MaquinaID  = $this->Codification->encryptDecrypt('encrypt',$permisos['idMaquina']);
                                // Se verifica
                                if (!$this->isValidDecrypted($UsuarioID, 'text')) {
                                    // Se revierte la transaccion activa (no-op si no hay transaccion)
                                    $this->Base_transactionRollback();
                                    // Se reporta el error
                                    Response::error('Registro inválido', 400);
                                }
                                if (!$this->isValidDecrypted($MaquinaID, 'text')) {
                                    // Se revierte la transaccion activa (no-op si no hay transaccion)
                                    $this->Base_transactionRollback();
                                    // Se reporta el error
                                    Response::error('Registro inválido', 400);
                                }
                                // Se borran los datos
                                $Post = [
                                    'idUsuario'  => $UsuarioID['data'],
                                    'idMaquina'  => $MaquinaID['data'],
                                ];
                                /************************************/
                                // Se genera la query
                                $query = [
                                    'files'       => '',
                                    'table'       => 'maquinas_listado_permisos_usuarios',
                                    'where'       => 'idUsuario,idMaquina',
                                    'SubCarpeta'  => '',
                                    'Post'        => $Post
                                ];
                                // Preparo los datos
                                $xParams = ['query' => $query];
                                // Ejecuto la query
                                $respDel = $this->Base_delete($xParams);
                                // Si falla la ejecucion, se revierte de inmediato
                                if ($respDel['status'] === false) {
                                    // Se revierte la transaccion activa (no-op si no hay transaccion)
                                    $this->Base_transactionRollback();
                                    // Se reporta el error
                                    Response::error('Error al operar con la Base de Datos', 500, $respDel['error'] ?? '');
                                }
                                break;
                        }
                        break;
                    /*******************************************************************/
                    // Activo
                    case 2:
                        // Verifico si existe
                        switch ($permisos['cuentaPerms']) {
                            /*******************************************************************/
                            // Si no hay permisos se crea
                            case 0:
                                /************************************/
                                // Se acumula la fila para insertarla junto con el resto de recursos nuevos
                                $rowsPermisosNuevos[]    = [
                                    'idUsuario'     => $_POST['idUsuario'],
                                    'idMaquina'     => $permisos['idMaquina'],
                                    'fechaCreacion' => $this->ServerServer->fechaActual(),
                                ];
                                break;
                        }
                        break;
                }
            }

            /************************************/
            // Si hay recursos nuevos marcados, se insertan todos en una sola sentencia
            if ($rowsPermisosNuevos){
                /************************************/
                // Se genera la query
                $query = [
                    'data'      => 'idUsuario,idMaquina,fechaCreacion',
                    'required'  => 'idUsuario,idMaquina',
                    'table'     => 'maquinas_listado_permisos_usuarios',
                    'rows'      => $rowsPermisosNuevos
                ];
                /************************************/
                // Se genera el chequeo
                $DataCheck = $this->dataCheck('');
                // Preparo los datos
                $xParams = ['DataCheck' => $DataCheck, 'query' => $query];
                // Ejecuto la query
                $respIns = $this->Base_insertMultiple($xParams);
                /************************************/
                // Si falla la ejecucion, se revierte de inmediato
                if ($respIns['status'] === false) {
                    // Se revierte la transaccion activa (no-op si no hay transaccion)
                    $this->Base_transactionRollback();
                    // Se reporta el error
                    Response::error('Error al operar con la Base de Datos', 500, $respIns['error'] ?? '');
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
        // Devuelvo true con código 200 (OK)
        Response::success(true);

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
            'emptyData'                  => '',
            'encode'                     => '',
            'ValidarEmail'               => '',
            'ValidarNumero'              => 'idUsuario,idMaquina',
            'ValidarEntero'              => 'idUsuario,idMaquina',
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

}
