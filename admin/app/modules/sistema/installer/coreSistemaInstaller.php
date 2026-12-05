<?php
/*******************************************************************************************************************/
/*                                              Se define la clase                                                 */
/*******************************************************************************************************************/
class coreSistemaInstaller extends ControllerInstaller {

    /*******************************************************************/
    // Variables
    /*******************************************************************/
    private $controllerName;

    /*******************************************************************/
    // Constructor
    /*******************************************************************/
    public function __construct(){
        /*=========== Se instancian los datos ===========*/
        $DB_conn_1     = Database::getSQLConnection(ConfigDataBase::MySQL_ADMIN);
        $queryBuilder  = new QueryBuilder();
        $checkData     = new CheckData();
        /*================== Instancias =================*/
        $this->controllerName = 'coreSistemaInstaller';
        /*========== Datos para la clase padre ==========*/
        parent::__construct($DB_conn_1, $queryBuilder, $checkData);
    }

    /******************************************************************************/
    /*                               INSTALACION                                  */
    /******************************************************************************/
    /*******************************************************************/
    // Se lista la informacion
    /*******************************************************************/
    public function ListDataModule(){

        /************************************/
        // Se verifica si esta instalado
        $nData1    = $this->GetCountDataModule();

        /************************************/
        // Defino si etsa instalado en base a la respuesta
        $countPermisos = is_numeric($nData1)&&$nData1!=0 ? 1 : 0;

        /************************************/
        // Se crean los datos a mostrar
        $arrData = [
            'Nombre'        => 'Módulo Datos de la Empresa',
            'Descripcion'   => 'Módulo para gestionar los Datos de la Empresa',
            'Controller'    => $this->controllerName,
            'countPermisos' => $countPermisos,
        ];

        /************************************/
        // Retorno los datos
        return $arrData;
    }

    /*******************************************************************/
    // Instalacion del modulo
    /*******************************************************************/
    public function InstallModule(){

        /************************************/
        // Verifico si se ejecuta otro hilo
        $DBConn = $this->getDBConn();

        /************************************/
        // Se inicia la transacción
        $this->Base_transactionBegin();

        /************************************/
        // Variables
        $arrTables        = $this->listTables();
        $arrOptimizations = $this->optimizeTables();
        $arrPermisos      = array();

        /************************************/
        // Verifico si existe
        if($arrTables){
            // Recorro los datos
            foreach ($arrTables as $table) {
                /************************************/
                // Preparo los datos
                $xParams = ['query' => $table, 'newBDConn' => $DBConn];
                // Se ejecuta la query
                $xTable  = $this->Base_createTable($xParams);
                /************************************/
                // Si falla la ejecucion, se revierte de inmediato
                if ($xTable['status'] === false) {
                    // Se revierte la transaccion activa (no-op si no hay transaccion)
                    $this->Base_transactionRollback();
                    // Se diferencian los errores de validación de los de base de datos
                    if (is_array($xTable['error'] ?? null)) {
                        Response::error('Datos inválidos', 400, $xTable['error']);
                    }
                    // Se reporta el error
                    Response::error('Error al operar con la Base de Datos', 500, $xTable['error']);
                }
            }
        }

        /************************************/
        // Verifico si existe
        if($arrOptimizations){
            // Recorro los datos
            foreach ($arrOptimizations as $query) {
                /************************************/
                // Preparo los datos
                $xParams      = ['query' => $query, 'newBDConn' => $DBConn];
                // Ejecuto la query
                $ResponseExec = $this->Base_queryExecute($xParams);
                /************************************/
                // Si falla la la ejecucion, se muestra alerta
                if ($ResponseExec['status'] === false) {
                    // Se revierte la transaccion activa (no-op si no hay transaccion)
                    $this->Base_transactionRollback();
                    // Se diferencian los errores de validación de los de base de datos
                    if (is_array($ResponseExec['error'] ?? null)) {
                        Response::error('Datos inválidos', 400, $ResponseExec['error']);
                    }
                    // Se reporta el error
                    Response::error('Error al operar con la Base de Datos', 500, $ResponseExec['error']);
                }
            }
        }

        /************************************/
        // El DDL confirma de forma implicita: se abre una transaccion nueva para los DML
        $this->Base_transactionBegin();

        /*******************************************************/
        /*                 SE GENERAN LAS RUTAS                */
        /*******************************************************/
        $arrPermisos[] = [
            'idPermisosCat'  => '1',                                           // Administración
            'idEstado'       => '1',                                           // Activo
            'idTipo'         => '2',                                           // Crud Resumen
            'Nombre'         => 'Datos de la Empresa',                         // Nombre de la transaccion
            'Descripcion'    => 'Permite administrar los datos de la empresa', // Descripcion de la transaccion
            'idLevelLimit'   => '2',                                           // Ver / Editar
            'RutaWeb'        => 'administracion/sistema',                      // Ruta web de la transaccion
            'RutaController' => 'coreSistema',                                 // Controlador de la transaccion
        ];
        $arrPermisos[] = [
            'idPermisosCat'  => '10',                                                             // Administración
            'idEstado'       => '1',                                                              // Activo
            'idTipo'         => '2',                                                              // Crud Resumen
            'Nombre'         => 'Orden de Widgets',                                               // Nombre de la transaccion
            'Descripcion'    => 'Permite ordenar y activar los widgets de la pantalla principal', // Descripcion de la transaccion
            'idLevelLimit'   => '2',                                                              // Ver / Editar
            'RutaWeb'        => 'mantencionSistema/sistema/widgetsOrden',                         // Ruta web de la transaccion
            'RutaController' => 'coreSistema',                                                    // Controlador de la transaccion
        ];

        /************************************/
        // Verifico si existe
        if($arrPermisos){

            /************************************/
            // Se instala el módulo con sus permisos y rutas
            $this->Base_installModule($arrPermisos, $DBConn);

            /************************************/
            // Verifico si la transacción sigue activa (Base_installModule()
            // hace rollback interno en caso de error, por lo que si la
            // transacción ya no está activa, falló y no debemos hacer commit)
            if (!$this->Base_inTransaction()) {
                // La transacción fue revertida internamente, no hacer commit
                return false;
            }

        }

        /************************************/
        // Se confirma la transaccion
        $ResponseCommit = $this->Base_transactionCommit();

        /************************************/
        // Si falla la la ejecucion, se revierte de inmediato
        if ($ResponseCommit['status'] === false) {
            // Se revierte la transaccion activa (no-op si no hay transaccion)
            $this->Base_transactionRollback();
            // Se reporta el error
            return false;
        }

        /************************************/
        // Retorno True por defecto
        return true;

    }

    /*******************************************************************/
    // Desinstalacion del modulo
    /*******************************************************************/
    public function UninstallModule(){

        /************************************/
        // Retorno datos
        return $this->Base_uninstallModule($this->RutaController());

    }

    /*******************************************************************/
    // Se cuentan las rutas del controlador
    /*******************************************************************/
    public function GetCountDataModule(){

        /************************************/
        // Retorno datos
        return $this->Base_getCountDataModule($this->RutaController());

    }

    /*******************************************************************/
    // Se listan las rutas
    /*******************************************************************/
    public function listRouteModule(int $type, mixed $permisosID): array {
        $routes = $this->getRouteDefinitions($type);

        return array_map(static function (array $route) use ($permisosID): array {
            $route['idPermisos'] = $permisosID;
            return $route;
        }, $routes);
    }

    /*******************************************************************/
    // Definicion de rutas por permiso
    /*******************************************************************/
    public function getRouteDefinitions(int $type): array {
        return match ($type) {
            1 => [
                ['idMetodo' => 1, 'RutaWeb' => 'administracion/sistema/listAll',        'RutaController' => 'coreSistema->Resumen',        'Descripcion' => 'Mostrar Resúmen',                               'idLevelLimit' => 2, 'Controller' => 'coreSistema'],
                ['idMetodo' => 1, 'RutaWeb' => 'administracion/sistema/resumenUpdate',  'RutaController' => 'coreSistema->ResumenUpdate',  'Descripcion' => 'Mostrar información',                           'idLevelLimit' => 2, 'Controller' => 'coreSistema'],
                ['idMetodo' => 2, 'RutaWeb' => 'administracion/sistema/update',         'RutaController' => 'coreSistema->Update',         'Descripcion' => 'Editar por post (modificar y subir archivos)',  'idLevelLimit' => 2, 'Controller' => 'coreSistema'],
                ['idMetodo' => 4, 'RutaWeb' => 'administracion/sistema/delFiles',       'RutaController' => 'coreSistema->DelFiles',       'Descripcion' => 'Permite eliminar archivos',                     'idLevelLimit' => 2, 'Controller' => 'coreSistema'],
            ],
            2 => [
                ['idMetodo' => 1, 'RutaWeb' => 'mantencionSistema/sistema/widgetsOrden/listAll', 'RutaController' => 'coreSistema->WidgetsOrden',     'Descripcion' => 'Mostrar orden de widgets',            'idLevelLimit' => 2, 'Controller' => 'coreSistema'],
                ['idMetodo' => 2, 'RutaWeb' => 'mantencionSistema/sistema/widgetsOrden/save',    'RutaController' => 'coreSistema->WidgetsOrdenSave', 'Descripcion' => 'Guardar orden y estado de widgets',   'idLevelLimit' => 2, 'Controller' => 'coreSistema'],
            ],
            default => [],
        };
    }

    /*******************************************************************/
    // Tablas del modulo
    /*******************************************************************/
    public function listTables(){

        /************************************/
        // Variables
        $arrTables = array();

        /*******************************************************/
        /*                 SE GENERAN LAS TABLAS               */
        /*******************************************************/
        // Claves de idempotencia de escrituras (ADR-0034, vendors/application/security/IdempotencyKey.php)
        $arrTables[] = [
            'table'      => 'core_idempotencia',
            'data'       => '`idIdem` bigint(20) unsigned NOT NULL AUTO_INCREMENT,`idUsuario` int(10) unsigned NOT NULL DEFAULT 0,`Clave` varchar(64) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL,`Ruta` varchar(190) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL,`HashCuerpo` char(64) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL,`Estado` tinyint(3) unsigned NOT NULL DEFAULT 1,`Codigo` smallint(5) unsigned NOT NULL DEFAULT 0,`Respuesta` mediumtext CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL,`Creacion` datetime NOT NULL,`Expira` datetime NOT NULL',
            'primaryKey' => 'idIdem',
            'comentario' => 'Creado desde el Instalador',
        ];

        /************************************/
        // Retorno la respuesta de la consulta
        return $arrTables;

    }

    /*******************************************************************/
    // Optimizaciones de las tablas
    /*******************************************************************/
    public function optimizeTables(){

        /*******************************************************/
        /*            SE GENERAN LAS OPTIMIZACIONES            */
        /*******************************************************/
        $arrOptimizations = [
            'ALTER TABLE core_idempotencia ADD UNIQUE INDEX IF NOT EXISTS uk_idem_usuario_clave_ruta (idUsuario, Clave, Ruta),ADD INDEX IF NOT EXISTS idx_idem_expira (Expira);',
        ];

        /************************************/
        // Retorna las optimizaciones
        return $arrOptimizations;

    }

    /*******************************************************************/
    // Se listan los controladores
    /*******************************************************************/
    private function RutaController(){

        /************************************/
        // Se obtiene el nombre de los Controladores utilizados
        $RutaController  = 'coreSistema';

        /************************************/
        // Retorno los datos
        return $RutaController;
    }



}
