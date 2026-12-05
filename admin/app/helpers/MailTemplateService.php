<?php
/*******************************************************************************************************************/
/*                                              Se define la clase                                                 */
/*******************************************************************************************************************/
/**
 * Envio unificado de correos del sistema a partir de plantillas (SMTP, Gmail o SendingBlue).
 *
 * Flujo de `send()`: configuracion del caso de uso (Activo / Motor / CC en `core_sistemas.Config_Opciones`, claves
 * `Correo_<caso>_*`) -> plantilla (override de `core_plantillas_correo` o archivo base) -> render con el marco comun
 * (logo, direccion, contacto y redes del sistema) -> transporte del motor (`MailTransportFactory`). Siempre devuelve un
 * `MailResult`; nunca lanza ni deja warnings. Un fallo queda en el log del servidor sin credenciales.
 *
 * Reemplaza a `ControllerBase::Base_SelectMail/Base_SMTPMail/Base_GMail/Base_SendingBlue` en el admin.
 *
 * Claves de configuracion por caso (SystemConfigService::KEYS): `Correo_<caso>_Activo` (1 = No, 2 = Si; por defecto 2),
 * `Correo_<caso>_Motor` (0 = el motor global `Config_motorEmail`; 1 SMTP, 2 Gmail, 3 SendingBlue) y `Correo_<caso>_CC`
 * (correos separados por coma o punto y coma).
 */
class MailTemplateService {

    /*******************************************************************/
    // Constantes
    /*******************************************************************/
    public const ACTIVO_SI = 2;

    /*******************************************************************/
    // Variables
    /*******************************************************************/
    private $DB_conn;
    private $queryBuilder;
    /** Transporte inyectado (pruebas); si es null se elige con la fabrica */
    private ?MailTransport $transport = null;

    /*******************************************************************/
    // Constructor
    /*******************************************************************/
    public function __construct(){
        $this->DB_conn      = Database::getSQLConnection(ConfigDataBase::MySQL_1);
        $this->queryBuilder = new QueryBuilder();
    }

    /*******************************************************************/
    // Fuerza un transporte (pruebas). null vuelve a la fabrica.
    /*******************************************************************/
    public function setTransport(?MailTransport $transport): void {
        $this->transport = $transport;
    }

    /******************************************************************************/
    /**
     * Envia el correo de un caso de uso.
     *
     * @param object $f3    Instancia de F3 (usa SCHEME y HOST para armar URLs absolutas).
     * @param string $clave Caso de uso del catalogo (recuperar_password, reserva_creada, ...).
     * @param string $to    Destinatario.
     * @param array  $vars  Variables de la plantilla (ver InternalFunctionsPlantillasCorreo::catalogo()).
     * @param array  $opts  `motor` (int) fuerza el motor e ignora el de la configuracion; `ignorarActivo` (bool) envia aunque el caso este desactivado.
     *
     * @return MailResult Resultado del envio.
     */
    public function send($f3, string $clave, string $to, array $vars, array $opts = []): MailResult {

        /************************************/
        // Caso de uso
        if (!InternalFunctionsPlantillasCorreo::existe($clave)) {
            return MailResult::fail('', 'template', 'El caso de uso de correo «'.mb_substr($clave, 0, 40).'» no existe.');
        }

        /************************************/
        // Datos del sistema (configuracion, logo, contacto)
        $sys = $this->getSystem();
        if ($sys === null) {
            return MailResult::fail('', 'config', 'No se pudo leer la configuración del sistema.');
        }

        /************************************/
        // Plantilla efectiva (override o archivo base)
        $tpl = $this->getPlantilla($clave);

        /************************************/
        // Armado del mensaje
        $origen = '';
        if (is_object($f3) && method_exists($f3, 'get')) {
            $origen = (string)$f3->get('SCHEME').'://'.(string)$f3->get('HOST');
        }
        $prep = self::prepare($clave, $sys, $tpl, $to, $vars, $origen, $opts);
        if ($prep instanceof MailResult) {
            error_log('[MailTemplateService] '.$clave.': '.$prep->code.' - '.$prep->error);
            return $prep;
        }

        /************************************/
        // Transporte y envio
        $transport = $this->transport ?? MailTransportFactory::make($prep['motor']);
        if ($transport === null) {
            return MailResult::fail('', 'config', 'No hay un motor de correo válido configurado (motor '.$prep['motor'].').');
        }
        $result = $transport->send($prep['msg']);
        if (!$result->ok) {
            error_log('[MailTemplateService] '.$clave.' ('.$result->provider.'): '.$result->code.' - '.$result->error);
        }
        return $result;

    }

    /******************************************************************************/
    /**
     * Resuelve configuracion + render de un caso de uso, sin tocar BD ni red. Publico y estatico para probarlo.
     *
     * @param string $clave  Caso de uso.
     * @param array  $sys    Datos del sistema: claves planas de Config_Opciones + Sistema_Nombre, Sistema_IMGLogo, Sistema_Direccion, Sistema_Email, Social_*, MainPathUrl.
     * @param array  $tpl    Plantilla efectiva: subject, html, text.
     * @param string $to     Destinatario.
     * @param array  $vars   Variables de la plantilla.
     * @param string $origen Origen absoluto (esquema://host) para URLs relativas del logo.
     * @param array  $opts   `motor`, `ignorarActivo` (ver send()).
     *
     * @return array|MailResult ['msg' => mensaje normalizado, 'motor' => int] o el MailResult de fallo.
     */
    public static function prepare(string $clave, array $sys, array $tpl, string $to, array $vars, string $origen = '', array $opts = []) {

        /************************************/
        // ¿Esta activo el caso?
        $activo = (int)($sys['Correo_'.$clave.'_Activo'] ?? self::ACTIVO_SI);
        if ($activo !== self::ACTIVO_SI && empty($opts['ignorarActivo'])) {
            return MailResult::fail('', 'disabled', 'El envío del caso «'.$clave.'» está desactivado en la configuración.');
        }

        /************************************/
        // Motor: forzado > propio del caso > global
        $motor = isset($opts['motor']) ? (int)$opts['motor'] : (int)($sys['Correo_'.$clave.'_Motor'] ?? 0);
        if ($motor === 0) {
            $motor = (int)($sys['Config_motorEmail'] ?? 0);
        }
        if (!MailTransportFactory::esMotor($motor)) {
            return MailResult::fail('', 'config', 'No hay un motor de correo configurado para «'.$clave.'».');
        }

        /************************************/
        // Marco comun: logo absoluto, direccion, contacto y redes
        $logo = '';
        if (!empty($sys['Sistema_IMGLogo'])) {
            $path = (string)($sys['MainPathUrl'] ?? '').(string)$sys['Sistema_IMGLogo'];
            if (preg_match('#^https?://#i', $path) === 1) {
                $logo = $path;
            } elseif ($origen !== '' && str_starts_with($path, '/')) {
                $logo = $origen.$path;
            }
        }
        $socials = [];
        foreach (['Social_X' => 'X', 'Social_Facebook' => 'Facebook', 'Social_Instagram' => 'Instagram', 'Social_Linkedin' => 'Linkedin'] as $campo => $nombre) {
            $url = trim((string)($sys[$campo] ?? ''));
            if ($url !== '' && preg_match('#^https?://#i', $url) === 1) {
                $socials[] = ['name' => $nombre, 'url' => $url];
            }
        }
        $globales = [
            'brand_name'    => (string)($sys['Sistema_Nombre'] ?? ''),
            'logo_url'      => $logo,
            'address'       => (string)($sys['Sistema_Direccion'] ?? ''),
            'contact_email' => (string)($sys['Sistema_Email'] ?? ''),
            'socials'       => $socials,
            'base_url'      => $origen,
        ];

        /************************************/
        // Render (un fallo de plantilla no debe tumbar la peticion)
        try {
            $r = InternalFunctionsPlantillasCorreo::renderizar($clave, (string)$tpl['html'], (string)$tpl['text'], (string)$tpl['subject'], $vars, $globales);
        } catch (Throwable $e) {
            return MailResult::fail('', 'template', 'No se pudo renderizar la plantilla «'.$clave.'»: '.$e->getMessage());
        }
        if (trim($r['subject']) === '' || trim($r['html']) === '') {
            return MailResult::fail('', 'template', 'La plantilla «'.$clave.'» generó un asunto o cuerpo vacío.');
        }

        /************************************/
        // Mensaje normalizado (copia desde la configuracion del caso)
        $cc = [];
        foreach (preg_split('/[;,]+/', (string)($sys['Correo_'.$clave.'_CC'] ?? '')) ?: [] as $c) {
            $c = trim($c);
            if ($c !== '' && filter_var($c, FILTER_VALIDATE_EMAIL) !== false) {
                $cc[] = $c;
            }
        }
        return [
            'motor' => $motor,
            'msg'   => ['to' => $to, 'subject' => $r['subject'], 'html' => $r['html'], 'text' => $r['text'], 'cc' => $cc],
        ];

    }

    /*******************************************************************/
    // Datos del sistema: Config_Opciones aplanada (con defaults) + contacto, logo y ruta publica de archivos
    /*******************************************************************/
    private function getSystem(): ?array {
        $query = [
            'data'   => 'Config_Opciones,Sistema_Nombre,Sistema_IMGLogo,Sistema_Direccion,Sistema_Email,Social_X,Social_Facebook,Social_Instagram,Social_Linkedin',
            'table'  => 'core_sistemas',
            'join'   => '',
            'where'  => 'idSistema = ?',
            'params' => [1],
            'group'  => '',
            'having' => '',
            'order'  => ''
        ];
        $result = $this->queryBuilder->queryRow($query, $this->DB_conn);
        if (!is_array($result) || ($result['status'] ?? false) !== true || empty($result['data'])) {
            return null;
        }
        $sys = SystemConfigService::flatten($result['data']);
        try {
            $sys['MainPathUrl'] = (new FileManager())->getMainPathUrl();
        } catch (Throwable $e) {
            $sys['MainPathUrl'] = '';
        }
        return $sys;
    }

    /*******************************************************************/
    // Plantilla efectiva: fila de core_plantillas_correo o, sin ella, el archivo base
    /*******************************************************************/
    private function getPlantilla(string $clave): array {
        $query = [
            'data'   => 'subject,html_body,text_body',
            'table'  => 'core_plantillas_correo',
            'join'   => '',
            'where'  => 'name = ?',
            'params' => [$clave],
            'group'  => '',
            'having' => '',
            'order'  => ''
        ];
        $result = $this->queryBuilder->queryRow($query, $this->DB_conn);
        if (is_array($result) && ($result['status'] ?? false) === true && !empty($result['data']) && trim((string)($result['data']['html_body'] ?? '')) !== '') {
            return ['subject' => (string)$result['data']['subject'], 'html' => (string)$result['data']['html_body'], 'text' => (string)$result['data']['text_body']];
        }
        $base = InternalFunctionsPlantillasCorreo::base($clave);
        return ['subject' => $base['subject'], 'html' => $base['html'], 'text' => $base['text']];
    }

}
