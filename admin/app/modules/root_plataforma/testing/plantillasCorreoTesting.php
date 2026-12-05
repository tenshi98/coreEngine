<?php
/*******************************************************************************************************************/
/*                                              Se define la clase                                                 */
/*******************************************************************************************************************/
/**
 * Class plantillasCorreoTesting
 *
 * Pruebas del administrador de plantillas de correo del core (`root_plataforma`): controlador `plantillasCorreo`,
 * helper `InternalFunctionsPlantillasCorreo`, tabla `core_plantillas_correo`, rutas, menu y vistas.
 *
 * Alcance: pruebas NO destructivas. `Update`, `Restaurar` y `Previsualizar` terminan en `Response::*` (que ejecuta `exit`),
 * por eso NO se invocan: se verifican por reflexion y lectura del fuente. El helper (validacion, render, vista previa)
 * se ejecuta de verdad porque es logica pura (usa una carpeta temporal que borra).
 *
 * @see skills/testing/SKILL.md
 */
class plantillasCorreoTesting extends ControllerBase {

    /*=========== Constantes de las pruebas ===========*/
    private const CONTROLADOR = 'plantillasCorreo';
    private const RUTA_WEB    = 'Core/plataforma/plantillasCorreo';
    private const VISTAS      = ['List', 'UpdateList', 'View', 'formEdit'];
    private const CASOS       = ['recuperar_password', 'reserva_creada', 'reserva_actualizada', 'prueba_correo'];

    /*******************************************************************/
    // Constructor
    /*******************************************************************/
    public function __construct(){
        $DB_conn_1     = Database::getSQLConnection(ConfigDataBase::MySQL_1);
        $queryBuilder  = new QueryBuilder();
        $checkData     = new CheckData();
        parent::__construct($DB_conn_1, $queryBuilder, $checkData);
    }

    /******************************************************************************/
    /*                                 EJECUCION                                  */
    /******************************************************************************/

    /**
     * Estructura: controlador, helper, archivos base, vistas, rutas del core y entradas de menu.
     */
    public function estructuraModuloTest(){
        $results = [];
        $mod = __DIR__.'/..';
        $this->addCase($results, 'controlador_existe', is_file($mod.'/controller/'.self::CONTROLADOR.'.php'), 'falta controller/'.self::CONTROLADOR.'.php');
        $this->addCase($results, 'helper_existe', is_file($mod.'/functions/InternalFunctionsPlantillasCorreo.php'), 'falta el helper InternalFunctionsPlantillasCorreo');
        foreach (self::VISTAS as $v) {
            $this->addCase($results, 'vista_'.$v, is_file($mod.'/views/'.self::CONTROLADOR.'-'.$v.'.php'), 'falta la vista '.self::CONTROLADOR.'-'.$v.'.php');
        }
        foreach (self::CASOS as $c) {
            foreach (['.html', '.txt', '.subject.txt'] as $ext) {
                $this->addCase($results, 'base_'.$c.$ext, is_file($mod.'/functions/plantillas_correo_base/'.$c.$ext), 'falta el archivo base '.$c.$ext);
            }
        }
        $this->addCase($results, 'base_layout', is_file($mod.'/functions/plantillas_correo_base/_layout.html'), 'falta _layout.html');

        // Rutas del core (solo super administrador): GET y POST con el handler correcto
        $rutas = $this->leer(__DIR__.'/../../../utils/userAdmin.php');
        $esperadas = [
            "GET /Core/plataforma/plantillasCorreo/listAll"        => 'plantillasCorreo->listAll',
            "GET /Core/plataforma/plantillasCorreo/view/@nombre"   => 'plantillasCorreo->View',
            "GET /Core/plataforma/plantillasCorreo/getID/@nombre"  => 'plantillasCorreo->GetID',
            "GET /Core/plataforma/plantillasCorreo/updateList"     => 'plantillasCorreo->UpdateList',
            "POST /Core/plataforma/plantillasCorreo/update"        => 'plantillasCorreo->Update',
            "POST /Core/plataforma/plantillasCorreo/previsualizar" => 'plantillasCorreo->Previsualizar',
            "POST /Core/plataforma/plantillasCorreo/restaurar"     => 'plantillasCorreo->Restaurar',
        ];
        foreach ($esperadas as $ruta => $handler) {
            $this->addCase($results, 'ruta_'.str_replace([' ', '/', '@'], '_', $ruta), preg_match('#route\(\''.preg_quote($ruta, '#').'\',\s*\''.preg_quote($handler, '#').'\'\)#', $rutas) === 1, 'ruta '.$ruta.' -> '.$handler.' no registrada');
        }
        $this->addCase($results, 'ruta_sin_delete_ni_insert', !str_contains($rutas, 'plantillasCorreo->Delete') && !str_contains($rutas, 'plantillasCorreo->Insert'), 'el catalogo es fijo: no debe haber alta ni baja');
        $this->addCase($results, 'ruta_sin_versionado', !str_contains($rutas, 'plantillasCorreo/historial') && !str_contains($rutas, 'plantillasCorreo/restaurarVersion'), 'el administrador no versiona');

        // Menu: ambas variantes, debajo de «Configuracion Sistema»
        foreach (['user-header-admin-menu.php', 'user-header-admin.php'] as $t) {
            $src = $this->leer(__DIR__.'/../../../templates/'.$t);
            $iConf = strpos($src, '/Core/plataforma/configuracion/resumen');
            $iPlan = strpos($src, '/Core/plataforma/plantillasCorreo/listAll');
            $iInst = strpos($src, '/Core/plataforma/instalacion/resumen');
            $this->addCase($results, 'menu_'.$t, $iConf !== false && $iPlan !== false && $iInst !== false && $iConf < $iPlan && $iPlan < $iInst, 'la entrada «Plantillas de Correo» debe estar entre «Configuracion Sistema» e «Instalacion de Modulos» en '.$t);
        }
        return $results;
    }

    /**
     * Contrato del controlador: metodos publicos, sin versionado, validacion, transaccion y auditoria (por reflexion y fuente).
     */
    public function controladorContratoTest(){
        $results = [];
        $src = $this->leer(__DIR__.'/../controller/'.self::CONTROLADOR.'.php');
        $rc  = new ReflectionClass('plantillasCorreo');
        $this->addCase($results, 'extiende_ControllerBase', $rc->isSubclassOf('ControllerBase'), 'debe extender ControllerBase');
        foreach (['listAll', 'UpdateList', 'View', 'GetID', 'Update', 'Previsualizar', 'Restaurar'] as $m) {
            $this->addCase($results, 'metodo_publico_'.$m, $rc->hasMethod($m) && $rc->getMethod($m)->isPublic(), 'falta el metodo publico '.$m);
        }
        foreach (['Insert', 'Delete', 'Historial', 'RestaurarVersion', 'guardarVersion'] as $m) {
            $this->addCase($results, 'sin_'.$m, !$rc->hasMethod($m), 'el administrador no debe tener '.$m.' (catalogo fijo, sin versionado)');
        }
        $this->addCase($results, 'sin_tabla_versiones', !str_contains($src, 'asistente_correos_versiones'), 'no debe tocar la tabla de versiones');
        foreach (['Update', 'Previsualizar', 'Restaurar'] as $m) {
            $cuerpo = $this->cuerpoMetodo($src, $m);
            $this->addCase($results, 'verbo_POST_'.$m, str_contains($cuerpo, "REQUEST_METHOD'] !== 'POST'") && str_contains($cuerpo, '405'), $m.' debe responder 405 si no es POST');
        }
        $upd = $this->cuerpoMetodo($src, 'Update');
        $this->addCase($results, 'update_valida_con_helper', str_contains($upd, 'InternalFunctionsPlantillasCorreo::validar('), 'Update debe validar el contenido con el helper');
        $this->addCase($results, 'update_transaccion', str_contains($upd, 'Base_transactionBegin') && str_contains($upd, 'Base_transactionCommit') && str_contains($upd, 'Base_transactionRollback'), 'Update debe usar transaccion');
        $this->addCase($results, 'update_for_update', str_contains($src, 'FOR UPDATE'), 'la fila se debe leer con FOR UPDATE dentro de la transaccion');
        $this->addCase($results, 'update_auditoria_sin_contenido', str_contains($upd, "AuditLogger::log('PLANTILLAS_CORREO'") && !str_contains($upd, "html_body'].'"), 'la auditoria registra nombre y largo, no el contenido');
        $this->addCase($results, 'update_usuario_del_servidor', str_contains($upd, "\$post['updated_by']") && str_contains($upd, "\$post['updated']"), 'updated_by y updated los fija el servidor');
        $this->addCase($results, 'previsualizar_no_escribe', !str_contains($this->cuerpoMetodo($src, 'Previsualizar'), 'Base_insert') && !str_contains($this->cuerpoMetodo($src, 'Previsualizar'), 'Base_update'), 'Previsualizar no debe escribir');
        $this->addCase($results, 'previsualizar_srcdoc', str_contains($this->cuerpoMetodo($src, 'Previsualizar'), 'armarSrcdocHtml'), 'la vista previa debe salir armada para iframe sandbox');
        $this->addCase($results, 'restaurar_borra_por_pk_cifrada', str_contains($this->cuerpoMetodo($src, 'Restaurar'), 'Base_delete') && str_contains($this->cuerpoMetodo($src, 'Restaurar'), "encryptDecrypt('encrypt'"), 'Restaurar borra con la PK cifrada');
        $this->addCase($results, 'nombre_lista_blanca', str_contains($src, 'InternalFunctionsPlantillasCorreo::existe($raw)'), 'el nombre debe validarse contra el catalogo');
        $this->addCase($results, 'sin_sql_con_variables', preg_match('/SELECT[^\'"]*\'\s*\.\s*\$(?!bloquear)/', $src) === 0, 'las consultas no deben concatenar variables (solo FOR UPDATE)');
        return $results;
    }

    /**
     * Helper: el catalogo, los archivos base y las variables estan completos y son validos.
     */
    public function catalogoYBaseTest(){
        $results = [];
        $cat = InternalFunctionsPlantillasCorreo::catalogo();
        $this->addCase($results, 'catalogo_claves', array_keys($cat) === self::CASOS, 'claves del catalogo: '.implode(',', array_keys($cat)));
        foreach ($cat as $n => $info) {
            $this->addCase($results, 'catalogo_info_'.$n, $info['titulo'] !== '' && $info['cuando'] !== '' && is_array($info['variables']) && $info['variables'] !== [], $n.': titulo, cuando y variables obligatorios');
            $base = InternalFunctionsPlantillasCorreo::base($n);
            $this->addCase($results, 'base_con_contenido_'.$n, trim($base['html']) !== '' && trim($base['text']) !== '' && trim($base['subject']) !== '', $n.': el archivo base no puede estar vacio');
            $errores = InternalFunctionsPlantillasCorreo::validar($n, $base['html'], $base['text'], $base['subject']);
            $this->addCase($results, 'base_valida_'.$n, $errores === [], $n.': el archivo base no supera la validacion: '.implode(' | ', $errores));
            // Toda variable declarada se usa en alguna parte del html o del texto (sin variables huerfanas)
            foreach (array_keys($info['variables']) as $var) {
                $usada = str_contains($base['html'].$base['text'].$base['subject'], '{{'.$var.'}}');
                $this->addCase($results, 'variable_usada_'.$n.'_'.$var, $usada, $n.': la variable '.$var.' esta declarada y la plantilla base no la usa');
            }
            // Las muestras cubren exactamente las variables declaradas
            $this->addCase($results, 'muestras_'.$n, array_keys(InternalFunctionsPlantillasCorreo::muestras($n)) === array_keys($info['variables']), $n.': las muestras deben coincidir con las variables declaradas');
        }
        $this->addCase($results, 'configurables_sin_prueba', array_keys(InternalFunctionsPlantillasCorreo::casosConfigurables()) === ['recuperar_password', 'reserva_creada', 'reserva_actualizada'], 'la prueba no es configurable (es un envio manual)');
        $this->addCase($results, 'existe_lista_blanca', InternalFunctionsPlantillasCorreo::existe('recuperar_password') && !InternalFunctionsPlantillasCorreo::existe('otra') && !InternalFunctionsPlantillasCorreo::existe('') && !InternalFunctionsPlantillasCorreo::existe(['recuperar_password']) && !InternalFunctionsPlantillasCorreo::existe(null), 'existe() debe aceptar solo nombres del catalogo (texto)');
        $lanza = false;
        try { InternalFunctionsPlantillasCorreo::base('no_existe'); } catch (InvalidArgumentException $e) { $lanza = true; }
        $this->addCase($results, 'base_desconocida_lanza', $lanza, 'base() de una plantilla ajena debe lanzar InvalidArgumentException');
        return $results;
    }

    /**
     * Helper: validacion de seguridad y de variables (lo que el administrador rechaza al guardar).
     */
    public function validacionTest(){
        $results = [];
        $n   = 'recuperar_password';
        $b   = InternalFunctionsPlantillasCorreo::base($n);
        $val = fn(string $html, ?string $text = null, ?string $subject = null) => InternalFunctionsPlantillasCorreo::validar($n, $html, $text ?? $b['text'], $subject ?? $b['subject']);
        $contiene = fn(array $e, string $s) => str_contains(implode(' | ', $e), $s);

        $this->addCase($results, 'rechaza_script', $contiene($val('<p>{{email}}</p><script>alert(1)</script>'), '<script>'), 'debe rechazar <script>');
        $this->addCase($results, 'rechaza_iframe', $val('<iframe src="x"></iframe>{{email}}') !== [], 'debe rechazar <iframe>');
        $this->addCase($results, 'rechaza_on_evento', $contiene($val('<p onclick="x()">{{email}} {{reset_url}} {{vigencia_min}}</p>'), 'evento'), 'debe rechazar atributos on*');
        $this->addCase($results, 'rechaza_javascript_url', $val('<a href="javascript:alert(1)">{{email}}</a>') !== [], 'debe rechazar enlaces javascript:');
        $this->addCase($results, 'rechaza_data_url', $val('<a href="data:text/html;base64,AAAA">{{email}}</a>') !== [], 'debe rechazar enlaces data:');
        $this->addCase($results, 'rechaza_img_externa', $contiene($val('<img src="https://x.test/a.png"> {{email}}'), 'imágenes externas'), 'debe rechazar imagenes externas');
        $this->addCase($results, 'rechaza_etiqueta_fuera_lista', $val('<form action="x">{{email}}</form>') !== [], 'debe rechazar etiquetas fuera de la lista blanca');
        $this->addCase($results, 'rechaza_triple_llave', $contiene($val('<p>{{{email}}}</p>'), '{{{'), 'debe rechazar {{{ }}} (valor sin escapar)');
        $this->addCase($results, 'rechaza_variable_desconocida', $contiene($val('<p>{{email}} {{no_existe}}</p>'), 'no_existe'), 'debe rechazar variables que la plantilla no recibe');
        $this->addCase($results, 'rechaza_llaves_sin_cerrar', $val('<p>{{#if email}} {{email}}</p>') !== [], 'debe rechazar un bloque {{#if}} sin cerrar');
        $this->addCase($results, 'rechaza_html_vacio', $val('   ') !== [], 'debe rechazar HTML vacio');
        $this->addCase($results, 'rechaza_texto_vacio', $val($b['html'], '  ') !== [], 'debe rechazar texto plano vacio');
        $this->addCase($results, 'rechaza_asunto_vacio', $val($b['html'], null, ' ') !== [], 'debe rechazar asunto vacio');
        $this->addCase($results, 'rechaza_asunto_multilinea', $val($b['html'], null, "Hola\nBcc: x@y.cl") !== [], 'debe rechazar asunto con salto de linea (header injection)');
        $this->addCase($results, 'rechaza_asunto_largo', $val($b['html'], null, str_repeat('a', InternalFunctionsPlantillasCorreo::MAX_ASUNTO + 1)) !== [], 'debe rechazar asunto sobre el maximo');
        $this->addCase($results, 'rechaza_html_gigante', $val(str_repeat('<p>x</p>', InternalFunctionsPlantillasCorreo::MAX_BYTES)) !== [], 'debe rechazar HTML sobre el maximo');
        $this->addCase($results, 'rechaza_plantilla_ajena', InternalFunctionsPlantillasCorreo::validar('otra', '<p>x</p>', 'x', 'x') !== [], 'debe rechazar un nombre fuera del catalogo');
        $this->addCase($results, 'acepta_contenido_propio', $val('<h1>Hola</h1><p>{{email}}</p><p><a href="{{reset_url}}">Entrar</a> {{vigencia_min}} min</p>') === [], 'debe aceptar contenido valido con variables del caso: '.implode(' | ', $val('<h1>Hola</h1><p>{{email}}</p><p><a href="{{reset_url}}">Entrar</a> {{vigencia_min}} min</p>')));
        $this->addCase($results, 'acepta_condicional', $val('{{#if email}}<p>{{email}}</p>{{else}}<p>-</p>{{/if}}<p>{{reset_url}} {{vigencia_min}}</p>') === [], 'debe aceptar {{#if}}/{{else}}');
        return $results;
    }

    /**
     * Helper: vista previa y render (marco comun, escape de variables, srcdoc para iframe).
     */
    public function renderYVistaPreviaTest(){
        $results = [];
        $n = 'recuperar_password';
        $b = InternalFunctionsPlantillasCorreo::base($n);
        $r = InternalFunctionsPlantillasCorreo::previsualizar($n, $b['html'], $b['text'], $b['subject']);
        $this->addCase($results, 'previsualiza_sin_error', $r['error'] === null, 'la plantilla base debe previsualizarse: '.(string) $r['error']);
        $this->addCase($results, 'preview_asunto', $r['subject'] === 'Recuperación de contraseña', 'asunto renderizado: '.$r['subject']);
        $this->addCase($results, 'preview_variables_en_html', str_contains($r['html'], 'usuario@ejemplo.cl') && str_contains($r['html'], 'token=abc123') && str_contains($r['html'], '60 minutos'), 'el html debe traer las muestras');
        $this->addCase($results, 'preview_variables_en_texto', str_contains($r['text'], 'usuario@ejemplo.cl') && !str_contains($r['text'], '{{'), 'el texto debe traer las muestras y no dejar llaves');
        $this->addCase($results, 'preview_marco_comun', str_contains($r['html'], '<!DOCTYPE html>') && str_contains($r['html'], 'Nombre del sistema') && str_contains($r['html'], 'contacto@ejemplo.cl') && str_contains($r['html'], 'facebook.com/ejemplo'), 'el marco comun debe aplicar marca, contacto y redes');
        $this->addCase($results, 'preview_sin_llaves', !str_contains($r['html'], '{{'), 'no deben quedar llaves sin resolver');

        // Escape: una variable con HTML no se interpreta
        $e = InternalFunctionsPlantillasCorreo::renderizar('reserva_creada', '<p>{{nombre}}</p>', '{{nombre}}', 'Hola {{nombre}}', ['nombre' => '<b>Ana</b> & "co"', 'apellido' => 'x', 'estado' => 'y'], InternalFunctionsPlantillasCorreo::globalesMuestra());
        $this->addCase($results, 'escapa_variables_html', str_contains($e['html'], '&lt;b&gt;Ana&lt;/b&gt; &amp; &quot;co&quot;') && !str_contains($e['html'], '<b>Ana</b>'), 'las variables se escapan en el html');
        $this->addCase($results, 'texto_y_asunto_sin_escape', str_contains($e['text'], '<b>Ana</b> & "co"') && str_contains($e['subject'], '<b>Ana</b>'), 'el texto plano y el asunto no se escapan como html');
        $this->addCase($results, 'asunto_una_linea', !preg_match('/[\r\n]/', InternalFunctionsPlantillasCorreo::renderizar('prueba_correo', '<p>{{mensaje}}</p>', '{{mensaje}}', '{{asunto}}', ['asunto' => "Uno\r\nBcc: x@y.cl", 'mensaje' => 'm', 'motor' => 'SMTP'], InternalFunctionsPlantillasCorreo::globalesMuestra())['subject']), 'el asunto renderizado no puede tener saltos de linea');
        $this->addCase($results, 'render_sin_carpeta_residual', glob(rtrim(sys_get_temp_dir(), '/').'/plantillas_correo_*') === [] , 'el render no debe dejar carpetas temporales');
        $lanza = false;
        try { InternalFunctionsPlantillasCorreo::renderizar('otra', 'x', 'x', 'x', [], []); } catch (InvalidArgumentException $ex) { $lanza = true; }
        $this->addCase($results, 'render_ajena_lanza', $lanza, 'renderizar() de un nombre ajeno debe lanzar');

        // Previsualizar nunca lanza
        $p = InternalFunctionsPlantillasCorreo::previsualizar('otra', 'x', 'x', 'x');
        $this->addCase($results, 'previsualizar_no_lanza', $p['error'] !== null && $p['html'] === '', 'previsualizar() de un nombre ajeno devuelve error, no excepcion');
        $p = InternalFunctionsPlantillasCorreo::previsualizar($n, '{{#if email}}', 'x', 'x');
        $this->addCase($results, 'previsualizar_llaves_rotas', $p['error'] !== null, 'una plantilla con bloque sin cerrar devuelve error');

        // srcdoc
        $s = InternalFunctionsPlantillasCorreo::armarSrcdocHtml('<!DOCTYPE html><html><head><meta http-equiv="refresh" content="0;url=x"><base href="http://x"></head><body>ok</body></html>');
        $this->addCase($results, 'srcdoc_quita_meta_base', is_string($s) && !str_contains($s, 'refresh') && !str_contains($s, '<base') && str_contains($s, 'Content-Security-Policy') && str_contains($s, 'ok'), 'srcdoc debe quitar meta y base y antepner la CSP');
        $this->addCase($results, 'srcdoc_meta_partida', is_string($s = InternalFunctionsPlantillasCorreo::armarSrcdocHtml('<m<meta>eta http-equiv="refresh" content="0">x')) && !str_contains(str_replace(InternalFunctionsAsistenteCorreosPlantillas::metaCsp(), '', $s), '<meta'), 'una etiqueta meta partida no debe reensamblarse');
        return $results;
    }

    /**
     * Controlador: armado de la lista (una fila por plantilla del catalogo, personalizada si hay fila).
     */
    public function armarListaTest(){
        $results = [];
        $rc   = new ReflectionClass('plantillasCorreo');
        $inst = $rc->newInstanceWithoutConstructor();
        $m    = $rc->getMethod('armarLista');
        $m->setAccessible(true);
        $rows = $m->invoke($inst, [['name' => 'reserva_creada', 'updated' => '2026-12-01 10:00:00', 'Usuario' => 'Ana']]);
        $this->addCase($results, 'lista_una_fila_por_plantilla', count($rows) === count(self::CASOS), 'debe haber una fila por plantilla del catalogo');
        $por = [];
        foreach ($rows as $r) { $por[$r['name']] = $r; }
        $this->addCase($results, 'lista_personalizada', $por['reserva_creada']['personalizada'] === true && $por['reserva_creada']['Usuario'] === 'Ana' && $por['reserva_creada']['updated'] === '2026-12-01 10:00:00', 'la fila existente se marca personalizada con usuario y fecha');
        $this->addCase($results, 'lista_base', $por['recuperar_password']['personalizada'] === false && $por['recuperar_password']['updated'] === '' && $por['recuperar_password']['Usuario'] === '', 'sin fila rige el archivo base');
        $rows = $m->invoke($inst, []);
        $this->addCase($results, 'lista_vacia_todas_base', count(array_filter($rows, fn($r) => $r['personalizada'])) === 0, 'sin filas ninguna es personalizada');

        // nombreDelCatalogo y contenido del POST se verifican por lectura (responden con exit)
        $src = $this->leer(__DIR__.'/../controller/'.self::CONTROLADOR.'.php');
        $this->addCase($results, 'post_solo_texto', str_contains($src, '!is_string($_POST[$campo])'), 'los campos del POST deben ser texto (nunca arrays)');
        $this->addCase($results, 'post_tope_tamano', str_contains($src, 'InternalFunctionsPlantillasCorreo::MAX_BYTES') && str_contains($src, 'MAX_ASUNTO * 4'), 'el POST tiene tope de tamano antes de validar');
        return $results;
    }

    /**
     * Base de datos: la tabla existe con su clave unica (migracion de install.sql aplicada) y las lecturas funcionan.
     */
    public function tablaTest(){
        $results = [];
        $db = Database::getSQLConnection(ConfigDataBase::MySQL_1);
        $cols = [];
        foreach ($db->exec('SHOW COLUMNS FROM core_plantillas_correo') as $c) { $cols[$c['Field']] = $c['Type']; }
        $this->addCase($results, 'tabla_columnas', array_keys($cols) === ['template_id', 'name', 'subject', 'html_body', 'text_body', 'updated_by', 'updated'], 'columnas: '.implode(',', array_keys($cols)));
        $idx = [];
        foreach ($db->exec('SHOW INDEX FROM core_plantillas_correo') as $i) { $idx[$i['Key_name']][] = ['col' => $i['Column_name'], 'unique' => (int) $i['Non_unique'] === 0]; }
        $this->addCase($results, 'tabla_unica_name', isset($idx['uk_core_plantillas_correo_name']) && $idx['uk_core_plantillas_correo_name'][0]['col'] === 'name' && $idx['uk_core_plantillas_correo_name'][0]['unique'], 'falta la clave unica por name');
        $this->addCase($results, 'tabla_mediumtext', ($cols['html_body'] ?? '') === 'mediumtext' && ($cols['text_body'] ?? '') === 'mediumtext', 'html_body y text_body deben ser mediumtext');
        $sql = $this->leer(__DIR__.'/../../installer/files/install.sql');
        $this->addCase($results, 'install_sql_tabla', str_contains($sql, 'CREATE TABLE `core_plantillas_correo`') && str_contains($sql, 'uk_core_plantillas_correo_name'), 'install.sql debe crear la tabla para instalaciones nuevas');
        // Filas existentes: solo nombres del catalogo (nada ajeno entra por la UI)
        $ajenas = $db->exec('SELECT name FROM core_plantillas_correo');
        $ok = true; $nombre = '';
        foreach ($ajenas as $f) { if (!InternalFunctionsPlantillasCorreo::existe($f['name'])) { $ok = false; $nombre = $f['name']; } }
        $this->addCase($results, 'filas_solo_del_catalogo', $ok, 'hay una fila con un nombre ajeno al catalogo: '.$nombre);
        return $results;
    }

    /******************************************************************************/
    /*                                  HELPERS                                   */
    /******************************************************************************/
    private function addCase(array &$results, string $caso, bool $ok, string $razon = ''){
        $results[$caso] = $ok ? 'OK' : 'FALLO: '.$razon;
    }

    private function leer(string $ruta): string {
        return is_file($ruta) ? (string) file_get_contents($ruta) : '';
    }

    /** Cuerpo (texto) de un metodo del fuente: desde su firma hasta el siguiente metodo */
    private function cuerpoMetodo(string $src, string $metodo): string {
        if (preg_match('/function '.preg_quote($metodo, '/').'\s*\(.*?(?=\n    (?:public|private|protected) function |\z)/s', $src, $m) === 1) {
            return $m[0];
        }
        return '';
    }

}
