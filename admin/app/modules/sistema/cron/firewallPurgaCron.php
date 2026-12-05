<?php
/*******************************************************************************************************************/
/*                                              Se define la clase                                                 */
/*******************************************************************************************************************/
/**
 * Class firewallPurgaCron
 *
 * Cron del modulo `sistema`: elimina de iptables (cadena INPUT) las reglas DROP temporales de la lista negra
 * cuyo `--datestop` ya vencio (FunctionsServerShell::purgarReglasCaducadas). Las reglas caducan solas en el
 * firewall pero quedaban inactivas en la tabla; esta purga las retira. Usa el mismo mecanismo que el bloqueo
 * (shell_exec de iptables, sin sudo): el usuario del crontab necesita los mismos privilegios que el que bloquea.
 * Falla seguro: sin permisos o sin iptables no lanza excepcion, registra en el log y termina como Omitido (400).
 * Lo descubre InternalFunctionsCronEscaner (clave `sistema.firewallPurgaCron`); alta inactiva. Sin salida ni
 * efectos al cargar el archivo; no usa Response, exit, getUserData ni $_POST.
 */
class firewallPurgaCron {

    /*******************************************************************/
    // Metadatos del cron (el alta nace inactiva)
    /*******************************************************************/
    public static function ListDataCron(): array {
        return [
            'Nombre'      => 'Purgar reglas caducadas del firewall',
            'Descripcion' => 'Elimina de iptables las reglas DROP de la lista negra cuyo bloqueo temporal ya vencio',
            'Expresion'   => '*/15 * * * *',
            'Timeout'     => 60,
        ];
    }

    /*******************************************************************/
    // Ejecucion
    /*******************************************************************/
    public function Run(int $idUsuario = 0): array {
        try {
            $res = (new FunctionsServerShell())->purgarReglasCaducadas();
        } catch (\Throwable $e) {
            error_log('firewallPurgaCron: '.$e->getMessage());
            return ['status' => false, 'code' => 400, 'message' => 'Purga no ejecutada'];
        }
        if (($res['success'] ?? false) !== true) {
            error_log('firewallPurgaCron: '.($res['data'] ?? 'fallo'));
            return ['status' => false, 'code' => 400, 'message' => (string)($res['data'] ?? 'Purga no ejecutada')];
        }
        return ['status' => true, 'code' => 200, 'message' => (string)$res['data']];
    }
}
