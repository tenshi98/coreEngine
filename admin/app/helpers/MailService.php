<?php
/*******************************************************************************************************************/
/*                                              Se define la clase                                                 */
/*******************************************************************************************************************/
/**
 * Envía correos transaccionales del sistema (por ahora, recuperación de contraseña) a través de las plantillas
 * del sistema (`MailTemplateService`): el texto, el motor, la copia y el estado activo se administran en
 * Plataforma > Plantillas de Correo y en Configuracion Sistema.
 */
class MailService {

    /******************************************************************************/
    /**
     * Envía el correo con el enlace de restablecimiento de contraseña.
     *
     * El mensaje solo incluye la URL con el token de un solo uso (nunca una
     * contraseña): el usuario define su nueva contraseña al abrir el enlace.
     *
     * @param Base   $f3          Instancia de Fat-Free Framework.
     * @param array  $dataUser    Datos del usuario destinatario ('email', ...).
     * @param string $ResetURL    Enlace de restablecimiento (…/reset-password?token=…).
     * @param int    $vigenciaMin Minutos de validez del enlace (se informa en el correo).
     *
     * @return MailResult Resultado del envío (ok = true si se envió).
     */
    public function sendPasswordReset($f3, $dataUser, $ResetURL, $vigenciaMin = 60){

        $mailTemplateService = new MailTemplateService();
        return $mailTemplateService->send($f3, 'recuperar_password', (string)$dataUser['email'], [
            'email'        => (string)$dataUser['email'],
            'reset_url'    => (string)$ResetURL,
            'vigencia_min' => (int)$vigenciaMin,
        ]);

    }

}
