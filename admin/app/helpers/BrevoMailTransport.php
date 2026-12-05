<?php
/*******************************************************************************************************************/
/*                                              Se define la clase                                                 */
/*******************************************************************************************************************/
/**
 * Transporte SendingBlue (Brevo) por API v3 (`POST /v3/smtp/email`) con cURL.
 *
 * Corrige el canal anterior: el remitente sale de la configuracion (`USEREMAIL`/`USERNAME`, debe ser un remitente
 * verificado en Brevo) y no del formulario; el payload se arma tras validar; el resultado depende del codigo HTTP
 * (2xx = enviado) y de los errores de cURL, con timeout; admite copia y adjuntos.
 *
 * Configuracion (ConfigMail::SendingBlueSender): SERVERURL, SERVERAPI (api-key), USEREMAIL, USERNAME.
 * El mensaje de error nunca incluye la api-key.
 */
class BrevoMailTransport implements MailTransport {

    /*******************************************************************/
    // Variables
    /*******************************************************************/
    private const PROVIDER        = 'sendingblue';
    private const MAX_FILE_BYTES  = 10485760;
    private const MAX_TOTAL_BYTES = 20971520;

    private array $cfg;
    private int $timeout;

    /*******************************************************************/
    // Constructor
    /*******************************************************************/
    public function __construct(array $cfg, int $timeout = 20){
        $this->cfg     = $cfg;
        $this->timeout = $timeout;
    }

    /*******************************************************************/
    // Envio
    /*******************************************************************/
    public function send(array $msg): MailResult {

        /************************************/
        // Configuracion minima
        $url    = trim((string)($this->cfg['SERVERURL'] ?? ''));
        $apiKey = trim((string)($this->cfg['SERVERAPI'] ?? ''));
        $from   = trim((string)($this->cfg['USEREMAIL'] ?? ''));
        if ($url === '' || $apiKey === '' || filter_var($from, FILTER_VALIDATE_EMAIL) === false) {
            return MailResult::fail(self::PROVIDER, 'config', 'SendingBlue no está configurado (url, api-key o remitente verificado vacíos).');
        }

        /************************************/
        // Payload (tras validar)
        $built = self::buildPayload($msg, $from, (string)($this->cfg['USERNAME'] ?? ''));
        if ($built['error'] !== null) {
            return MailResult::fail(self::PROVIDER, 'validation', $built['error']);
        }

        /************************************/
        // Peticion
        $ch = curl_init($url);
        if ($ch === false) {
            return MailResult::fail(self::PROVIDER, 'connection', 'No se pudo iniciar la conexión con SendingBlue.');
        }
        curl_setopt_array($ch, [
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => $built['json'],
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => $this->timeout,
            CURLOPT_TIMEOUT        => $this->timeout,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_HTTPHEADER     => ['accept: application/json', 'content-type: application/json', 'api-key: '.$apiKey],
        ]);
        $body = curl_exec($ch);
        $errn = curl_errno($ch);
        $http = (int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        $err  = curl_error($ch);
        curl_close($ch);

        if ($body === false || $errn !== 0) {
            return MailResult::fail(self::PROVIDER, 'connection', 'No se pudo contactar a SendingBlue: '.$err);
        }
        if ($http >= 200 && $http < 300) {
            return MailResult::ok(self::PROVIDER);
        }
        // Brevo responde {"code":"...","message":"..."}
        $detalle = json_decode((string)$body, true);
        $texto   = is_array($detalle) && isset($detalle['message']) ? (string)$detalle['message'] : 'sin detalle';
        $code    = ($http === 401 || $http === 403) ? 'auth' : 'rejected';
        return MailResult::fail(self::PROVIDER, $code, 'SendingBlue respondió HTTP '.$http.': '.mb_substr($texto, 0, 200));

    }

    /*******************************************************************/
    // Arma el JSON de la API v3. Publico y estatico para probarlo sin red.
    // Devuelve ['json' => string, 'error' => ?string]
    /*******************************************************************/
    public static function buildPayload(array $msg, string $from, string $fromName): array {

        $to      = trim((string)($msg['to'] ?? ''));
        $subject = trim(str_replace(["\r", "\n"], '', (string)($msg['subject'] ?? '')));
        $html    = (string)($msg['html'] ?? '');
        if (filter_var($to, FILTER_VALIDATE_EMAIL) === false) {
            return ['json' => '', 'error' => 'El destinatario no es un correo válido.'];
        }
        if ($subject === '' || trim($html) === '') {
            return ['json' => '', 'error' => 'El asunto y el cuerpo HTML son obligatorios.'];
        }

        $payload = [
            'sender'      => ['email' => $from] + (trim($fromName) !== '' ? ['name' => trim($fromName)] : []),
            'to'          => [['email' => $to]],
            'subject'     => $subject,
            'htmlContent' => $html,
        ];
        if (trim((string)($msg['text'] ?? '')) !== '') {
            $payload['textContent'] = (string)$msg['text'];
        }
        $cc = [];
        foreach ((array)($msg['cc'] ?? []) as $c) {
            $c = trim((string)$c);
            if (filter_var($c, FILTER_VALIDATE_EMAIL) !== false) {
                $cc[] = ['email' => $c];
            }
        }
        if ($cc !== []) {
            $payload['cc'] = $cc;
        }

        /************************************/
        // Adjuntos: base64 (misma carpeta permitida y topes que SMTP)
        $total = 0;
        $att   = [];
        foreach ((array)($msg['attachments'] ?? []) as $a) {
            $real = realpath((string)($a['path'] ?? ''));
            $base = isset(ConfigAPP::APP['mailAttachmentsBasePath']) ? realpath((string)ConfigAPP::APP['mailAttachmentsBasePath']) : false;
            if ($real === false || !is_file($real) || !is_readable($real)) {
                return ['json' => '', 'error' => 'Un adjunto no existe o no se puede leer.'];
            }
            if ($base === false || strpos($real, rtrim($base, '/').'/') !== 0) {
                return ['json' => '', 'error' => 'Un adjunto está fuera de la carpeta permitida.'];
            }
            $size   = (int)filesize($real);
            $total += $size;
            if ($size > self::MAX_FILE_BYTES || $total > self::MAX_TOTAL_BYTES) {
                return ['json' => '', 'error' => 'Los adjuntos superan el tamaño permitido.'];
            }
            $name  = trim(str_replace(["\r", "\n"], '', (string)($a['name'] ?? basename($real))));
            $att[] = ['name' => $name !== '' ? $name : basename($real), 'content' => base64_encode((string)file_get_contents($real))];
        }
        if ($att !== []) {
            $payload['attachment'] = $att;
        }

        $json = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
        if (!is_string($json)) {
            return ['json' => '', 'error' => 'No se pudo serializar el mensaje.'];
        }
        return ['json' => $json, 'error' => null];

    }

}
