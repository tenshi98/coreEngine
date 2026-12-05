<?php
/*******************************************************************************************************************/
/*                                              Se define la clase                                                 */
/*******************************************************************************************************************/
/**
 * Transporte SMTP directo por socket (sin dependencias). Lo usan los motores SMTP y Gmail.
 *
 * Corrige los fallos del cliente anterior (plugin F3): envia `Content-Type: text/html` (multipart texto + HTML),
 * codifica el asunto y los nombres en RFC 2047, admite copia (Cc) y adjuntos, y NUNCA aborta la peticion: cualquier
 * fallo vuelve como MailResult con un mensaje sin credenciales.
 *
 * Seguridad (`SERVERSECURE`): 'SSL' = cifrado implicito (465), 'TLS' = STARTTLS (587), cualquier otro valor = sin cifrar.
 * Autenticacion AUTH LOGIN con `USEREMAIL` como usuario (Gmail exige una contrasena de aplicacion, con 2FA).
 * Remitente: `USEREMAIL`, con `USERNAME` como nombre visible.
 */
class SmtpMailTransport implements MailTransport {

    /*******************************************************************/
    // Variables
    /*******************************************************************/
    private const MAX_FILE_BYTES  = 10485760;  // 10 MB por archivo
    private const MAX_TOTAL_BYTES = 20971520;  // 20 MB en total

    private array $cfg;
    private string $provider;
    private int $timeout;
    /** @var resource|null */
    private $sock = null;

    /*******************************************************************/
    // Constructor
    /*******************************************************************/
    /**
     * @param array  $cfg      SERVERURL, SERVERPORT, SERVERSECURE, USEREMAIL, USERNAME, PASSWORD.
     * @param string $provider Etiqueta del motor ('smtp' | 'gmail') para el MailResult.
     * @param int    $timeout  Segundos de espera de red.
     */
    public function __construct(array $cfg, string $provider = 'smtp', int $timeout = 20){
        $this->cfg      = $cfg;
        $this->provider = $provider;
        $this->timeout  = $timeout;
    }

    /*******************************************************************/
    // Envio
    /*******************************************************************/
    public function send(array $msg): MailResult {

        /************************************/
        // Configuracion minima
        $host  = trim((string)($this->cfg['SERVERURL'] ?? ''));
        $port  = (int)($this->cfg['SERVERPORT'] ?? 0);
        $from  = self::clean((string)($this->cfg['USEREMAIL'] ?? ''));
        $pass  = (string)($this->cfg['PASSWORD'] ?? '');
        if ($host === '' || $port <= 0 || $from === '' || $pass === '') {
            return MailResult::fail($this->provider, 'config', 'El motor de correo '.$this->provider.' no está configurado (servidor, puerto, usuario o contraseña vacíos).');
        }

        /************************************/
        // Mensaje
        $to = self::clean((string)($msg['to'] ?? ''));
        if (filter_var($to, FILTER_VALIDATE_EMAIL) === false) {
            return MailResult::fail($this->provider, 'validation', 'El destinatario no es un correo válido.');
        }
        $cc = [];
        foreach ((array)($msg['cc'] ?? []) as $c) {
            $c = self::clean((string)$c);
            if (filter_var($c, FILTER_VALIDATE_EMAIL) !== false) {
                $cc[] = $c;
            }
        }
        $built = self::build($msg, $from, (string)($this->cfg['USERNAME'] ?? ''), $to, $cc);
        if ($built['error'] !== null) {
            return MailResult::fail($this->provider, 'validation', $built['error']);
        }

        /************************************/
        // Conversacion SMTP (todo error vuelve como MailResult)
        try {
            $this->connect($host, $port, strtoupper((string)($this->cfg['SERVERSECURE'] ?? '')), $from, $pass);
            $this->cmd('MAIL FROM:<'.$from.'>', [250]);
            foreach (array_merge([$to], $cc) as $rcpt) {
                $this->cmd('RCPT TO:<'.$rcpt.'>', [250, 251]);
            }
            $this->cmd('DATA', [354]);
            fwrite($this->sock, self::dotStuff($built['raw'])."\r\n.\r\n");
            $this->expect([250]);
            $this->cmd('QUIT', [221], true);
        } catch (MailTransportException $e) {
            $this->close();
            return MailResult::fail($this->provider, $e->getErrorCode(), $e->getMessage());
        } catch (Throwable $e) {
            $this->close();
            return MailResult::fail($this->provider, 'unknown', 'Error inesperado al enviar: '.$e->getMessage());
        }
        $this->close();
        return MailResult::ok($this->provider);

    }

    /*******************************************************************/
    // Arma el mensaje completo (cabeceras + cuerpo). Publico y estatico para probarlo sin red.
    // Devuelve ['raw' => string, 'error' => ?string]
    /*******************************************************************/
    public static function build(array $msg, string $from, string $fromName, string $to, array $cc = []): array {

        $subject = self::clean((string)($msg['subject'] ?? ''));
        $html    = (string)($msg['html'] ?? '');
        $text    = (string)($msg['text'] ?? '');
        if ($subject === '' || trim($html) === '') {
            return ['raw' => '', 'error' => 'El asunto y el cuerpo HTML son obligatorios.'];
        }
        if ($text === '') {
            $text = trim(html_entity_decode(strip_tags(preg_replace('/<(br|\/p|\/div|\/tr|\/h[1-6]|\/li)[^>]*>/i', "\n", $html)), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
        }

        /************************************/
        // Adjuntos (validados antes de armar)
        $files = [];
        $total = 0;
        foreach ((array)($msg['attachments'] ?? []) as $a) {
            $path = (string)($a['path'] ?? '');
            $real = realpath($path);
            $base = isset(ConfigAPP::APP['mailAttachmentsBasePath']) ? realpath((string)ConfigAPP::APP['mailAttachmentsBasePath']) : false;
            if ($real === false || !is_file($real) || !is_readable($real)) {
                return ['raw' => '', 'error' => 'Un adjunto no existe o no se puede leer.'];
            }
            if ($base === false || strpos($real, rtrim($base, '/').'/') !== 0) {
                return ['raw' => '', 'error' => 'Un adjunto está fuera de la carpeta permitida.'];
            }
            $size   = (int)filesize($real);
            $total += $size;
            if ($size > self::MAX_FILE_BYTES || $total > self::MAX_TOTAL_BYTES) {
                return ['raw' => '', 'error' => 'Los adjuntos superan el tamaño permitido.'];
            }
            $name    = self::clean((string)($a['name'] ?? basename($real)));
            $files[] = ['path' => $real, 'name' => $name !== '' ? $name : basename($real)];
        }

        /************************************/
        // Cabeceras
        $host = substr((string)strrchr($from, '@'), 1);
        $alt  = '=_alt_'.bin2hex(random_bytes(8));
        $mix  = '=_mix_'.bin2hex(random_bytes(8));
        $h = [
            'Date: '.date('r'),
            'From: '.self::mailbox($fromName, $from),
            'To: '.self::mailbox('', $to),
        ];
        if ($cc !== []) {
            $h[] = 'Cc: '.implode(', ', array_map(fn($c) => self::mailbox('', $c), $cc));
        }
        $h[] = 'Subject: '.self::encodeHeader($subject);
        $h[] = 'Message-ID: <'.bin2hex(random_bytes(12)).'@'.($host !== '' ? self::clean($host) : 'localhost').'>';
        $h[] = 'MIME-Version: 1.0';
        $h[] = 'Auto-Submitted: auto-generated';
        $h[] = $files === [] ? 'Content-Type: multipart/alternative; boundary="'.$alt.'"' : 'Content-Type: multipart/mixed; boundary="'.$mix.'"';

        /************************************/
        // Cuerpo: texto + HTML (UTF-8, quoted-printable)
        $part = static fn(string $type, string $body): string =>
            "--{$alt}\r\nContent-Type: {$type}; charset=UTF-8\r\nContent-Transfer-Encoding: quoted-printable\r\n\r\n"
            .quoted_printable_encode(str_replace(["\r\n", "\r"], "\n", $body))."\r\n";
        $alternative = $part('text/plain', $text).$part('text/html', $html)."--{$alt}--\r\n";

        if ($files === []) {
            $body = $alternative;
        } else {
            $body = "--{$mix}\r\nContent-Type: multipart/alternative; boundary=\"{$alt}\"\r\n\r\n".$alternative;
            foreach ($files as $f) {
                $n     = self::encodeHeader($f['name']);
                $body .= "--{$mix}\r\nContent-Type: application/octet-stream; name=\"{$n}\"\r\nContent-Transfer-Encoding: base64\r\n"
                    ."Content-Disposition: attachment; filename=\"{$n}\"\r\n\r\n"
                    .chunk_split(base64_encode((string)file_get_contents($f['path'])))."\r\n";
            }
            $body .= "--{$mix}--\r\n";
        }

        return ['raw' => implode("\r\n", $h)."\r\n\r\n".$body, 'error' => null];

    }

    /*******************************************************************/
    // Conexion: SSL implicito, STARTTLS o sin cifrar + AUTH LOGIN
    /*******************************************************************/
    private function connect(string $host, int $port, string $secure, string $user, string $pass): void {
        $scheme = $secure === 'SSL' ? 'ssl' : 'tcp';
        $s = @stream_socket_client($scheme.'://'.$host.':'.$port, $errno, $err, $this->timeout);
        if ($s === false) {
            throw new MailTransportException('connection', 'No se pudo conectar a '.$host.':'.$port.' ('.$err.').');
        }
        stream_set_timeout($s, $this->timeout);
        $this->sock = $s;
        $this->expect([220]);
        $this->cmd('EHLO '.(gethostname() ?: 'localhost'), [250]);
        if ($secure === 'TLS') {
            $this->cmd('STARTTLS', [220]);
            if (!@stream_socket_enable_crypto($this->sock, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) {
                throw new MailTransportException('connection', 'Falló el cifrado STARTTLS.');
            }
            $this->cmd('EHLO '.(gethostname() ?: 'localhost'), [250]);
        }
        $this->cmd('AUTH LOGIN', [334], false, 'auth');
        $this->cmd(base64_encode($user), [334], false, 'auth');
        $this->cmd(base64_encode($pass), [235], false, 'auth');
    }

    /*******************************************************************/
    // Comando SMTP y lectura de la respuesta
    /*******************************************************************/
    private function cmd(string $line, array $ok, bool $lenient = false, string $errorCode = 'rejected'): void {
        fwrite($this->sock, $line."\r\n");
        try {
            $this->expect($ok, $errorCode);
        } catch (MailTransportException $e) {
            if (!$lenient) {
                throw $e;
            }
        }
    }

    private function expect(array $ok, string $errorCode = 'rejected'): string {
        $resp = '';
        while (($l = fgets($this->sock, 1024)) !== false) {
            $resp .= $l;
            if (strlen($l) < 4 || $l[3] === ' ') {
                break;
            }
        }
        $code = (int)substr($resp, 0, 3);
        if ($resp === '') {
            throw new MailTransportException('connection', 'El servidor SMTP no respondió (tiempo agotado o conexión cerrada).');
        }
        if (!in_array($code, $ok, true)) {
            // La respuesta del servidor no incluye credenciales (los comandos AUTH no se eco-an en la respuesta)
            throw new MailTransportException($errorCode, 'El servidor SMTP respondió: '.trim($resp));
        }
        return $resp;
    }

    private function close(): void {
        if (is_resource($this->sock)) {
            @fclose($this->sock);
        }
        $this->sock = null;
    }

    /*******************************************************************/
    // Utilidades de formato
    /*******************************************************************/
    private static function dotStuff(string $raw): string {
        $unix    = str_replace(["\r\n", "\r"], "\n", $raw);
        $stuffed = (string)preg_replace('/^\./m', '..', $unix);
        return str_replace("\n", "\r\n", $stuffed);
    }

    /** Quita CR/LF (anti header-injection) y espacios extremos. */
    private static function clean(string $v): string {
        return trim(str_replace(["\r", "\n"], '', $v));
    }

    private static function mailbox(string $name, string $addr): string {
        $addr = self::clean(trim($addr, '<> '));
        $name = self::clean($name);
        return $name === '' ? $addr : self::encodeHeader($name).' <'.$addr.'>';
    }

    private static function encodeHeader(string $v): string {
        $v = self::clean($v);
        return preg_match('/^[\x20-\x7E]*$/', $v) === 1 ? $v : '=?UTF-8?B?'.base64_encode($v).'?=';
    }

}

/**
 * Error interno de un transporte (no sale de las clases de transporte: se convierte en MailResult).
 */
class MailTransportException extends RuntimeException {

    private string $errorCode;

    public function __construct(string $errorCode, string $message){
        parent::__construct($message);
        $this->errorCode = $errorCode;
    }

    public function getErrorCode(): string {
        return $this->errorCode;
    }

}
