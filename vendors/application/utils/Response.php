<?php
/*******************************************************************************************************************/
/*                                              Se define la clase                                                 */
/*******************************************************************************************************************/
/**
 * Clase Response
 *
 * Encapsula la generación de respuestas HTTP en formato JSON
 * para la API, asegurando una estructura estandarizada.
 *
 * Responsabilidades:
 * - Definir códigos HTTP
 * - Enviar headers adecuados
 * - Formatear respuestas JSON consistentes
 * - Finalizar la ejecución del script
 *
 * Estructura estándar de respuesta:
 * {
 *   "status": 200,
 *   "message": "Mensaje descriptivo",
 *   "data": {...}
 * }
 *
 * @package App\Core
 */
class Response {
    /**
     * Envía una respuesta JSON al cliente y finaliza la ejecución.
     *
     * Este método:
     * - Define el código HTTP
     * - Establece headers necesarios (JSON + CORS básico)
     * - Codifica la respuesta en formato JSON
     * - Termina la ejecución del script con exit
     *
     * Headers incluidos:
     * - Content-Type: application/json
     * - Access-Control-Allow-Origin: * (CORS abierto)
     *
     * @param int         $status  Código HTTP (200, 201, 400, 404, etc.)
     * @param string      $message Mensaje descriptivo de la respuesta
     * @param mixed|null  $data    Datos adicionales (payload)
     *
     * @return void
     *
     * @example
     * Response::json(200, 'OK', ['id' => 1]);
     */
    public static function json($status, $message, $data = null) {

        // Definir código de respuesta HTTP
        // El 419 no existe en el mapa de Apache (sale como 500): se fija la linea de estado explicita
        if ((int) $status === 419) {
            header('HTTP/1.1 419 Page Expired', true, 419);
        } else {
            http_response_code($status);
        }

        // Headers de respuesta
        header('Content-Type: application/json; charset=utf-8');
        header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE');
        header('Access-Control-Allow-Headers: Content-Type, Authorization, X-CSRF-Token, X-Idempotency-Key');
        header('Access-Control-Allow-Origin: *');
        header('Access-Control-Allow-*');

        // Token CSRF actual de la sesión (si existe): permite al cliente
        // (functions_v2.js) sincronizar window.CSRF_TOKEN en cada respuesta,
        // tanto en éxitos como en errores 419, evitando tokens obsoletos.
        // Clave alineada con CsrfToken::SESSION_KEY ('csrf_token').
        if (!headers_sent() && session_status() === PHP_SESSION_ACTIVE && !empty($_SESSION['csrf_token'])) {
            header('X-CSRF-Token: '.$_SESSION['csrf_token']);
        }

        // Estructura estándar de respuesta
        $response = [
            'status'  => $status,
            'message' => $message,
            'data'    => $data
        ];

        // Codificar y enviar respuesta
        $encoded = json_encode($response, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
        // Cierra la clave de idempotencia (guarda la respuesta 2xx o libera en error)
        self::closeIdempotency($status, $encoded);
        echo $encoded;
        // Detengo la ejecucion
        exit;

    }

    /**
     * Envía una respuesta exitosa.
     *
     * Método helper para simplificar respuestas HTTP exitosas.
     *
     * Códigos típicos:
     * - 200 OK
     * - 201 Created
     *
     * @param string     $message Mensaje de éxito
     * @param mixed|null $data    Datos de respuesta
     * @param int        $status  Código HTTP (default: 200)
     *
     * @example
     * Response::success('Usuario creado', ['id' => 10], 201);
     */
    public static function success($message = 'Success', $data = null, $status = 200) {
        self::json($status, $message, $data);
    }

    /**
     * Envía una respuesta de error.
     *
     * Método helper para respuestas de fallo.
     *
     * Códigos típicos:
     * - 400 Bad Request
     * - 401 Unauthorized
     * - 404 Not Found
     * - 422 Unprocessable Entity
     * - 500 Internal Server Error
     *
     * @param string     $message Mensaje de error
     * @param int        $status  Código HTTP (default: 400)
     * @param mixed|null $data    Información adicional (ej: errores de validación)
     *
     * @example
     * Response::error('No autorizado', 401);
     * Response::error('Error de validación', 422, ['email' => ['Requerido']]);
     */
    public static function error($message = 'Error', $status = 500, $data = null) {
        self::json($status, $message, $data);
    }

    /**
     * Se codifica directamente un dato.
     *
     * Método helper para codificacion directa.
     *
     * Códigos típicos:
     * - 400 Bad Request
     * - 401 Unauthorized
     * - 404 Not Found
     * - 422 Unprocessable Entity
     * - 500 Internal Server Error
     *
     * @param int        $status  Código HTTP (default: 400)
     * @param mixed|null $data    Información a pasar
     *
     * @example
     * Response::direct('No autorizado', 401);
     * Response::direct('Error de validación', 422);
     */
    public static function direct($data = null, $status = 200) {

        // Definir código de respuesta HTTP
        http_response_code($status);

        // Headers de respuesta
        header('Content-Type: application/json; charset=utf-8');
        header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE');
        header('Access-Control-Allow-Headers: Content-Type, Authorization');
        header('Access-Control-Allow-Origin: *');

        // Codificar y enviar respuesta
        $encoded = json_encode($data, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
        // Cierra la clave de idempotencia (guarda la respuesta 2xx o libera en error)
        self::closeIdempotency($status, $encoded);
        echo $encoded;
        // Detengo la ejecucion
        exit;

    }

    /**
     * Envía una respuesta de manejo de datos.
     *
     * Método helper para el manejo de datos del filemanager.
     *
     * @param bool    $success true o false
     * @param string  $message Mensaje de notificacion
     *
     * @example
     * Response::fileData(true, 'No autorizado');
     * Response::fileData(false, 'Error de validación');
     */
    public static function fileData($success = null, $message = null) {

        // Definir código de respuesta HTTP
        http_response_code(200);

        // Headers de respuesta
        header('Content-Type: application/json; charset=utf-8');
        header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE');
        header('Access-Control-Allow-Headers: Content-Type, Authorization');
        header('Access-Control-Allow-Origin: *');

        // Codificar y enviar respuesta
        $encoded = json_encode(["success" => $success, "message" => $message], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
        // Cierra la clave de idempotencia (guarda la respuesta 2xx o libera en error)
        self::closeIdempotency(200, $encoded);
        echo $encoded;
        // Detengo la ejecucion
        exit;

    }

    /**
     * Cierra la clave de idempotencia de la petición (si la hay) antes de enviar la respuesta.
     *
     * No hace nada si la clase no está cargada o la petición no reclamó ninguna clave.
     *
     * @param int         $status  Código HTTP de la respuesta.
     * @param string|null $encoded Cuerpo JSON ya codificado.
     *
     * @return void
     */
    private static function closeIdempotency($status, $encoded) {
        if (class_exists('IdempotencyKey', false)) {
            IdempotencyKey::finish((int)$status, $encoded);
        }
    }

}
