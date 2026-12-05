<?php
/*******************************************************************************************************************/
/*                                              Se define la clase                                                 */
/*******************************************************************************************************************/
/**
 * Elige el transporte segun el motor (id de `core_config_email`: 1 SMTP, 2 Gmail, 3 SendingBlue).
 *
 * Un motor desconocido (0, null, otro) NO cae en un valor por defecto: devuelve null para que el llamador responda
 * con un MailResult de error explicito (antes `Base_SelectMail` retornaba null con un warning).
 */
class MailTransportFactory {

    /*******************************************************************/
    // Constantes
    /*******************************************************************/
    public const SMTP        = 1;
    public const GMAIL       = 2;
    public const SENDINGBLUE = 3;

    /** id => nombre (para formularios y mensajes) */
    public const MOTORES = [
        self::SMTP        => 'SMTP',
        self::GMAIL       => 'Gmail',
        self::SENDINGBLUE => 'SendingBlue',
    ];

    /*******************************************************************/
    // ¿Es un motor valido?
    /*******************************************************************/
    public static function esMotor($motor): bool {
        // Solo enteros (o su texto): 1.5 no es el motor 1
        if (is_string($motor)) {
            $motor = trim($motor);
            if (preg_match('/^\d+$/', $motor) !== 1) {
                return false;
            }
            $motor = (int)$motor;
        }
        return is_int($motor) && isset(self::MOTORES[$motor]);
    }

    /*******************************************************************/
    // Transporte del motor, o null si el motor no existe
    /*******************************************************************/
    public static function make($motor): ?MailTransport {
        switch ((int)$motor) {
            case self::SMTP:
                return new SmtpMailTransport(ConfigMail::SMTPSender, 'smtp');
            case self::GMAIL:
                // Gmail es SMTP con valores por defecto; exige contrasena de aplicacion (2FA)
                $cfg = ConfigMail::GmailSender;
                $cfg['SERVERURL']    = trim((string)$cfg['SERVERURL']) !== '' ? $cfg['SERVERURL'] : 'smtp.gmail.com';
                $cfg['SERVERPORT']   = (int)$cfg['SERVERPORT'] > 0 ? $cfg['SERVERPORT'] : 465;
                $cfg['SERVERSECURE'] = trim((string)$cfg['SERVERSECURE']) !== '' ? $cfg['SERVERSECURE'] : 'SSL';
                return new SmtpMailTransport($cfg, 'gmail');
            case self::SENDINGBLUE:
                $cfg = ConfigMail::SendingBlueSender;
                $cfg['SERVERURL'] = trim((string)$cfg['SERVERURL']) !== '' ? $cfg['SERVERURL'] : 'https://api.brevo.com/v3/smtp/email';
                return new BrevoMailTransport($cfg);
            default:
                return null;
        }
    }

}
