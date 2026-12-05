<?php
/*******************************************************************************************************************/
/*                                              Se define la clase                                                 */
/*******************************************************************************************************************/
/**
 * Resultado unico de un envio de correo (SMTP, Gmail o SendingBlue).
 *
 * Reemplaza los retornos inconsistentes anteriores (bool / array de errores / false / null). El mensaje de error
 * nunca contiene credenciales: es seguro mostrarlo o registrarlo.
 *
 * Codigos: 'config' (motor sin configurar), 'validation' (mensaje invalido), 'connection' (red), 'auth' (credenciales),
 * 'rejected' (el servidor rechazo el mensaje), 'disabled' (caso desactivado), 'template' (plantilla no renderizable),
 * 'unknown'.
 */
class MailResult {

    /*******************************************************************/
    // Variables
    /*******************************************************************/
    public bool $ok;
    public ?string $error;
    public ?string $code;
    public string $provider;

    /*******************************************************************/
    // Constructor privado: usar ok() o fail()
    /*******************************************************************/
    private function __construct(bool $ok, ?string $error, ?string $code, string $provider){
        $this->ok       = $ok;
        $this->error    = $error;
        $this->code     = $code;
        $this->provider = $provider;
    }

    /*******************************************************************/
    // Envio correcto
    /*******************************************************************/
    public static function ok(string $provider): self {
        return new self(true, null, null, $provider);
    }

    /*******************************************************************/
    // Envio fallido
    /*******************************************************************/
    public static function fail(string $provider, string $code, string $error): self {
        return new self(false, $error, $code, $provider);
    }

    /*******************************************************************/
    // Representacion en array (para respuestas JSON y registro)
    /*******************************************************************/
    public function toArray(): array {
        return ['ok' => $this->ok, 'error' => $this->error, 'code' => $this->code, 'provider' => $this->provider];
    }

}
