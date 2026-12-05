<?php
/*******************************************************************************************************************/
/*                                              Se define la clase                                                 */
/*******************************************************************************************************************/
/**
 * Class plantillasCorreo
 *
 * Administrador de plantillas de correo del sistema (CRUD Normal sin Insert/Delete): personaliza las plantillas del
 * catalogo de `InternalFunctionsPlantillasCorreo` (recuperacion de contrasena, avisos de reservas, correo de prueba) o
 * restaura el archivo base. Sin fila en `core_plantillas_correo` rige el archivo base
 * (`functions/plantillas_correo_base`); guardar crea o reemplaza la fila (upsert transaccional) y `Restaurar` la borra.
 * Sin versionado (a diferencia de asistenteCorreos/plantillas). Las usa `MailTemplateService` al enviar.
 *
 * Es un controlador del core (solo super administrador, rutas en `userAdmin.php`): `UserAccess` es el de `Empty`.
 *
 * Variables que cada metodo entrega a su vista (`$f3->data`; todas llevan ademas `UserData`, `UserAccess` y `RutaBase`):
 *  - listAll    -> `-List`       : arrList (una fila por plantilla: name, titulo, cuando, personalizada (bool), updated UTC o '',
 *                                  Usuario o ''), TableTitle, Fnc_FormInputs
 *  - UpdateList -> `-UpdateList` : arrList (igual que listAll)
 *  - View       -> `-View`       : rowData (name, subject, html_body, text_body, personalizada, updated, Usuario; SIN escapar),
 *                                  infoPlantilla, srcdocHtml, Fnc_WidgetsCommon, Fnc_WidgetsViews
 *  - GetID      -> `-formEdit`   : rowData (igual que View), infoPlantilla, maxBytes, maxAsunto, Fnc_FormInputs
 *
 * Identidad: la plantilla se identifica por su nombre (lista blanca del catalogo, no es un id) en la URL (`view/@nombre`,
 * `getID/@nombre`) y en el POST (`name`); un nombre desconocido es 400.
 *
 * Seguridad: el contenido se valida con `InternalFunctionsPlantillasCorreo::validar` (sin script/on*, lista blanca de
 * etiquetas y atributos). `Previsualizar` no escribe y solo renderiza contenido que supera esa validacion; la vista muestra
 * el html en un iframe con `sandbox`. La auditoria registra nombre y largo, nunca el contenido.
 */
class plantillasCorreo extends ControllerBase {

    /*******************************************************************/
    // Constantes
    /*******************************************************************/
    public const RUTA_BASE = 'Core/plataforma/plantillasCorreo';

    /*******************************************************************/
    // Variables
    /*******************************************************************/
    private $controllerName;
    private $FormInputs;
    private $Codification;
    private $WidgetsCommon;
    private $WidgetsViews;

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
        $this->Codification   = new FunctionsSecurityCodification();
        $this->WidgetsCommon  = new UIWidgetsCommon();
        $this->WidgetsViews   = new UIWidgetsViews();
        /*========== Datos para la clase padre ==========*/
        parent::__construct($DB_conn_1, $queryBuilder, $checkData);
    }

    /******************************************************************************/
    /*                                  VISTAS                                    */
    /******************************************************************************/
    /*******************************************************************/
    // Listar (las plantillas del catalogo; sin paginacion: el conjunto es fijo)
    /*******************************************************************/
    public function listAll($f3){

        // Filas existentes (las demas plantillas usan el archivo base)
        $arrList = $this->getFilas();

        // Si hay resultados
        if ($arrList['status'] === true) {
            // Datos enviados a la pagina
            $f3->data = [
                /*=========== Datos de la Pagina ===========*/
                'PageTitle'       => 'Plantillas de correo',
                'PageDescription' => 'Plantillas de correo del sistema.',
                'PageAuthor'      => ConfigAPP::SOFTWARE['SoftwareName'],
                'PageKeywords'    => ConfigAPP::SOFTWARE['SoftwareName'],
                'TableTitle'      => 'Plantillas de correo',
                /*===========  Datos del usuario ===========*/
                'UserData'      => $this->getUserData($f3),
                'UserAccess'    => $this->getArrLevel($f3, $this->controllerName),
                'RutaBase'      => self::RUTA_BASE,
                /*===========   Funcionalidad   ===========*/
                'Fnc_FormInputs'      => $this->FormInputs,
                /*=========== Datos Consultados ===========*/
                'arrList'         => $this->armarLista($arrList['data']),
            ];
            // Se instancia la vista
            $this->showVista(1, $this->returnRutaVista(__DIR__, 'app').'/plantillasCorreo-List.php');
        // Si no hay resultados
        } else {
            // Busco errores de la consulta
            $result = $this->mergeResponses([$arrList]);
            // Despliegue de errores
            $this->showError(1, $f3, $result);
        }
    }

    /*******************************************************************/
    // Actualizar Listar
    /*******************************************************************/
    public function UpdateList($f3){

        // Filas existentes (las demas plantillas usan el archivo base)
        $arrList = $this->getFilas();

        if ($arrList['status'] === true) {
            $f3->data = [
                /*=========== Datos de la Pagina ===========*/
                'TableTitle'    => 'Plantillas de correo',
                /*===========  Datos del usuario ===========*/
                'UserData'      => $this->getUserData($f3),
                'UserAccess'    => $this->getArrLevel($f3, $this->controllerName),
                'RutaBase'      => self::RUTA_BASE,
                /*=========== Datos Consultados ===========*/
                'arrList'       => $this->armarLista($arrList['data']),
            ];
            $this->showVista(2, $this->returnRutaVista(__DIR__, 'app').'/plantillasCorreo-UpdateList.php');
        } else {
            $result = $this->mergeResponses([$arrList]);
            $this->showError(2, $f3, $result);
        }
    }

    /*******************************************************************/
    // View (plantilla efectiva en solo lectura; la vista escapa el html dentro de <pre>)
    /*******************************************************************/
    public function View($f3, $params){

        // El nombre debe estar en el catalogo (lista blanca)
        $nombre = $this->nombreDelCatalogo($params['nombre'] ?? '');
        // Plantilla efectiva (fila o archivo base)
        $efectiva = $this->getEfectiva($nombre);

        // Si hay resultados
        if ($efectiva['status'] === true) {
            $f3->data = [
                /*===========  Datos del usuario ===========*/
                'UserData'      => $this->getUserData($f3),
                'UserAccess'    => $this->getArrLevel($f3, $this->controllerName),
                'RutaBase'      => self::RUTA_BASE,
                /*===========   Funcionalidad   ===========*/
                'Fnc_WidgetsCommon'   => $this->WidgetsCommon,
                'Fnc_WidgetsViews'    => $this->WidgetsViews,
                /*=========== Datos Consultados ===========*/
                'rowData'         => $efectiva['data'],
                'infoPlantilla'   => $this->infoPlantilla($nombre),
                // html ya armado para el iframe (meta CSP, sin <base>/<meta>); '' si no se estabiliza
                'srcdocHtml'      => InternalFunctionsPlantillasCorreo::armarSrcdocHtml((string)($efectiva['data']['html_body'] ?? '')) ?? '',
            ];
            $this->showVista(2, $this->returnRutaVista(__DIR__, 'app').'/plantillasCorreo-View.php');
        } else {
            $result = $this->mergeResponses([$efectiva]);
            $this->showError(2, $f3, $result);
        }
    }

    /*******************************************************************/
    // Editar
    /*******************************************************************/
    public function GetID($f3, $params){

        // El nombre debe estar en el catalogo (lista blanca)
        $nombre = $this->nombreDelCatalogo($params['nombre'] ?? '');
        // Plantilla efectiva (fila o archivo base)
        $efectiva = $this->getEfectiva($nombre);

        // Si hay resultados
        if ($efectiva['status'] === true) {
            $f3->data = [
                /*===========  Datos del usuario ===========*/
                'UserData'      => $this->getUserData($f3),
                'UserAccess'    => $this->getArrLevel($f3, $this->controllerName),
                'RutaBase'      => self::RUTA_BASE,
                /*===========   Funcionalidad   ===========*/
                'Fnc_FormInputs' => $this->FormInputs,
                /*=========== Datos Consultados ===========*/
                'rowData'       => $efectiva['data'],
                'infoPlantilla' => $this->infoPlantilla($nombre),
                'maxBytes'      => InternalFunctionsPlantillasCorreo::MAX_BYTES,
                'maxAsunto'     => InternalFunctionsPlantillasCorreo::MAX_ASUNTO,
            ];
            $this->showVista(2, $this->returnRutaVista(__DIR__, 'app').'/plantillasCorreo-formEdit.php');
        } else {
            $result = $this->mergeResponses([$efectiva]);
            $this->showError(2, $f3, $result);
        }
    }

    /******************************************************************************/
    /*                                  DATOS                                     */
    /******************************************************************************/
    /*******************************************************************/
    // Editar por post (crea o reemplaza la fila de la plantilla)
    /*******************************************************************/
    public function Update($f3 = null){

        // Validación del método HTTP
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            Response::error('Error en el Request Method', 405);
        }
        // Nombre del catalogo y textos (nunca arrays): 400 si falta o es ajeno
        $post = $this->contenidoDelPost();
        // El contenido se valida con el helper del modulo antes de abrir la transaccion (no depende de la fila)
        $errores = InternalFunctionsPlantillasCorreo::validar($post['name'], $post['html_body'], $post['text_body'], $post['subject']);
        if ($errores !== []) {
            Response::error('Datos inválidos', 400, array_map(fn($e) => ['message' => $e], $errores));
        }
        // Datos fijados por el servidor, nunca por el formulario
        $usuario = $this->usuarioActual($f3);
        $post['updated_by'] = $usuario > 0 ? (string)$usuario : '';
        $post['updated']    = gmdate('Y-m-d H:i:s');

        // Se inicia la transacción
        $this->Base_transactionBegin();
        // La fila se lee bloqueada (FOR UPDATE) para decidir entre reemplazar y crear sin carreras
        $actual = $this->getFila($post['name'], true);
        if ($actual['status'] !== true) {
            $this->Base_transactionRollback();
            Response::error('Error al operar con la Base de Datos', 500, $actual['error'] ?? '');
        }
        // Se genera el chequeo
        $DataCheck = $this->dataCheck($post);
        if (!empty($actual['data'])) {
            // Reemplazo de la fila existente
            $post['template_id'] = (string)(int)$actual['data']['template_id'];
            $DataCheck           = $this->dataCheck($post);
            $query = [
                'data'      => 'subject,html_body,text_body,updated_by,updated',
                'required'  => 'template_id,subject,html_body,text_body',
                'unique'    => '',
                'encode'    => '',
                'table'     => 'core_plantillas_correo',
                'where'     => 'template_id',
                'Post'      => $post
            ];
            $xParams  = ['DataCheck' => $DataCheck, 'query' => $query];
            $Response = $this->Base_update($xParams);
        } else {
            // Alta de la fila (la clave unica `name` impide duplicados)
            $query = [
                'data'      => 'name,subject,html_body,text_body,updated_by,updated',
                'required'  => 'name,subject,html_body,text_body',
                'unique'    => 'name',
                'encode'    => '',
                'table'     => 'core_plantillas_correo',
                'Post'      => $post
            ];
            $xParams  = ['DataCheck' => $DataCheck, 'query' => $query];
            $Response = $this->Base_insert($xParams);
        }
        // Si falla la ejecucion, se revierte de inmediato
        if ($Response['status'] === false) {
            $this->Base_transactionRollback();
            if (is_array($Response['error'] ?? null)) {
                Response::error('Datos inválidos', 400, $Response['error']);
            }
            Response::error('Error al operar con la Base de Datos', 500, $Response['error'] ?? '');
        }
        // Confirmar transacción
        $ResponseCommit = $this->Base_transactionCommit();
        if ($ResponseCommit['status'] === false) {
            $this->Base_transactionRollback();
            Response::error('Error al operar con la Base de Datos', 500, $ResponseCommit['error'] ?? '');
        }
        // Auditoria: nombre y largo, nunca el contenido
        AuditLogger::log('PLANTILLAS_CORREO', 'Usuario '.$usuario.' editó la plantilla de correo '.$post['name'].' (largo '.(strlen($post['html_body']) + strlen($post['text_body']) + strlen($post['subject'])).' bytes)');
        // Devuelvo código 200 (OK)
        Response::success([]);

    }

    /*******************************************************************/
    // Previsualizar (sin escrituras): render con las muestras. Devuelve {subject, html, text, error}
    /*******************************************************************/
    public function Previsualizar($f3 = null){

        // Validación del método HTTP
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            Response::error('Error en el Request Method', 405);
        }
        // Nombre del catalogo y textos (nunca arrays): 400 si falta o es ajeno
        $post = $this->contenidoDelPost();
        // El borrador debe superar la misma validacion que el guardado: nunca se renderiza contenido activo.
        // Los errores viajan en `error` (200), como un fallo de render
        $errores = InternalFunctionsPlantillasCorreo::validar($post['name'], $post['html_body'], $post['text_body'], $post['subject']);
        if ($errores !== []) {
            Response::success(['subject' => '', 'html' => '', 'text' => '', 'error' => implode(' ', $errores)]);
        }
        // Render con muestras
        $r = InternalFunctionsPlantillasCorreo::previsualizar($post['name'], $post['html_body'], $post['text_body'], $post['subject']);
        // El html sale armado para el iframe (meta CSP, sin <base>/<meta>); falla cerrado
        $r['html'] = InternalFunctionsPlantillasCorreo::armarSrcdocHtml((string)$r['html']) ?? '';
        Response::success($r);

    }

    /*******************************************************************/
    // Restaurar: vuelve al archivo base borrando la fila
    /*******************************************************************/
    public function Restaurar($f3 = null){

        // Validación del método HTTP
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            Response::error('Error en el Request Method', 405);
        }
        // El nombre debe estar en el catalogo (lista blanca)
        $nombre  = $this->nombreDelCatalogo($_POST['name'] ?? '');
        $usuario = $this->usuarioActual($f3);

        // Se inicia la transacción
        $this->Base_transactionBegin();
        // La fila se lee bloqueada (FOR UPDATE)
        $actual = $this->getFila($nombre, true);
        if ($actual['status'] !== true) {
            $this->Base_transactionRollback();
            Response::error('Error al operar con la Base de Datos', 500, $actual['error'] ?? '');
        }
        // Sin fila ya rige el archivo base: no hay nada que borrar (idempotente)
        if (empty($actual['data'])) {
            $this->Base_transactionRollback();
            Response::success([]);
        }
        // Base_delete descifra la PK: se envia cifrada
        $pkCifrada = $this->Codification->encryptDecrypt('encrypt', (int)$actual['data']['template_id']);
        if (!$this->isValidDecrypted($pkCifrada, 'text')) {
            $this->Base_transactionRollback();
            Response::error('Registro inválido', 400);
        }
        // Se genera la query
        $query = [
            'files'       => '',
            'table'       => 'core_plantillas_correo',
            'where'       => 'template_id',
            'SubCarpeta'  => '',
            'Post'        => ['template_id' => $pkCifrada['data']]
        ];
        // Preparo los datos
        $xParams  = ['query' => $query];
        // Ejecuto la query
        $Response = $this->Base_delete($xParams);
        // Si falla la ejecucion, se revierte de inmediato
        if ($Response['status'] === false) {
            $this->Base_transactionRollback();
            if (is_array($Response['error'] ?? null)) {
                Response::error('Datos inválidos', 400, $Response['error']);
            }
            Response::error('Error al operar con la Base de Datos', 500, $Response['error'] ?? '');
        }
        // Confirmar transacción
        $ResponseCommit = $this->Base_transactionCommit();
        if ($ResponseCommit['status'] === false) {
            $this->Base_transactionRollback();
            Response::error('Error al operar con la Base de Datos', 500, $ResponseCommit['error'] ?? '');
        }
        // Auditoria: solo el nombre
        AuditLogger::log('PLANTILLAS_CORREO', 'Usuario '.$usuario.' restauró la plantilla de correo base '.$nombre.' (se borró la personalización)');
        // Devuelvo código 200 (OK)
        Response::success([]);

    }

    /******************************************************************************/
    /*                            CONSULTAS INTERNAS                              */
    /******************************************************************************/
    /*******************************************************************/
    // Filas existentes para las listas (con el nombre del usuario que modifico)
    /*******************************************************************/
    private function getFilas(){
        $query = [
            'data'    => 'core_plantillas_correo.name,core_plantillas_correo.updated,usuarios_listado.Nombre AS Usuario',
            'table'   => 'core_plantillas_correo',
            'join'    => 'LEFT JOIN usuarios_listado ON usuarios_listado.idUsuario = core_plantillas_correo.updated_by',
            'where'   => '',
            'params'  => [],
            'group'   => '',
            'having'  => '',
            'order'   => 'core_plantillas_correo.name ASC'
        ];
        $xParams = ['query' => $query];
        return $this->Base_GetList($xParams);
    }

    /*******************************************************************/
    // Fila por nombre; con $bloquear (dentro de una transaccion) se lee con FOR UPDATE
    /*******************************************************************/
    private function getFila($nombre, $bloquear = false){
        $xParams = [
            'query'     => 'SELECT template_id, name, subject, html_body, text_body, updated, updated_by FROM core_plantillas_correo WHERE name = ?'.($bloquear ? ' FOR UPDATE' : ''),
            'params'    => [(string)$nombre],
            'singleRow' => true,
        ];
        return $this->Base_queryExecute($xParams);
    }

    /*******************************************************************/
    // Plantilla efectiva: la fila o, sin ella, el archivo base. ['status' => bool, 'data' => rowData]
    /*******************************************************************/
    private function getEfectiva($nombre){
        $fila = $this->getFila($nombre, false);
        if ($fila['status'] !== true) {
            return $fila;
        }
        if (!empty($fila['data'])) {
            return ['status' => true, 'data' => [
                'name'          => (string)$nombre,
                'subject'       => (string)$fila['data']['subject'],
                'html_body'     => (string)$fila['data']['html_body'],
                'text_body'     => (string)$fila['data']['text_body'],
                'personalizada' => true,
                'updated'       => (string)($fila['data']['updated'] ?? ''),
                'updated_by'    => $fila['data']['updated_by'] ?? null,
            ]];
        }
        $base = InternalFunctionsPlantillasCorreo::base($nombre);
        return ['status' => true, 'data' => [
            'name'          => (string)$nombre,
            'subject'       => (string)$base['subject'],
            'html_body'     => (string)$base['html'],
            'text_body'     => (string)$base['text'],
            'personalizada' => false,
            'updated'       => '',
            'updated_by'    => null,
        ]];
    }

    /******************************************************************************/
    /*                             Métodos privados                               */
    /******************************************************************************/
    /*******************************************************************/
    // Filas de las listas: una por plantilla del catalogo, con su estado (personalizada si hay fila)
    /*******************************************************************/
    private function armarLista($filas){
        $porNombre = [];
        foreach ((array)$filas as $f) {
            $porNombre[(string)$f['name']] = $f;
        }
        $rows = [];
        foreach (InternalFunctionsPlantillasCorreo::catalogo() as $nombre => $info) {
            $f = $porNombre[$nombre] ?? null;
            $rows[] = [
                'name'          => (string)$nombre,
                'titulo'        => $info['titulo'],
                'cuando'        => $info['cuando'],
                'personalizada' => $f !== null,
                'updated'       => $f !== null ? (string)($f['updated'] ?? '') : '',
                'Usuario'       => $f !== null ? (string)($f['Usuario'] ?? '') : '',
            ];
        }
        return $rows;
    }

    /*******************************************************************/
    // Nombre del catalogo (URL o POST): ausente, vacio, array o ajeno = 400
    /*******************************************************************/
    private function nombreDelCatalogo($raw){
        if (!InternalFunctionsPlantillasCorreo::existe($raw)) {
            Response::error('Plantilla inválida', 400);
        }
        return (string)$raw;
    }

    /*******************************************************************/
    // Nombre y textos del POST (name, subject, html_body, text_body), recortados. Nunca arrays; con tope de tamano
    /*******************************************************************/
    private function contenidoDelPost(){
        $nombre = $this->nombreDelCatalogo($_POST['name'] ?? '');
        $post   = ['name' => $nombre];
        foreach (['subject', 'html_body', 'text_body'] as $campo) {
            if (!isset($_POST[$campo]) || !is_string($_POST[$campo])) {
                Response::error('Datos inválidos', 400, [['message' => 'No ha llenado el campo obligatorio: '.$campo.'.']]);
            }
            $post[$campo] = trim($_POST[$campo]);
        }
        // Topes antes de validar o renderizar (el helper tambien los comprueba)
        if (strlen($post['html_body']) > InternalFunctionsPlantillasCorreo::MAX_BYTES
            || strlen($post['text_body']) > InternalFunctionsPlantillasCorreo::MAX_BYTES
            || strlen($post['subject']) > InternalFunctionsPlantillasCorreo::MAX_ASUNTO * 4) {
            Response::error('Datos inválidos', 400, [['message' => 'El contenido supera el tamaño máximo permitido.']]);
        }
        return $post;
    }

    /*******************************************************************/
    // Titulo, cuando y variables de la plantilla (catalogo del helper)
    /*******************************************************************/
    private function infoPlantilla($nombre){
        $catalogo = InternalFunctionsPlantillasCorreo::catalogo();
        return $catalogo[$nombre] ?? ['titulo' => (string)$nombre, 'cuando' => '', 'variables' => [], 'configurable' => false];
    }

    /*******************************************************************/
    // Identificador del usuario de la sesion
    /*******************************************************************/
    private function usuarioActual($f3){
        $userData = $this->getUserData($f3);
        return (int)($userData['UserID'] ?? 0);
    }

    /*******************************************************************/
    // Se validan los datos (la validacion de contenido la hace el helper)
    /*******************************************************************/
    private function dataCheck($POST){
        // Variables
        $DataChecking = [
            'emptyData'                  => 'name,html_body,text_body,subject',
            'encode'                     => '',
            'ValidarEmail'               => '',
            'ValidarNumero'              => isset($POST['template_id']) ? 'template_id' : '',
            'ValidarEntero'              => isset($POST['template_id']) ? 'template_id' : '',
            'ValidarRut'                 => '',
            'ValidarPatente'             => '',
            'ValidarFecha'               => '',
            'ValidarHora'                => '',
            'ValidarURL'                 => '',
            'ValidarLargoMinimo'         => '',
            'ValidarLargoMinimoN'        => '',
            'ValidarLargoMaximoPorCampo' => [
                'name'      => 60,
                'subject'   => InternalFunctionsPlantillasCorreo::MAX_ASUNTO,
                'html_body' => InternalFunctionsPlantillasCorreo::MAX_BYTES,
                'text_body' => InternalFunctionsPlantillasCorreo::MAX_BYTES,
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

}
