<?php
/*******************************************************************************************************************/
/*                                              Se define la clase                                                 */
/*******************************************************************************************************************/
/**
 * Class mailTemplateServiceTesting
 *
 * Pruebas de `MailTemplateService` (envio por plantillas del sistema), de la configuracion por caso (`checkCorreo`,
 * `SystemConfigService::KEYS`) y de la limpieza del refactor (sin `Base_*Mail`, sin `templates/Mail`, sin rutas antiguas).
 * No envia correo: usa un transporte falso inyectado; solo lee la BD (`core_sistemas`, `core_plantillas_correo`).
 *
 * @see skills/testing/SKILL.md
 */
class mailTemplateServiceTesting extends ControllerBase {

    /** Raiz del admin (admin/app) */
    private const APP = __DIR__ . '/../../..';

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
     * prepare(): activo, motor (forzado > caso > global), copia, logo absoluto, redes y plantilla invalida.
     */
    public function prepareTest(){
        $results = [];
        $tpl  = InternalFunctionsPlantillasCorreo::base('recuperar_password');
        $vars = InternalFunctionsPlantillasCorreo::muestras('recuperar_password');
        $sys  = ['Config_motorEmail' => 1, 'Sistema_Nombre' => 'Mi Sistema', 'Sistema_IMGLogo' => '/archivos/logo.png', 'MainPathUrl' => '', 'Sistema_Email' => 'c@ejemplo.cl'];
        $p = fn(array $s = [], array $o = [], ?array $t = null, ?array $v = null, string $origen = 'https://app.ejemplo.cl') => MailTemplateService::prepare('recuperar_password', $s + $sys, $t ?? $tpl, 'dest@ejemplo.cl', $v ?? $vars, $origen, $o);

        $r = $p();
        $this->addCase($results, 'ok_por_defecto', is_array($r) && $r['motor'] === 1 && $r['msg']['to'] === 'dest@ejemplo.cl' && $r['msg']['cc'] === [], 'sin config propia usa el motor global y activo por defecto');
        $this->addCase($results, 'mensaje_completo', is_array($r) && $r['msg']['subject'] !== '' && str_contains($r['msg']['html'], 'https://ejemplo.cl/reset-password?token=abc123') && $r['msg']['text'] !== '', 'asunto, html con el enlace y texto');
        $this->addCase($results, 'logo_absoluto', is_array($r) && str_contains($r['msg']['html'], 'https://app.ejemplo.cl/archivos/logo.png'), 'el logo relativo debe volverse absoluto con el origen');
        $r2 = $p(['MainPathUrl' => 'https://cdn.ejemplo.cl']);
        $this->addCase($results, 'logo_con_mainpath', is_array($r2) && str_contains($r2['msg']['html'], 'https://cdn.ejemplo.cl/archivos/logo.png'), 'MainPathUrl absoluto prevalece');
        $r3 = $p(['Sistema_IMGLogo' => 'javascript:alert(1)']);
        $this->addCase($results, 'logo_no_http_descartado', is_array($r3) && !str_contains($r3['msg']['html'], 'javascript:'), 'un logo que no es http(s) ni ruta se descarta');

        // Activo
        $d = $p(['Correo_recuperar_password_Activo' => 1]);
        $this->addCase($results, 'desactivado', $d instanceof MailResult && $d->ok === false && $d->code === 'disabled', 'Activo=1 (No) debe devolver code=disabled');
        $d2 = $p(['Correo_recuperar_password_Activo' => 1], ['ignorarActivo' => true]);
        $this->addCase($results, 'desactivado_ignorado', is_array($d2), 'ignorarActivo envia aunque este desactivado');

        // Motor
        $m = $p(['Correo_recuperar_password_Motor' => 3]);
        $this->addCase($results, 'motor_del_caso', is_array($m) && $m['motor'] === 3, 'el motor del caso prevalece sobre el global');
        $m = $p(['Correo_recuperar_password_Motor' => 3], ['motor' => 2]);
        $this->addCase($results, 'motor_forzado', is_array($m) && $m['motor'] === 2, 'el motor forzado prevalece sobre el del caso');
        $m = $p(['Correo_recuperar_password_Motor' => 0, 'Config_motorEmail' => 2]);
        $this->addCase($results, 'motor_cero_usa_global', is_array($m) && $m['motor'] === 2, 'motor 0 = global');
        foreach ([[0, 0], [9, 0], [0, 7]] as $i => [$caso, $glob]) {
            $m = $p(['Correo_recuperar_password_Motor' => $caso, 'Config_motorEmail' => $glob]);
            if ($caso === 9) { $m = $p(['Correo_recuperar_password_Motor' => 9]); }
            $this->addCase($results, 'motor_invalido_'.$i, $m instanceof MailResult && $m->code === 'config', 'un motor inexistente devuelve code=config (sin valor por defecto)');
        }

        // Copia
        $c = $p(['Correo_recuperar_password_CC' => 'a@ejemplo.cl; b@ejemplo.cl, malo ,,c@ejemplo.cl']);
        $this->addCase($results, 'cc_filtrado', is_array($c) && $c['msg']['cc'] === ['a@ejemplo.cl', 'b@ejemplo.cl', 'c@ejemplo.cl'], 'CC separada por coma/punto y coma, sin invalidos: '.json_encode($c['msg']['cc'] ?? null));

        // Redes: solo http(s)
        $s = $p(['Social_Facebook' => 'https://fb.com/x', 'Social_X' => 'javascript:alert(1)']);
        $this->addCase($results, 'redes_solo_http', is_array($s) && str_contains($s['msg']['html'], 'https://fb.com/x') && !str_contains($s['msg']['html'], 'javascript:'), 'solo redes http(s)');

        // Plantilla invalida / vacia
        $t = $p([], [], ['subject' => 'A', 'html' => '<p>{{#if x}}</p>', 'text' => 'x']);
        $this->addCase($results, 'plantilla_con_error', $t instanceof MailResult && $t->code === 'template', 'una plantilla que no renderiza devuelve code=template sin lanzar');
        $t = $p([], [], ['subject' => '   ', 'html' => '<p>x</p>', 'text' => 'x']);
        $this->addCase($results, 'asunto_vacio', $t instanceof MailResult && $t->code === 'template', 'asunto vacio = code=template');
        return $results;
    }

    /**
     * send() contra la BD real con transporte falso: forzado, caso desconocido y fallo propagado.
     */
    public function sendTest(){
        $results = [];
        $f3 = new class { public function get($k){ return $k === 'SCHEME' ? 'https' : 'app.ejemplo.cl'; } };
        $svc = new MailTemplateService();
        $fake = new class implements MailTransport {
            public array $msgs = [];
            public bool $ok = true;
            public function send(array $msg): MailResult { $this->msgs[] = $msg; return $this->ok ? MailResult::ok('falso') : MailResult::fail('falso', 'rejected', 'rechazado'); }
        };
        $svc->setTransport($fake);

        $r = $svc->send($f3, 'no_existe', 'a@b.cl', []);
        $this->addCase($results, 'clave_desconocida', $r->ok === false && $r->code === 'template' && $fake->msgs === [], 'un caso fuera del catalogo no envia');
        $r = $svc->send($f3, '../x', 'a@b.cl', []);
        $this->addCase($results, 'clave_traversal', $r->ok === false && $fake->msgs === [], 'una clave con ../ no envia');

        $r = $svc->send($f3, 'prueba_correo', 'dest@ejemplo.cl', ['asunto' => 'Asunto <b>X</b>', 'mensaje' => '<script>alert(1)</script>', 'motor' => 'SMTP'], ['motor' => 1, 'ignorarActivo' => true]);
        $m = $fake->msgs[0] ?? null;
        $this->addCase($results, 'envio_forzado_ok', $r->ok === true && $r->provider === 'falso' && $m !== null && $m['to'] === 'dest@ejemplo.cl', 'envio con motor forzado: '.json_encode($r->toArray()));
        $this->addCase($results, 'variables_escapadas', $m !== null && !str_contains($m['html'], '<script>') && !str_contains($m['html'], '<b>X</b>'), 'las variables {{ }} se escapan en el html');
        $this->addCase($results, 'asunto_renderizado', $m !== null && trim($m['subject']) !== '' && !str_contains($m['subject'], '{{'), 'el asunto sale renderizado');

        $fake->ok = false;
        $r = $svc->send($f3, 'prueba_correo', 'dest@ejemplo.cl', ['asunto' => 'a', 'mensaje' => 'b', 'motor' => 'SMTP'], ['motor' => 2, 'ignorarActivo' => true]);
        $this->addCase($results, 'fallo_propagado', $r->ok === false && $r->code === 'rejected', 'el fallo del transporte se devuelve tal cual');
        return $results;
    }

    /**
     * Configuracion por caso: KEYS coherentes con el catalogo y checkCorreo() (via reflexion).
     */
    public function configPorCasoTest(){
        $results = [];
        $ref  = new ReflectionClass('SystemConfigService');
        $keys = $ref->getReflectionConstant('KEYS')->getValue();
        foreach (InternalFunctionsPlantillasCorreo::casosConfigurables() as $caso => $t) {
            $this->addCase($results, 'keys_'.$caso, ($keys['Correo_'.$caso.'_Activo'] ?? null) === ['int', 2] && ($keys['Correo_'.$caso.'_Motor'] ?? null) === ['int', 0] && ($keys['Correo_'.$caso.'_CC'] ?? null) === ['string', ''], 'faltan o difieren las claves Correo_'.$caso.'_*');
        }
        $this->addCase($results, 'prueba_no_configurable', !isset(InternalFunctionsPlantillasCorreo::casosConfigurables()['prueba_correo']) && !isset($keys['Correo_prueba_correo_Activo']), 'prueba_correo no es configurable');
        $extras = array_filter(array_keys($keys), fn($k) => str_starts_with($k, 'Correo_') && !preg_match('/^Correo_('.implode('|', array_map('preg_quote', array_keys(InternalFunctionsPlantillasCorreo::casosConfigurables()))).')_(Activo|Motor|CC)$/', $k));
        $this->addCase($results, 'keys_sin_huerfanas', $extras === [], 'claves Correo_* fuera del catalogo: '.implode(',', $extras));

        $obj = (new ReflectionClass('sistemaOpciones'))->newInstanceWithoutConstructor();
        $m = new ReflectionMethod($obj, 'checkCorreo');
        $m->setAccessible(true);
        $c = fn(array $post) => $m->invoke($obj, $post);
        $this->addCase($results, 'check_vacio_ok', $c([]) === [], 'sin campos no hay errores');
        $this->addCase($results, 'check_valido_ok', $c(['Correo_recuperar_password_Activo' => '2', 'Correo_recuperar_password_Motor' => '3', 'Correo_recuperar_password_CC' => 'a@b.cl; c@d.cl']) === [], 'valores validos');
        $this->addCase($results, 'check_motor_cero_ok', $c(['Correo_reserva_creada_Motor' => '0']) === [], 'motor 0 = global es valido');
        foreach (['9', '-1', '1.5', 'x', '01x'] as $i => $v) {
            $this->addCase($results, 'check_motor_malo_'.$i, count($c(['Correo_reserva_creada_Motor' => $v])) === 1, 'motor '.$v.' debe rechazarse');
        }
        foreach (['0', '3', 'si'] as $i => $v) {
            $this->addCase($results, 'check_activo_malo_'.$i, count($c(['Correo_reserva_creada_Activo' => $v])) === 1, 'activo '.$v.' debe rechazarse');
        }
        $this->addCase($results, 'check_cc_invalido', count($c(['Correo_reserva_creada_CC' => 'ok@b.cl, malo'])) === 1, 'un correo invalido en CC se rechaza');
        $this->addCase($results, 'check_cc_larga', count($c(['Correo_reserva_creada_CC' => str_repeat('a', 256)])) === 1, 'CC de mas de 255 caracteres');
        $this->addCase($results, 'check_cc_array', count($c(['Correo_reserva_creada_CC' => ['x']])) === 1, 'CC como array se rechaza');
        $this->addCase($results, 'check_inyeccion_cc', count($c(['Correo_reserva_creada_CC' => "a@b.cl\r\nBcc: x@y.cl"])) === 1, 'CR/LF en CC se rechaza');
        return $results;
    }

    /**
     * Limpieza del refactor: sin Base_*Mail en ControllerBase, sin templates/Mail ni rutas antiguas, sitios intactos.
     */
    public function limpiezaTest(){
        $results = [];
        $root = realpath(self::APP.'/../..');
        $cb = (string) @file_get_contents($root.'/vendors/application/controller/ControllerBase.php');
        $this->addCase($results, 'controllerbase_leido', $cb !== '', 'no se pudo leer ControllerBase');
        $this->addCase($results, 'controllerbase_sin_mail', !preg_match('/function\s+Base_(SelectMail|SMTPMail|GMail|SendingBlue|TestMailTemplate)\b/', $cb), 'ControllerBase no debe tener Base_*Mail');
        $this->addCase($results, 'sin_templates_mail', !is_dir(self::APP.'/templates/Mail'), 'admin/app/templates/Mail debe haberse eliminado');
        $this->addCase($results, 'controllerweb_intacto', str_contains((string) @file_get_contents($root.'/vendors/application/controller/ControllerWeb.php'), 'function Base_SMTPMail'), 'ControllerWeb (sitios) conserva su envio');

        $usos = [];
        $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(self::APP, FilesystemIterator::SKIP_DOTS));
        foreach ($it as $f) {
            if ($f->getExtension() !== 'php' || str_contains($f->getPathname(), '/testing/')) { continue; }
            if (preg_match('/Base_(SelectMail|SMTPMail|GMail|SendingBlue|TestMailTemplate)\s*\(|templates\/Mail|mailTemplate_\d|send_(SMTPMail|GMail|SendingBlue)\b|Mail(Template)?Select\b/', (string) file_get_contents($f->getPathname()), $mm)) {
                $usos[] = substr($f->getPathname(), strlen(self::APP) + 1).' ('.$mm[0].')';
            }
        }
        $this->addCase($results, 'admin_sin_referencias', $usos === [], 'referencias a lo eliminado: '.implode('; ', $usos));
        $this->addCase($results, 'sin_vistas_antiguas', !is_file(__DIR__.'/../views/testeos-MailTemplate.php') && !is_file(__DIR__.'/../views/testeos-MailTemplateSelect.php'), 'las vistas de plantillas antiguas deben haberse eliminado');
        return $results;
    }

    /******************************************************************************/
    /*                                  HELPERS                                   */
    /******************************************************************************/
    private function addCase(array &$results, string $caso, bool $ok, string $razon = ''){
        $results[$caso] = $ok ? 'OK' : 'FALLO: '.$razon;
    }

}
