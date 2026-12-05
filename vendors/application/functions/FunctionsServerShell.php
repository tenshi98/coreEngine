<?php
/*******************************************************************************************************************/
/*                                              Se define la clase                                                 */
/*******************************************************************************************************************/
class FunctionsServerShell {

	/*******************************************************************************************************************/
	/*                                                                                                                 */
	/*                                              Metodos Publicos                                                   */
	/*                                                                                                                 */
	/*******************************************************************************************************************/
	/******************************************************************************/
    /**
     * Ejecuta comandos administrativos o peticiones web en segundo plano en el servidor.
     *
     * Permite delegar tareas pesadas o de configuración (bloqueo de IP, wget) al sistema operativo.
     * Implementa validaciones de seguridad para IPs y URLs antes de la ejecución.
     *
     * @param string $tarea Dato de entrada (IP o URL) según el tipo de tarea.
     * @param int $Type Identificador del tipo de tarea (1: Iptables, 2: Wget, 3: Quitar IP del firewall); otro valor devuelve error sin ejecutar shell.
     * @param int $segundos Solo Type 1: duración del bloqueo en segundos (la regla caduca sola, módulo `time` de iptables). 0 = permanente (comportamiento histórico).
     *
     * @return array Resultado con éxito y datos, o error: ['success' => bool, 'data' => string].
	 *
	 * @example
	 * ```php
	 * $Shell->tareasServer('192.168.1.10', 1); //bloquea la IP en iptables; devuelve ['success' => true, 'data' => 'Ejecucion correcta']
	 * $Shell->tareasServer('https://www.ejemplo.com?param1=1', 2); //descarga la URL con wget en segundo plano
	 * ```
	 *
     */
    public function tareasServer(string $tarea, int $Type, int $segundos = 0): array {

        /********************** Si todo esta ok **********************/
        try {
            // Validación de integridad: la cadena de tarea no debe ser nula o vacía
            if (empty($tarea)) {
                return ['success' => false, 'data' => 'La tarea no puede estar vacía.'];
            }

            // Selección del comando de sistema a construir basado en el tipo de operación
            switch ($Type) {
                /*************************/
                // Caso 1: Gestión de seguridad mediante bloqueo de IP en el firewall (iptables)
                case 1:
                    if(filter_var(trim($tarea), FILTER_VALIDATE_IP)){
                        // Script de bloqueo: permanente (segundos = 0) o con caducidad (política de bloqueo)
                        $command = $this->comandoBloqueoIP(trim($tarea), $segundos);
                    }else{
                        return ['success' => false, 'data' => 'Verifique el dato solicitado, no es una IP.'];
                    }
                    break;
                /*************************/
                // Caso 2: Ejecución de petición HTTP asíncrona mediante wget
                case 2:
                    // Defensa SSRF: valida esquema http/https y que el host no resuelva a redes internas o reservadas
                    $DataValidations = new FunctionsDataValidations();
                    $validacionUrl   = $DataValidations->validarUrlExterna(trim($tarea));
                    if($validacionUrl['success'] === false){
                        return ['success' => false, 'data' => $validacionUrl['error']];
                    }
                    // Escapa el argumento de la URL para prevenir inyecciones de comandos shell
                    $urlSeguro = escapeshellarg(trim($tarea));
                    // Ejecuta wget en modo silencioso y en segundo plano (&)
                    $command = "/usr/bin/wget -N -q $urlSeguro &";
                    break;
                /*************************/
                // Caso 3: Eliminar IP de la lista negra del firewall (iptables -D)
                case 3:
                    if(filter_var(trim($tarea), FILTER_VALIDATE_IP)){
                        // Script de desbloqueo: quita todas las reglas DROP de la IP (permanentes y con caducidad)
                        $command = $this->comandoDesbloqueoIP(trim($tarea));
                    }else{
                        return ['success' => false, 'data' => 'Verifique el dato solicitado, no es una IP.'];
                    }
                    break;
                /*************************/
                // Tipo desconocido: no se ejecuta nada en el shell
                default:
                    return ['success' => false, 'data' => 'Tipo de tarea no válido ('.$Type.').'];
            }

            // Intento de ejecución del comando construido en la terminal del sistema operativo
            try {
                // Ejecución del comando y captura de la salida estándar
                $resultado = shell_exec($command);

                // Si shell_exec retorna null, indica que hubo un error o el comando no produjo salida
                if ($resultado === null) {
                    // Scripts de firewall (Type 1 y 3): sin salida = sin OK (iptables ausente o sin permisos)
                    if ($Type === 1 || $Type === 3) {
                        return ['success' => false, 'data' => 'Error al ejecutar el comando. No se recibió confirmación.'];
                    }
                    return ['success' => false, 'data' => 'Error al ejecutar el comando. No se recibió salida.'];
                }
                // Scripts de firewall (Type 1 y 3): terminan con `echo OK`; sin esa confirmacion no se da por aplicado
                if (($Type === 1 || $Type === 3) && preg_match('/^OK$/m', $resultado) !== 1) {
                    return ['success' => false, 'data' => 'Error al ejecutar el comando. No se recibió confirmación.'];
                }

                // Confirmación de envío del comando al sistema
                return ['success' => true, 'data' => 'Ejecucion correcta'];
            } catch (\Throwable $th) {
                // Captura de errores fatales durante el proceso de ejecución shell
                return ['success' => false, 'data' => $th->getMessage(), 'code' => $th->getCode()];
            }

        } catch (Exception $e) {
            // Manejo de excepciones generales y sanitización de mensajes de error
            return ['success' => false, 'data' => 'Ocurrió un error:'.htmlspecialchars($e->getMessage())];
        }

    }


    /******************************************************************************/
    /**
     * Construye el script de bloqueo de una IP en iptables (no lo ejecuta).
     *
     * Elimina antes las reglas DROP previas de la IP (evita acumular duplicados y renueva la caducidad).
     * Con $segundos > 0 la regla usa `-m time --datestop` (UTC): el firewall deja de aplicarla al vencer,
     * sin tareas programadas y sobreviviendo a reinicios. Si el módulo `time` no está disponible
     * cae a regla permanente (falla cerrado: nunca deja la IP sin bloquear; decision vigente, la regla permanente
     * se mantiene hasta el desbloqueo). `--utc` solo se pasa al añadir: iptables 1.8 no lo imprime al listar.
     * Imprime `OK` solo si la regla se añadió de verdad (si iptables falta o no tiene permisos no hay OK y tareasServer devuelve "No se recibió confirmación"); stderr de iptables silenciado; la persistencia es best-effort.
     *
     * @param string $IP       IP ya validada con FILTER_VALIDATE_IP.
     * @param int    $segundos Duración en segundos; 0 o menos = permanente.
     *
     * @return string Script shell.
     *
     * @example
     * ```php
     * $Shell->comandoBloqueoIP('203.0.113.45', 7200); //script con --datestop = ahora + 2 h (UTC)
     * ```
     */
    public function comandoBloqueoIP(string $IP, int $segundos = 0): string {
        $limpia = $this->comandoLimpiarReglasIP($IP);
        if ($segundos > 0) {
            $fin   = gmdate('Y-m-d\TH:i:s', time() + $segundos);
            $regla = "iptables -A INPUT -s ".$IP." -m time --utc --datestop ".$fin." -j DROP 2>/dev/null || iptables -A INPUT -s ".$IP." -j DROP 2>/dev/null";
        } else {
            $regla = "iptables -A INPUT -s ".$IP." -j DROP 2>/dev/null";
        }
        return "
                        ".$limpia."

                        # Agrega la IP a la lista negra (DROP todo el tráfico entrante); OK solo si la regla se añadió
                        if ".$regla."; then
                            ".$this->comandoPersistirReglas()."
                            echo OK
                        fi";
    }

    /******************************************************************************/
    /**
     * Construye el script de desbloqueo de una IP (no lo ejecuta): elimina todas sus reglas DROP.
     *
     * @param string $IP IP ya validada con FILTER_VALIDATE_IP.
     *
     * @return string Script shell.
     */
    public function comandoDesbloqueoIP(string $IP): string {
        return "
                        # Elimina la IP de la lista negra (todas sus reglas DROP, permanentes o con caducidad); OK solo si iptables responde
                        if iptables -S INPUT >/dev/null 2>&1; then
                            ".$this->comandoLimpiarReglasIP($IP)."
                            ".$this->comandoPersistirReglas()."
                            echo OK
                        fi";
    }

    /******************************************************************************/
    /**
     * Parsea la salida de `iptables -S INPUT` y devuelve las reglas DROP temporales ya caducadas (no ejecuta nada).
     *
     * Solo cuenta una regla si TODAS estas condiciones se cumplen: cadena INPUT (`-A INPUT`), objetivo `-j DROP`,
     * `-m time` con `--datestop` (formato `YYYY-MM-DDTHH:MM:SS`) estrictamente anterior a `$ahora` (UTC), y
     * argumentos con caracteres seguros (sin comillas ni metacaracteres). `--utc` es opcional: iptables 1.8 (nf_tables)
     * lo acepta al añadir pero no lo imprime al listar (la hora listada es UTC por defecto). Reglas con `--kerneltz` o
     * `--localtz` (la hora no seria UTC), sin `--datestop`, de otras cadenas o con otro objetivo se ignoran siempre.
     *
     * @param string   $salida Texto de `iptables -S INPUT`.
     * @param int|null $ahora  Marca de tiempo UTC de referencia (null = ahora).
     *
     * @return array Lista de reglas caducadas, cada una `['regla' => linea original, 'args' => [tokens tras `-A INPUT`], 'datestop' => string]`.
     *
     * @example
     * ```php
     * $Shell->parsearReglasCaducadas("-P INPUT ACCEPT\n-A INPUT -s 203.0.113.45/32 -m time --datestop 2020-01-01T00:00:00 -j DROP");
     * ```
     */
    public function parsearReglasCaducadas(string $salida, ?int $ahora = null): array {
        $ahora    = $ahora ?? time();
        $caducadas = [];
        foreach (preg_split('/\R/', $salida) ?: [] as $linea) {
            $linea = trim($linea);
            if (strncmp($linea, '-A INPUT ', 9) !== 0) {
                continue;
            }
            $tokens = preg_split('/\s+/', $linea) ?: [];
            // Todos los tokens deben ser seguros (sin comillas ni metacaracteres de shell)
            $seguro = true;
            foreach ($tokens as $t) {
                if (preg_match('/^[A-Za-z0-9_.:\/,=!-]+$/', $t) !== 1) {
                    $seguro = false;
                    break;
                }
            }
            if (!$seguro || count($tokens) < 6) {
                continue;
            }
            // Debe terminar en `-j DROP`, usar el modulo time (sin --kerneltz/--localtz) y tener --datestop
            $n = count($tokens);
            if ($tokens[$n - 2] !== '-j' || $tokens[$n - 1] !== 'DROP') {
                continue;
            }
            $iMod = array_search('time', $tokens, true);
            if ($iMod === false || ($tokens[$iMod - 1] ?? '') !== '-m' || in_array('--kerneltz', $tokens, true) || in_array('--localtz', $tokens, true)) {
                continue;
            }
            $iStop = array_search('--datestop', $tokens, true);
            if ($iStop === false || !isset($tokens[$iStop + 1]) || preg_match('/^\d{4}-\d\d-\d\dT\d\d:\d\d:\d\d$/', $tokens[$iStop + 1]) !== 1) {
                continue;
            }
            $fin = strtotime($tokens[$iStop + 1].' UTC');
            if ($fin === false || $fin >= $ahora) {
                continue;
            }
            $caducadas[] = ['regla' => $linea, 'args' => array_slice($tokens, 2), 'datestop' => $tokens[$iStop + 1]];
        }
        return $caducadas;
    }

    /******************************************************************************/
    /**
     * Construye el script que elimina las reglas DROP caducadas de INPUT (no lo ejecuta).
     *
     * Por cada regla vencida (ver parsearReglasCaducadas) emite `iptables -D INPUT <mismos argumentos>` y la marca
     * `PURGADA`; si no hay ninguna devuelve cadena vacia. Cierra con la persistencia de reglas solo si borra algo.
     *
     * @param string   $salidaIptables Texto de `iptables -S INPUT`.
     * @param int|null $ahora          Marca de tiempo UTC de referencia (null = ahora).
     *
     * @return string Script shell ('' si no hay nada que purgar).
     */
    public function comandoPurgaCaducadas(string $salidaIptables, ?int $ahora = null): string {
        $lineas = [];
        foreach ($this->parsearReglasCaducadas($salidaIptables, $ahora) as $r) {
            $args     = implode(' ', array_map('escapeshellarg', $r['args']));
            $lineas[] = "iptables -D INPUT ".$args." 2>/dev/null && echo PURGADA";
        }
        if ($lineas === []) {
            return '';
        }
        return implode("\n", $lineas)."\n".$this->comandoPersistirReglas()."\n";
    }

    /******************************************************************************/
    /**
     * Elimina del firewall las reglas DROP temporales de INPUT cuyo `--datestop` ya vencio.
     *
     * Lista `iptables -S INPUT`, calcula las caducadas y ejecuta su borrado con el mismo mecanismo de
     * `tareasServer` (shell_exec de `iptables`, sin sudo). Falla seguro: nunca lanza excepcion; sin permisos,
     * sin iptables o sin shell_exec devuelve `success false` y no toca nada. Reglas sin `--datestop` o de otras
     * cadenas no se tocan.
     *
     * @return array ['success' => bool, 'data' => string, 'eliminadas' => int]
     *
     * @example
     * ```php
     * $Shell->purgarReglasCaducadas(); // ['success' => true, 'data' => 'Reglas caducadas eliminadas: 2', 'eliminadas' => 2]
     * ```
     */
    public function purgarReglasCaducadas(): array {
        try {
            if (!function_exists('shell_exec') || in_array('shell_exec', array_map('trim', explode(',', (string)ini_get('disable_functions'))), true)) {
                return ['success' => false, 'data' => 'shell_exec no disponible.', 'eliminadas' => 0];
            }
            $salida = shell_exec('iptables -S INPUT 2>&1');
            // Sin la politica `-P INPUT` el listado fallo (sin permisos, sin iptables): no se toca nada
            if (!is_string($salida) || strpos($salida, '-P INPUT') === false) {
                return ['success' => false, 'data' => 'iptables no disponible o sin permisos.', 'eliminadas' => 0];
            }
            $script = $this->comandoPurgaCaducadas($salida);
            if ($script === '') {
                return ['success' => true, 'data' => 'Sin reglas caducadas.', 'eliminadas' => 0];
            }
            $res = (string) shell_exec($script);
            $n   = preg_match_all('/^PURGADA$/m', $res);
            return ['success' => true, 'data' => 'Reglas caducadas eliminadas: '.$n, 'eliminadas' => (int)$n];
        } catch (\Throwable $th) {
            return ['success' => false, 'data' => 'Error al purgar reglas: '.$th->getMessage(), 'eliminadas' => 0];
        }
    }

    /******************************************************************************/
    // Linea shell que borra cada regla `-A INPUT -s <IP>/32 ... -j DROP` existente
    /******************************************************************************/
    private function comandoLimpiarReglasIP(string $IP): string {
        return "iptables -S INPUT 2>/dev/null | grep -F -e \"-s ".$IP."/32 \" | grep -e \"-j DROP\" | sed 's/^-A /-D /' | while read -r r; do iptables \$r 2>/dev/null; done";
    }

    /******************************************************************************/
    // Bloque shell que persiste las reglas (varia segun la distribucion)
    /******************************************************************************/
    private function comandoPersistirReglas(): string {
        return "# Guarda los cambios (puede variar según la distribución)
                        if command -v netfilter-persistent >/dev/null 2>&1; then
                            netfilter-persistent save >/dev/null 2>&1
                        elif command -v iptables-save >/dev/null 2>&1; then
                            iptables-save > /etc/iptables/rules.v4 2>/dev/null
                        fi";
    }


}
