<?php
/*******************************************************************************************************************/
/*                                              Se define la clase                                                 */
/*******************************************************************************************************************/
/**
 * Class mailTransportTesting
 *
 * Pruebas del envio unificado de correo del core (`root_plataforma`): `MailResult`, `MailTransportFactory`,
 * `SmtpMailTransport` (SMTP y Gmail) y `BrevoMailTransport` (SendingBlue).
 *
 * Alcance: NO envian correo real ni usan credenciales. El SMTP se prueba contra un servidor falso en 127.0.0.1 (proceso PHP
 * hijo que habla SMTP y guarda lo recibido) y Brevo contra un servidor HTTP falso (`php -S` en 127.0.0.1). Los procesos y los
 * archivos temporales se eliminan en `finally`. Se verifica lo que arreglo el envio unificado: cuerpo `text/html`, asunto
 * RFC 2047, copia (Cc), resultado por `MailResult` (nunca excepciones ni aborto) y mensajes sin credenciales.
 *
 * @see skills/testing/SKILL.md
 */
class mailTransportTesting extends ControllerBase {

    /*=========== Constantes de las pruebas ===========*/
    private const USUARIO  = 'remitente@ejemplo.cl';
    private const CLAVE    = 'clave-secreta-de-prueba';
    private const PREFIJO  = 'tmp_pruebas_mail_';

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
     * MailResult y fabrica de transportes: motor desconocido nunca cae a un valor por defecto.
     */
    public function resultadoYFabricaTest(){
        $results = [];
        $ok = MailResult::ok('smtp');
        $this->addCase($results, 'resultado_ok', $ok->ok === true && $ok->error === null && $ok->code === null && $ok->provider === 'smtp', 'MailResult::ok mal formado');
        $ko = MailResult::fail('gmail', 'auth', 'x');
        $this->addCase($results, 'resultado_fail', $ko->ok === false && $ko->error === 'x' && $ko->code === 'auth' && $ko->provider === 'gmail', 'MailResult::fail mal formado');
        $this->addCase($results, 'resultado_toArray', $ko->toArray() === ['ok' => false, 'error' => 'x', 'code' => 'auth', 'provider' => 'gmail'], 'toArray inesperado');

        foreach ([1, 2, 3, '1', '2', '3'] as $m) {
            $this->addCase($results, 'esMotor_'.$m, MailTransportFactory::esMotor($m) === true, 'el motor '.$m.' debe ser valido');
        }
        foreach ([0, '0', 4, -1, null, '', 'x', [1], 1.5] as $i => $m) {
            $this->addCase($results, 'noEsMotor_'.$i, MailTransportFactory::esMotor($m) === false, 'el motor '.json_encode($m).' no debe ser valido');
        }
        $this->addCase($results, 'fabrica_desconocido_null', MailTransportFactory::make(0) === null && MailTransportFactory::make(9) === null && MailTransportFactory::make(null) === null, 'un motor desconocido debe devolver null (sin valor por defecto)');
        $this->addCase($results, 'fabrica_smtp', MailTransportFactory::make(1) instanceof SmtpMailTransport, 'motor 1 = SmtpMailTransport');
        $this->addCase($results, 'fabrica_gmail', MailTransportFactory::make(2) instanceof SmtpMailTransport, 'motor 2 = SmtpMailTransport (Gmail es SMTP)');
        $this->addCase($results, 'fabrica_sendingblue', MailTransportFactory::make(3) instanceof BrevoMailTransport, 'motor 3 = BrevoMailTransport');
        $this->addCase($results, 'motores_nombres', MailTransportFactory::MOTORES === [1 => 'SMTP', 2 => 'Gmail', 3 => 'SendingBlue'], 'catalogo de motores inesperado');

        // Ambos motores implementan la interfaz comun
        foreach (['SmtpMailTransport', 'BrevoMailTransport'] as $c) {
            $this->addCase($results, 'interfaz_'.$c, (new ReflectionClass($c))->implementsInterface('MailTransport'), $c.' debe implementar MailTransport');
        }
        return $results;
    }

    /**
     * SMTP: armado del mensaje (HTML, asunto RFC 2047, Cc, anti header-injection, dot-stuffing) sin red.
     */
    public function smtpArmadoTest(){
        $results = [];
        $msg = ['to' => 'dest@ejemplo.cl', 'subject' => 'Recuperación de contraseña', 'html' => '<p>Hola ñandú</p>', 'text' => 'Hola ñandú', 'cc' => ['copia@ejemplo.cl']];
        $b = SmtpMailTransport::build($msg, self::USUARIO, 'Mi Sistema ñ', 'dest@ejemplo.cl', ['copia@ejemplo.cl']);
        $raw = $b['raw'];
        $this->addCase($results, 'armado_sin_error', $b['error'] === null && $raw !== '', 'build devolvio error: '.(string) $b['error']);
        $this->addCase($results, 'armado_multipart_alternative', str_contains($raw, 'Content-Type: multipart/alternative; boundary='), 'debe ser multipart/alternative');
        $this->addCase($results, 'armado_parte_html', str_contains($raw, 'Content-Type: text/html; charset=UTF-8'), 'debe incluir la parte text/html (antes Gmail enviaba text/plain)');
        $this->addCase($results, 'armado_parte_texto', str_contains($raw, 'Content-Type: text/plain; charset=UTF-8'), 'debe incluir la parte text/plain');
        $this->addCase($results, 'armado_asunto_rfc2047', str_contains($raw, 'Subject: =?UTF-8?B?'.base64_encode('Recuperación de contraseña').'?='), 'el asunto con tildes debe ir en RFC 2047');
        $this->addCase($results, 'armado_nombre_remitente_rfc2047', str_contains($raw, 'From: =?UTF-8?B?'.base64_encode('Mi Sistema ñ').'?= <'.self::USUARIO.'>'), 'el nombre del remitente debe ir codificado');
        $this->addCase($results, 'armado_to_cc', str_contains($raw, "\r\nTo: dest@ejemplo.cl\r\n") && str_contains($raw, "\r\nCc: copia@ejemplo.cl\r\n"), 'debe incluir To y Cc');
        $this->addCase($results, 'armado_utf8_qp', str_contains($raw, 'Content-Transfer-Encoding: quoted-printable') && !str_contains($raw, 'ñ'), 'el cuerpo va en quoted-printable (sin bytes crudos)');
        $this->addCase($results, 'armado_message_id', preg_match('/\r\nMessage-ID: <[0-9a-f]{24}@ejemplo\.cl>\r\n/', $raw) === 1, 'debe llevar Message-ID con el dominio del remitente');

        // Sin texto plano: se deriva del html
        $b2 = SmtpMailTransport::build(['subject' => 'A', 'html' => '<p>Uno</p><p>Dos &amp; tres</p>'], self::USUARIO, '', 'dest@ejemplo.cl');
        $this->addCase($results, 'armado_texto_derivado', $b2['error'] === null && str_contains(quoted_printable_decode($b2['raw']), "Uno\nDos & tres"), 'el texto plano se deriva del html cuando falta');

        // Header injection: CR/LF en el asunto o nombre no crea cabeceras nuevas
        $b3 = SmtpMailTransport::build(['subject' => "Hola\r\nBcc: victima@x.cl", 'html' => '<p>x</p>'], self::USUARIO, "Nombre\r\nBcc: v@x.cl", 'dest@ejemplo.cl');
        $cabeceras = explode("\r\n\r\n", $b3['raw'], 2)[0];
        $this->addCase($results, 'armado_sin_header_injection', $b3['error'] === null && !preg_match('/^Bcc:/mi', $cabeceras), 'el CR/LF no debe crear la cabecera Bcc');

        // Obligatorios
        $this->addCase($results, 'armado_requiere_asunto_y_html', SmtpMailTransport::build(['subject' => '', 'html' => '<p>x</p>'], self::USUARIO, '', 'd@e.cl')['error'] !== null && SmtpMailTransport::build(['subject' => 'a', 'html' => ' '], self::USUARIO, '', 'd@e.cl')['error'] !== null, 'asunto y html son obligatorios');

        // Adjuntos: solo dentro de la carpeta permitida; inexistente se rechaza
        $b4 = SmtpMailTransport::build(['subject' => 'A', 'html' => '<p>x</p>', 'attachments' => [['path' => '/etc/passwd', 'name' => 'p']]], self::USUARIO, '', 'd@e.cl');
        $this->addCase($results, 'adjunto_fuera_de_carpeta', $b4['error'] !== null, 'un adjunto fuera de mailAttachmentsBasePath debe rechazarse');
        $b5 = SmtpMailTransport::build(['subject' => 'A', 'html' => '<p>x</p>', 'attachments' => [['path' => '/no/existe.pdf', 'name' => 'p']]], self::USUARIO, '', 'd@e.cl');
        $this->addCase($results, 'adjunto_inexistente', $b5['error'] !== null, 'un adjunto inexistente debe rechazarse');
        $base = realpath((string) ConfigAPP::APP['mailAttachmentsBasePath']);
        if ($base !== false && is_writable($base)) {
            $f = $base.'/'.self::PREFIJO.bin2hex(random_bytes(4)).'.txt';
            try {
                file_put_contents($f, 'contenido adjunto');
                $b6 = SmtpMailTransport::build(['subject' => 'A', 'html' => '<p>x</p>', 'attachments' => [['path' => $f, 'name' => 'nota ñ.txt']]], self::USUARIO, '', 'd@e.cl');
                $this->addCase($results, 'adjunto_valido_mixed', $b6['error'] === null && str_contains($b6['raw'], 'multipart/mixed') && str_contains($b6['raw'], base64_encode('contenido adjunto')) && str_contains($b6['raw'], 'Content-Disposition: attachment'), 'un adjunto valido arma multipart/mixed en base64: '.(string) $b6['error']);
            } finally {
                @unlink($f);
            }
            $this->addCase($results, 'adjunto_limpieza', glob($base.'/'.self::PREFIJO.'*') === [], 'el adjunto temporal debe borrarse');
        } else {
            $this->addCase($results, 'adjunto_valido_mixed', false, 'la carpeta de adjuntos no existe o no es escribible: no se pudo probar el adjunto valido');
        }
        return $results;
    }

    /**
     * SMTP: validaciones previas al envio (sin red): configuracion vacia y destinatario invalido devuelven MailResult.
     */
    public function smtpValidacionesTest(){
        $results = [];
        $msg = ['to' => 'dest@ejemplo.cl', 'subject' => 'A', 'html' => '<p>x</p>'];
        $r = (new SmtpMailTransport(['SERVERURL' => '', 'SERVERPORT' => 0, 'SERVERSECURE' => '', 'USEREMAIL' => '', 'USERNAME' => '', 'PASSWORD' => ''], 'gmail'))->send($msg);
        $this->addCase($results, 'config_vacia', $r->ok === false && $r->code === 'config' && $r->provider === 'gmail', 'sin configuracion debe devolver code=config: '.json_encode($r->toArray()));
        $cfg = ['SERVERURL' => '127.0.0.1', 'SERVERPORT' => 1, 'SERVERSECURE' => '', 'USEREMAIL' => self::USUARIO, 'USERNAME' => 'N', 'PASSWORD' => self::CLAVE];
        foreach (['', 'sin-arroba', "a@b.cl\r\nBcc: x@y.cl", 'a@@b.cl'] as $i => $to) {
            $r = (new SmtpMailTransport($cfg))->send(['to' => $to] + $msg);
            $this->addCase($results, 'destinatario_invalido_'.$i, $r->ok === false && $r->code === 'validation', 'el destinatario '.json_encode($to).' debe devolver code=validation: '.json_encode($r->toArray()));
        }
        $r = (new SmtpMailTransport($cfg))->send(['to' => 'a@b.cl', 'subject' => '', 'html' => '']);
        $this->addCase($results, 'mensaje_incompleto', $r->ok === false && $r->code === 'validation', 'sin asunto ni cuerpo debe devolver code=validation');
        // Puerto cerrado: connection, sin excepcion ni abortar la peticion, y sin la clave en el mensaje
        $puerto = $this->puertoLibre();
        $r = (new SmtpMailTransport(['SERVERPORT' => $puerto] + $cfg, 'smtp', 3))->send($msg);
        $this->addCase($results, 'conexion_rechazada', $r->ok === false && $r->code === 'connection' && !str_contains((string) $r->error, self::CLAVE), 'un puerto cerrado debe devolver code=connection sin credenciales: '.json_encode($r->toArray()));
        return $results;
    }

    /**
     * SMTP contra un servidor falso: envio correcto (AUTH LOGIN, Cc, html), credenciales rechazadas y destinatario rechazado.
     */
    public function smtpServidorFalsoTest(){
        $results = [];
        $msg = ['to' => 'dest@ejemplo.cl', 'subject' => 'Recuperación', 'html' => '<p>Hola</p>', 'text' => 'Hola', 'cc' => ['copia@ejemplo.cl', 'malo', 'otra@ejemplo.cl']];

        // 1) Envio correcto
        $sv = $this->iniciarSmtpFalso('ok');
        if ($sv === null) {
            $this->addCase($results, 'servidor_falso_inicia', false, 'no se pudo iniciar el servidor SMTP falso (proc_open/php CLI no disponible)');
            return $results;
        }
        try {
            $cfg = ['SERVERURL' => '127.0.0.1', 'SERVERPORT' => $sv['port'], 'SERVERSECURE' => '', 'USEREMAIL' => self::USUARIO, 'USERNAME' => 'Mi Sistema', 'PASSWORD' => self::CLAVE];
            $r = (new SmtpMailTransport($cfg, 'gmail', 5))->send($msg);
            $this->addCase($results, 'envio_ok', $r->ok === true && $r->provider === 'gmail', 'el envio contra el servidor falso debe ser correcto: '.json_encode($r->toArray()));
        } finally {
            $log = $this->detenerServidor($sv);
        }
        $this->addCase($results, 'envio_auth_login', str_contains($log, 'AUTH LOGIN') && str_contains($log, base64_encode(self::USUARIO)) && str_contains($log, base64_encode(self::CLAVE)), 'debe autenticar con AUTH LOGIN: usuario = USEREMAIL');
        $this->addCase($results, 'envio_mail_from', str_contains($log, 'MAIL FROM:<'.self::USUARIO.'>'), 'MAIL FROM debe ser el remitente configurado');
        $this->addCase($results, 'envio_rcpt_to_y_cc', str_contains($log, 'RCPT TO:<dest@ejemplo.cl>') && str_contains($log, 'RCPT TO:<copia@ejemplo.cl>') && str_contains($log, 'RCPT TO:<otra@ejemplo.cl>') && !str_contains($log, 'RCPT TO:<malo>'), 'debe haber un RCPT por destinatario y por Cc valido (el invalido se descarta)');
        $this->addCase($results, 'envio_data_html', str_contains($log, 'Content-Type: text/html; charset=UTF-8') && str_contains($log, 'Content-Type: multipart/alternative'), 'el DATA enviado debe llevar la parte text/html');
        $this->addCase($results, 'envio_data_asunto', str_contains($log, 'Subject: =?UTF-8?B?'.base64_encode('Recuperación').'?='), 'el asunto debe ir en RFC 2047');
        $this->addCase($results, 'envio_quit', str_contains($log, 'QUIT'), 'debe cerrar con QUIT');

        // 2) Credenciales rechazadas (535): code=auth y la clave no aparece en el error
        $sv = $this->iniciarSmtpFalso('auth_fail');
        if ($sv !== null) {
            try {
                $r = (new SmtpMailTransport(['SERVERPORT' => $sv['port']] + $cfg, 'gmail', 5))->send($msg);
                $this->addCase($results, 'auth_rechazada', $r->ok === false && $r->code === 'auth' && !str_contains((string) $r->error, self::CLAVE) && !str_contains((string) $r->error, base64_encode(self::CLAVE)), 'una contrasena rechazada debe devolver code=auth sin la clave: '.json_encode($r->toArray()));
            } finally {
                $this->detenerServidor($sv);
            }
        } else {
            $this->addCase($results, 'auth_rechazada', false, 'no se pudo iniciar el servidor SMTP falso');
        }

        // 3) Destinatario rechazado (550): code=rejected
        $sv = $this->iniciarSmtpFalso('rcpt_reject');
        if ($sv !== null) {
            try {
                $r = (new SmtpMailTransport(['SERVERPORT' => $sv['port']] + $cfg, 'smtp', 5))->send($msg);
                $this->addCase($results, 'rcpt_rechazado', $r->ok === false && $r->code === 'rejected' && str_contains((string) $r->error, '550'), 'un destinatario rechazado debe devolver code=rejected con la respuesta del servidor: '.json_encode($r->toArray()));
            } finally {
                $this->detenerServidor($sv);
            }
        } else {
            $this->addCase($results, 'rcpt_rechazado', false, 'no se pudo iniciar el servidor SMTP falso');
        }

        // 4) Servidor que cierra sin responder: connection (no cuelga)
        $sv = $this->iniciarSmtpFalso('silencio');
        if ($sv !== null) {
            try {
                $t = microtime(true);
                $r = (new SmtpMailTransport(['SERVERPORT' => $sv['port']] + $cfg, 'smtp', 2))->send($msg);
                $this->addCase($results, 'sin_respuesta', $r->ok === false && $r->code === 'connection' && (microtime(true) - $t) < 8, 'un servidor mudo debe devolver code=connection dentro del timeout: '.json_encode($r->toArray()));
            } finally {
                $this->detenerServidor($sv);
            }
        } else {
            $this->addCase($results, 'sin_respuesta', false, 'no se pudo iniciar el servidor SMTP falso');
        }
        $this->addCase($results, 'sin_archivos_residuales', glob(rtrim(sys_get_temp_dir(), '/').'/'.self::PREFIJO.'*') === [], 'los archivos temporales de las pruebas deben borrarse');
        return $results;
    }

    /**
     * SendingBlue (Brevo): payload de la API v3 y validaciones previas, sin red.
     */
    public function brevoPayloadTest(){
        $results = [];
        $msg = ['to' => 'dest@ejemplo.cl', 'subject' => 'Hola ñ', 'html' => '<p>x</p>', 'text' => 'x', 'cc' => ['copia@ejemplo.cl', 'malo']];
        $b = BrevoMailTransport::buildPayload($msg, self::USUARIO, 'Mi Sistema');
        $p = json_decode($b['json'], true);
        $this->addCase($results, 'payload_sin_error', $b['error'] === null && is_array($p), 'buildPayload devolvio error: '.(string) $b['error']);
        $this->addCase($results, 'payload_remitente_de_config', ($p['sender'] ?? null) === ['email' => self::USUARIO, 'name' => 'Mi Sistema'], 'el remitente sale de la configuracion, no del mensaje');
        $this->addCase($results, 'payload_destinatario', ($p['to'] ?? null) === [['email' => 'dest@ejemplo.cl']], 'to = [{email}]');
        $this->addCase($results, 'payload_contenido', ($p['subject'] ?? '') === 'Hola ñ' && ($p['htmlContent'] ?? '') === '<p>x</p>' && ($p['textContent'] ?? '') === 'x', 'subject/htmlContent/textContent');
        $this->addCase($results, 'payload_cc_solo_validos', ($p['cc'] ?? null) === [['email' => 'copia@ejemplo.cl']], 'cc solo con correos validos');
        $this->addCase($results, 'payload_sin_adjuntos_por_defecto', !isset($p['attachment']), 'sin adjuntos no debe haber attachment');
        $this->addCase($results, 'payload_utf8_directo', str_contains($b['json'], 'Hola ñ'), 'el JSON conserva UTF-8');
        // Sin nombre de remitente
        $p2 = json_decode(BrevoMailTransport::buildPayload($msg, self::USUARIO, '  ')['json'], true);
        $this->addCase($results, 'payload_remitente_sin_nombre', ($p2['sender'] ?? null) === ['email' => self::USUARIO], 'sin nombre solo va el email');
        // Header injection en el asunto: el JSON lo contiene como texto, no hay cabeceras
        $p3 = json_decode(BrevoMailTransport::buildPayload(['subject' => "A\r\nBcc: x@y.cl"] + $msg, self::USUARIO, '')['json'], true);
        $this->addCase($results, 'payload_asunto_una_linea', !preg_match('/[\r\n]/', (string) ($p3['subject'] ?? "\n")), 'el asunto va en una sola linea');
        // Validaciones
        $this->addCase($results, 'payload_destinatario_invalido', BrevoMailTransport::buildPayload(['to' => 'x'] + $msg, self::USUARIO, '')['error'] !== null, 'destinatario invalido');
        $this->addCase($results, 'payload_sin_asunto', BrevoMailTransport::buildPayload(['subject' => ''] + $msg, self::USUARIO, '')['error'] !== null, 'asunto vacio');
        $this->addCase($results, 'payload_sin_html', BrevoMailTransport::buildPayload(['html' => ''] + $msg, self::USUARIO, '')['error'] !== null, 'html vacio');
        $this->addCase($results, 'payload_adjunto_fuera', BrevoMailTransport::buildPayload($msg + ['attachments' => [['path' => '/etc/passwd', 'name' => 'p']]], self::USUARIO, '')['error'] !== null, 'adjunto fuera de la carpeta permitida');

        // Configuracion incompleta: code=config, sin red
        foreach ([
            'sin_url'    => ['SERVERURL' => '', 'SERVERAPI' => 'k', 'USEREMAIL' => self::USUARIO],
            'sin_apikey' => ['SERVERURL' => 'http://127.0.0.1:1/x', 'SERVERAPI' => '', 'USEREMAIL' => self::USUARIO],
            'sin_remitente' => ['SERVERURL' => 'http://127.0.0.1:1/x', 'SERVERAPI' => 'k', 'USEREMAIL' => ''],
            'remitente_invalido' => ['SERVERURL' => 'http://127.0.0.1:1/x', 'SERVERAPI' => 'k', 'USEREMAIL' => 'no-es-correo'],
        ] as $caso => $cfg) {
            $r = (new BrevoMailTransport($cfg))->send($msg);
            $this->addCase($results, 'config_'.$caso, $r->ok === false && $r->code === 'config' && $r->provider === 'sendingblue', $caso.' debe devolver code=config: '.json_encode($r->toArray()));
        }
        return $results;
    }

    /**
     * SendingBlue contra un servidor HTTP falso: 201 = enviado; 401/400 = fallo (antes siempre devolvia true); api-key enviada; sin conexion.
     */
    public function brevoServidorFalsoTest(){
        $results = [];
        $msg = ['to' => 'dest@ejemplo.cl', 'subject' => 'Hola', 'html' => '<p>x</p>'];
        $sv  = $this->iniciarHttpFalso();
        if ($sv === null) {
            $this->addCase($results, 'servidor_http_inicia', false, 'no se pudo iniciar el servidor HTTP falso (proc_open/php CLI no disponible)');
            return $results;
        }
        $apiKey = 'api-key-de-prueba-123';
        try {
            $cfg = fn(string $ruta) => ['SERVERURL' => 'http://127.0.0.1:'.$sv['port'].$ruta, 'SERVERAPI' => $apiKey, 'USEREMAIL' => self::USUARIO, 'USERNAME' => 'Mi Sistema'];
            $r = (new BrevoMailTransport($cfg('/ok'), 5))->send($msg);
            $this->addCase($results, 'http_201_ok', $r->ok === true && $r->provider === 'sendingblue', 'HTTP 201 debe ser correcto: '.json_encode($r->toArray()));
            $r = (new BrevoMailTransport($cfg('/unauth'), 5))->send($msg);
            $this->addCase($results, 'http_401_auth', $r->ok === false && $r->code === 'auth' && str_contains((string) $r->error, '401') && !str_contains((string) $r->error, $apiKey), 'HTTP 401 debe ser code=auth sin la api-key (antes devolvia true): '.json_encode($r->toArray()));
            $r = (new BrevoMailTransport($cfg('/bad'), 5))->send($msg);
            $this->addCase($results, 'http_400_rechazado', $r->ok === false && $r->code === 'rejected' && str_contains((string) $r->error, 'sender not valid'), 'HTTP 400 debe ser code=rejected con el detalle de Brevo: '.json_encode($r->toArray()));
            $r = (new BrevoMailTransport($cfg('/lento'), 1))->send($msg);
            $this->addCase($results, 'timeout', $r->ok === false && $r->code === 'connection', 'un servidor lento debe devolver code=connection por timeout: '.json_encode($r->toArray()));
        } finally {
            $log = $this->detenerServidor($sv);
        }
        $this->addCase($results, 'envia_api_key', str_contains($log, 'api-key: '.$apiKey), 'la peticion debe llevar el encabezado api-key');
        $this->addCase($results, 'envia_json', str_contains(strtolower($log), 'content-type: application/json') && str_contains($log, '"sender":{"email":"'.self::USUARIO.'","name":"Mi Sistema"}') && str_contains($log, '"htmlContent":"<p>x<\/p>"') === false, 'el cuerpo debe ser el JSON de la API v3 con el remitente de la configuracion');
        // Sin servidor: connection
        $r = (new BrevoMailTransport(['SERVERURL' => 'http://127.0.0.1:'.$this->puertoLibre().'/x', 'SERVERAPI' => $apiKey, 'USEREMAIL' => self::USUARIO], 3))->send($msg);
        $this->addCase($results, 'sin_servidor', $r->ok === false && $r->code === 'connection' && !str_contains((string) $r->error, $apiKey), 'sin servidor debe devolver code=connection: '.json_encode($r->toArray()));
        $this->addCase($results, 'sin_archivos_residuales', glob(rtrim(sys_get_temp_dir(), '/').'/'.self::PREFIJO.'*') === [], 'los archivos temporales de las pruebas deben borrarse');
        return $results;
    }

    /**
     * Configuracion: ConfigMail expone los datos del remitente de SendingBlue y .env.example los documenta.
     */
    public function configuracionTest(){
        $results = [];
        $this->addCase($results, 'configmail_sendingblue_remitente', array_key_exists('USEREMAIL', ConfigMail::SendingBlueSender) && array_key_exists('USERNAME', ConfigMail::SendingBlueSender), 'SendingBlueSender necesita USEREMAIL y USERNAME (remitente verificado)');
        $env = (string) @file_get_contents(__DIR__.'/../../../config/.env.example');
        $this->addCase($results, 'env_example_sendingblue', str_contains($env, 'MAIL_SENDINGBLUE_USEREMAIL=') && str_contains($env, 'MAIL_SENDINGBLUE_USERNAME='), '.env.example debe documentar MAIL_SENDINGBLUE_USEREMAIL y MAIL_SENDINGBLUE_USERNAME');
        $this->addCase($results, 'sin_secretos_en_ejemplo', !preg_match('/MAIL_[A-Z]+_(PASSWORD|SERVERAPI)=\S+/', $env), '.env.example no debe traer contrasenas ni api-keys');
        return $results;
    }

    /******************************************************************************/
    /*                                  HELPERS                                   */
    /******************************************************************************/
    private function addCase(array &$results, string $caso, bool $ok, string $razon = ''){
        $results[$caso] = $ok ? 'OK' : 'FALLO: '.$razon;
    }

    /** Puerto TCP libre en 127.0.0.1 (se abre y se cierra) */
    private function puertoLibre(): int {
        $s = stream_socket_server('tcp://127.0.0.1:0', $errno, $err);
        $n = stream_socket_get_name($s, false);
        fclose($s);
        return (int) substr((string) strrchr((string) $n, ':'), 1);
    }

    /** Binario del CLI de PHP (en FPM/Apache PHP_BINARY no es el CLI) */
    private function php(): string {
        foreach ([PHP_BINDIR.'/php', '/usr/local/bin/php', '/usr/bin/php'] as $b) {
            if (is_executable($b)) {
                return $b;
            }
        }
        return 'php';
    }

    /**
     * Inicia un servidor SMTP falso (proceso hijo) y devuelve ['proc','pipes','port','log','script'] o null.
     * Modos: ok | auth_fail (535) | rcpt_reject (550) | silencio (acepta y no responde).
     */
    private function iniciarSmtpFalso(string $modo): ?array {
        $id     = bin2hex(random_bytes(6));
        $script = rtrim(sys_get_temp_dir(), '/').'/'.self::PREFIJO.'smtp_'.$id.'.php';
        $log    = rtrim(sys_get_temp_dir(), '/').'/'.self::PREFIJO.'smtp_'.$id.'.log';
        file_put_contents($script, <<<'PHPSRV'
<?php
$modo = $argv[1]; $log = $argv[2];
$srv = stream_socket_server('tcp://127.0.0.1:0', $en, $es);
echo substr(strrchr(stream_socket_get_name($srv, false), ':'), 1), "\n"; flush();
$c = @stream_socket_accept($srv, 20);
if (!$c) { exit; }
$w = function ($l) use ($c, $log) { fwrite($c, $l."\r\n"); file_put_contents($log, "S: $l\n", FILE_APPEND); };
$r = function () use ($c, $log) { $l = fgets($c, 8192); if ($l !== false) { file_put_contents($log, rtrim($l, "\r\n")."\n", FILE_APPEND); } return $l; };
if ($modo === 'silencio') { sleep(10); exit; }
$w('220 falso ESMTP');
$data = false; $auth = 0;
while (($l = $r()) !== false) {
    $u = strtoupper(trim($l));
    if ($data) { if (trim($l) === '.') { $data = false; $w('250 OK queued'); } continue; }
    if (strpos($u, 'EHLO') === 0) { fwrite($c, "250-falso\r\n250 AUTH LOGIN\r\n"); }
    elseif ($u === 'AUTH LOGIN') { $auth = 1; $w('334 VXNlcm5hbWU6'); }
    elseif ($auth === 1) { $auth = 2; $w('334 UGFzc3dvcmQ6'); }
    elseif ($auth === 2) { $auth = 0; $modo === 'auth_fail' ? $w('535 5.7.8 Username and Password not accepted') : $w('235 Authentication successful'); }
    elseif (strpos($u, 'MAIL FROM') === 0) { $w('250 OK'); }
    elseif (strpos($u, 'RCPT TO') === 0) { $modo === 'rcpt_reject' ? $w('550 5.1.1 No such user') : $w('250 OK'); }
    elseif ($u === 'DATA') { $data = true; $w('354 End data with <CR><LF>.<CR><LF>'); }
    elseif ($u === 'QUIT') { $w('221 Bye'); break; }
}
fclose($c);
PHPSRV);
        return $this->lanzar([$this->php(), $script, $modo, $log], $script, $log);
    }

    /**
     * Inicia un servidor HTTP falso (`php -S`) con rutas /ok (201), /unauth (401), /bad (400) y /lento (6 s).
     * Guarda en el log las cabeceras y el cuerpo de cada peticion.
     */
    private function iniciarHttpFalso(): ?array {
        $id     = bin2hex(random_bytes(6));
        $dir    = rtrim(sys_get_temp_dir(), '/').'/'.self::PREFIJO.'http_'.$id;
        $log    = $dir.'.log';
        if (!mkdir($dir, 0700)) {
            return null;
        }
        file_put_contents($dir.'/router.php', <<<'PHPSRV'
<?php
$log = getenv('LOG_FALSO');
$cab = ''; foreach (getallheaders() as $k => $v) { $cab .= "$k: $v\n"; }
file_put_contents($log, $_SERVER['REQUEST_METHOD'].' '.$_SERVER['REQUEST_URI']."\n".$cab.file_get_contents('php://input')."\n", FILE_APPEND);
header('Content-Type: application/json');
switch (parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH)) {
    case '/ok':     http_response_code(201); echo '{"messageId":"<1@falso>"}'; break;
    case '/unauth': http_response_code(401); echo '{"code":"unauthorized","message":"Key not found"}'; break;
    case '/bad':    http_response_code(400); echo '{"code":"invalid_parameter","message":"sender not valid"}'; break;
    case '/lento':  sleep(6); http_response_code(201); echo '{}'; break;
    default:        http_response_code(404); echo '{}';
}
PHPSRV);
        $port = $this->puertoLibre();
        $sv = $this->lanzar([$this->php(), '-S', '127.0.0.1:'.$port, '-t', $dir, $dir.'/router.php'], $dir, $log, ['LOG_FALSO' => $log], false);
        if ($sv === null) {
            return null;
        }
        $sv['port'] = $port;
        // Espera a que acepte conexiones (hasta 3 s)
        for ($i = 0; $i < 30; $i++) {
            $s = @stream_socket_client('tcp://127.0.0.1:'.$port, $en, $es, 0.2);
            if ($s) { fclose($s); return $sv; }
            usleep(100000);
        }
        $this->detenerServidor($sv);
        return null;
    }

    /** Lanza el proceso; con $leerPuerto lee la primera linea como puerto. Devuelve el manejador o null */
    private function lanzar(array $cmd, string $recurso, string $log, array $env = [], bool $leerPuerto = true): ?array {
        $desc = [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['file', '/dev/null', 'w']];
        $proc = @proc_open($cmd, $desc, $pipes, null, $env === [] ? null : array_merge(getenv(), $env));
        if (!is_resource($proc)) {
            @unlink($recurso);
            return null;
        }
        $sv = ['proc' => $proc, 'pipes' => $pipes, 'port' => 0, 'log' => $log, 'recurso' => $recurso];
        if ($leerPuerto) {
            stream_set_timeout($pipes[1], 5);
            $sv['port'] = (int) trim((string) fgets($pipes[1]));
            if ($sv['port'] <= 0) {
                $this->detenerServidor($sv);
                return null;
            }
        }
        return $sv;
    }

    /** Detiene el proceso, borra los temporales y devuelve lo registrado por el servidor */
    private function detenerServidor(array $sv): string {
        foreach ($sv['pipes'] as $p) { if (is_resource($p)) { @fclose($p); } }
        if (is_resource($sv['proc'])) {
            @proc_terminate($sv['proc']);
            @proc_close($sv['proc']);
        }
        $log = is_file($sv['log']) ? (string) file_get_contents($sv['log']) : '';
        @unlink($sv['log']);
        $r = $sv['recurso'];
        if (is_dir($r)) {
            foreach (glob($r.'/*') ?: [] as $f) { @unlink($f); }
            @rmdir($r);
        } else {
            @unlink($r);
        }
        return $log;
    }

}
