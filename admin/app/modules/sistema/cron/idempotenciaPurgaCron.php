<?php
/*******************************************************************************************************************/
/*                                              Se define la clase                                                 */
/*******************************************************************************************************************/
/**
 * Class idempotenciaPurgaCron
 *
 * Cron del modulo `sistema`: elimina de `core_idempotencia` las claves de idempotencia vencidas
 * (respuestas reproducibles cuyo TTL expiro y claves "en proceso" abandonadas). ADR-0034.
 * Lo descubre InternalFunctionsCronEscaner (clave `sistema.idempotenciaPurgaCron`) y lo ejecuta el runner CLI
 * (`admin/cron.php`). Sin salida ni efectos al cargar el archivo; no usa Response, exit, getUserData ni $_POST.
 */
class idempotenciaPurgaCron {

    /*******************************************************************/
    // Metadatos del cron (el alta nace inactiva)
    /*******************************************************************/
    public static function ListDataCron(): array {
        return [
            'Nombre'      => 'Purgar claves de idempotencia',
            'Descripcion' => 'Elimina las claves de idempotencia de escrituras vencidas',
            'Expresion'   => '30 2 * * *',
            'Timeout'     => 120,
        ];
    }

    /*******************************************************************/
    // Ejecucion: borra por lotes hasta vaciar lo vencido
    /*******************************************************************/
    public function Run(int $idUsuario = 0): array {

        /************************************/
        // Clase del nucleo (no siempre cargada en el proceso CLI)
        if (!class_exists('IdempotencyKey', false)) {
            require_once __DIR__ . '/../../../../../vendors/application/security/IdempotencyKey.php';
        }

        /************************************/
        // Conexion
        try {
            $DBConn = Database::getSQLConnection(ConfigDataBase::MySQL_ADMIN);
        } catch (\Throwable $e) {
            return ['status' => false, 'code' => 500, 'message' => 'Sin conexión a la BD'];
        }

        /************************************/
        // Lotes de 5000 con tope de seguridad
        $total = 0;
        for ($i = 0; $i < 100; $i++) {
            $n = IdempotencyKey::purge($DBConn, 5000);
            $total += $n;
            if ($n < 5000) {
                break;
            }
        }

        /************************************/
        // Retorno
        return ['status' => true, 'code' => 200, 'message' => 'Claves eliminadas: '.$total];
    }
}
