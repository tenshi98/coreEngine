<?php
/*******************************************************************************************************************/
/*                                              Se define la interfaz                                              */
/*******************************************************************************************************************/
/**
 * Transporte de correo comun a los tres motores (SMTP, Gmail, SendingBlue).
 *
 * Mensaje normalizado ($msg):
 *  - to          string  destinatario (obligatorio)
 *  - subject     string  asunto en texto plano (obligatorio)
 *  - html        string  cuerpo HTML (obligatorio)
 *  - text        string  alternativa en texto plano (opcional)
 *  - cc          array   correos en copia (opcional)
 *  - attachments array   [['path' => ruta absoluta, 'name' => nombre visible], ...] (opcional)
 *
 * El remitente sale siempre de la configuracion del motor (ConfigMail), nunca del mensaje.
 * Una implementacion NUNCA lanza ni aborta la peticion: todo fallo vuelve como MailResult.
 */
interface MailTransport {

    /**
     * Envia el mensaje.
     *
     * @param array $msg Mensaje normalizado (ver arriba).
     * @return MailResult Resultado del envio.
     */
    public function send(array $msg): MailResult;

}
