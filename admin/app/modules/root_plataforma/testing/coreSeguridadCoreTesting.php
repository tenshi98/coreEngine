<?php
/*******************************************************************************************************************/
/*                                              Se define la clase                                                 */
/*******************************************************************************************************************/
/**
 * Class coreSeguridadCoreTesting
 *
 * Pruebas del core compartido (modulo `root_plataforma`):
 *  - QueryBuilder::queryNRows respeta `limit` (e ignora `order`), sobre una tabla TEMPORAL `zz_qb_limit`
 *    (existe solo en la conexion de la prueba; no deja datos).
 *  - Lista negra del firewall ligada a Seguridad_BloqueoMaxSeg: scripts de FunctionsServerShell
 *    (comandoBloqueoIP / comandoDesbloqueoIP) y paso de la politica desde BruteForceService.
 *  - Purga de reglas caducadas (parser de `iptables -S` simulado, script y cron firewallPurgaCron).
 * No ejecuta iptables ni shell: solo construye y compara los scripts.
 * Cada prueba devuelve un arreglo [caso => 'OK'|'FALLO: razon'] (docs/architecture/testing/contract.md).
 *
 * @see skills/testing/SKILL.md
 */
class coreSeguridadCoreTesting extends ControllerBase {

    /*******************************************************************/
    // Constructor
    /*******************************************************************/
    public function __construct(){
        /*=========== Se instancian los datos ===========*/
        $DB_conn_1     = Database::getSQLConnection(ConfigDataBase::MySQL_1);
        $queryBuilder  = new QueryBuilder();
        $checkData     = new CheckData();
        /*========== Datos para la clase padre ==========*/
        parent::__construct($DB_conn_1, $queryBuilder, $checkData);
    }

    /******************************************************************************/
    /*                                 EJECUCION                                  */
    /******************************************************************************/

    /**
     * queryNRows: con `limit` el conteo se acota; sin `limit` cuenta todo; `order` no altera el total.
     */
    public function queryNRowsLimitTest(){
        $results = [];
        $qb = new QueryBuilder();
        $db = Database::getSQLConnection(ConfigDataBase::MySQL_1);
        $q  = ['data' => 'id', 'table' => 'zz_qb_limit', 'join' => '', 'where' => 'grp = ?', 'params' => ['a'], 'group' => '', 'having' => ''];
        try {
            $db->exec('DROP TEMPORARY TABLE IF EXISTS zz_qb_limit');
            $db->exec('CREATE TEMPORARY TABLE zz_qb_limit (id INT AUTO_INCREMENT PRIMARY KEY, grp VARCHAR(5))');
            $db->exec("INSERT INTO zz_qb_limit (grp) VALUES ('a'),('a'),('a'),('a'),('a'),('b')");

            $r = $qb->queryNRows($q, $db);
            $this->addCase($results, 'sin_limit_cuenta_todo', ($r['status'] ?? false) === true && $r['data'] === 5, 'esperado 5, real '.json_encode($r));

            $r = $qb->queryNRows($q + ['limit' => 3], $db);
            $this->addCase($results, 'limit_menor_acota', ($r['status'] ?? false) === true && $r['data'] === 3, 'esperado 3, real '.json_encode($r));

            $r = $qb->queryNRows($q + ['limit' => '4'], $db);
            $this->addCase($results, 'limit_string_acota', ($r['status'] ?? false) === true && $r['data'] === 4, 'esperado 4, real '.json_encode($r));

            $r = $qb->queryNRows($q + ['limit' => 60], $db);
            $this->addCase($results, 'limit_mayor_no_deforma', ($r['status'] ?? false) === true && $r['data'] === 5, 'esperado 5, real '.json_encode($r));

            $r = $qb->queryNRows($q + ['order' => 'id DESC', 'limit' => 2], $db);
            $this->addCase($results, 'order_con_limit', ($r['status'] ?? false) === true && $r['data'] === 2, 'esperado 2, real '.json_encode($r));

            $r = $qb->queryNRows($q + ['order' => 'id DESC'], $db);
            $this->addCase($results, 'order_sin_limit_no_altera', ($r['status'] ?? false) === true && $r['data'] === 5, 'esperado 5, real '.json_encode($r));

            $r = $qb->queryNRows($q + ['limit' => 3], $db, true);
            $sql = (string) ($r['data'] ?? '');
            $this->addCase($results, 'sql_incluye_limit', stripos($sql, ' LIMIT 3') !== false && stripos($sql, 'ORDER BY') === false, 'SQL: '.$sql);

            $r = $qb->queryNRows($q, $db, true);
            $this->addCase($results, 'sql_sin_limit', stripos((string) ($r['data'] ?? ''), ' LIMIT ') === false, 'SQL: '.json_encode($r));
        } catch (Throwable $e) {
            $this->addCase($results, 'ejecucion', false, $e->getMessage());
        } finally {
            try { $db->exec('DROP TEMPORARY TABLE IF EXISTS zz_qb_limit'); } catch (Throwable $e) {}
        }
        return $results;
    }

    /**
     * Scripts de la lista negra: permanente por defecto, con caducidad (--datestop UTC) si se pasa duracion.
     */
    public function listaNegraScriptsTest(){
        $results = [];
        $s  = new FunctionsServerShell();
        $ip = '203.0.113.45';

        $perm = $s->comandoBloqueoIP($ip);
        $this->addCase($results, 'permanente_sin_time', strpos($perm, '-m time') === false && strpos($perm, 'iptables -A INPUT -s '.$ip.' -j DROP') !== false, 'script: '.$perm);
        $this->addCase($results, 'permanente_cero', $s->comandoBloqueoIP($ip, 0) === $perm, 'segundos=0 debe ser igual al permanente');

        $antes = time();
        $tmp   = $s->comandoBloqueoIP($ip, 7200);
        $ok    = preg_match('/--datestop (\d{4}-\d\d-\d\dT\d\d:\d\d:\d\d) -j DROP/', $tmp, $m) === 1;
        $this->addCase($results, 'temporal_datestop', $ok && strpos($tmp, '-m time --utc') !== false, 'script: '.$tmp);
        if ($ok) {
            $fin = strtotime($m[1].' UTC');
            $this->addCase($results, 'temporal_vence_en_7200', $fin >= $antes + 7200 - 1 && $fin <= time() + 7200 + 1, 'datestop '.$m[1].' fuera de ahora+7200s');
        }
        $this->addCase($results, 'temporal_falla_cerrado', substr_count($tmp, 'iptables -A INPUT -s '.$ip) === 2, 'debe caer a regla permanente si falla el modulo time');
        $this->addCase($results, 'bloqueo_limpia_previas', strpos($tmp, 'sed \'s/^-A /-D /\'') !== false, 'debe borrar reglas previas de la IP');
        $this->addCase($results, 'bloqueo_persiste', strpos($tmp, 'netfilter-persistent save') !== false, 'debe persistir las reglas');

        $des = $s->comandoDesbloqueoIP($ip);
        $this->addCase($results, 'desbloqueo_borra_todas', strpos($des, 'sed \'s/^-A /-D /\'') !== false && strpos($des, '-A INPUT') === false, 'script: '.$des);

        $inval = $s->tareasServer('no-es-ip', 1, 7200);
        $this->addCase($results, 'ip_invalida_rechazada', ($inval['success'] ?? true) === false, json_encode($inval));
        $firma = (new ReflectionMethod('FunctionsServerSecurity', 'sendIPtoBlackList'))->getParameters();
        $this->addCase($results, 'sendIPtoBlackList_segundos_opcional', count($firma) === 2 && $firma[1]->getName() === 'segundos' && $firma[1]->isOptional() && $firma[1]->getDefaultValue() === 0, 'firma esperada (string $IP, int $segundos = 0)');
        return $results;
    }

    /**
     * Scripts reales de bloqueo/desbloqueo ejecutados con `sh` en un PATH controlado (sin iptables real):
     * sin iptables no hay OK ni stderr; con iptables FALSO (registra argumentos) hay OK y tokens esperados.
     * Seguro: nunca se invoca el iptables del sistema.
     */
    public function listaNegraOkCondicionadoTest(){
        $results = [];
        $s   = new FunctionsServerShell();
        $ip  = '203.0.113.45';
        $base = sys_get_temp_dir().'/cesec_'.bin2hex(random_bytes(4));
        $dirSin = $base.'/sin'; $dirOk = $base.'/ok'; $dirKo = $base.'/ko'; $dirTemp = $base.'/temp';
        $pathPrev = getenv('PATH');
        try {
            foreach ([$dirSin, $dirOk, $dirKo, $dirTemp] as $d) { mkdir($d, 0700, true); }
            // Utilidades reales minimas que usa el script (grep/sed); nunca iptables
            foreach (['grep', 'sed'] as $u) {
                $real = trim((string) shell_exec('command -v '.$u));
                foreach ([$dirSin, $dirOk, $dirKo, $dirTemp] as $d) { symlink($real, $d.'/'.$u); }
            }
            $fake = function (string $dir, string $cuerpo) {
                file_put_contents($dir.'/iptables', "#!/bin/sh\necho \"\$*\" >> ".$dir."/log\n".$cuerpo."\n");
                chmod($dir.'/iptables', 0700);
            };
            $fake($dirOk, 'exit 0');
            $fake($dirKo, 'exit 1');
            $fake($dirTemp, 'case "$*" in *--datestop*) exit 1;; esac; exit 0'); // falla el modulo time, la permanente funciona
            $run = function (string $script, string $dir): array {
                $p = proc_open(['/bin/sh', '-c', $script], [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes, null, ['PATH' => $dir]);
                $out = stream_get_contents($pipes[1]); $err = stream_get_contents($pipes[2]);
                fclose($pipes[1]); fclose($pipes[2]); proc_close($p);
                return [$out, $err];
            };
            $tieneOk = fn(string $o) => preg_match('/^OK$/m', $o) === 1;
            $log = fn(string $d) => is_file($d.'/log') ? (string) file_get_contents($d.'/log') : '';

            // Sin iptables: ni OK ni stderr
            foreach (['permanente' => 0, 'caducidad' => 7200] as $nom => $seg) {
                [$o, $e] = $run($s->comandoBloqueoIP($ip, $seg), $dirSin);
                $this->addCase($results, 'bloqueo_'.$nom.'_sin_iptables_sin_ok', !$tieneOk($o), 'salida: '.$o);
                $this->addCase($results, 'bloqueo_'.$nom.'_sin_iptables_stderr_vacio', $e === '', 'stderr: '.$e);
            }
            [$o, $e] = $run($s->comandoDesbloqueoIP($ip), $dirSin);
            $this->addCase($results, 'desbloqueo_sin_iptables_sin_ok', !$tieneOk($o) && $e === '', 'salida: '.$o.' stderr: '.$e);
            [$o] = $run($s->comandoBloqueoIP($ip), '/nonexistent');
            $this->addCase($results, 'bloqueo_path_inexistente_sin_ok', !$tieneOk($o), 'salida: '.$o);

            // iptables que falla (sin permisos): sin OK
            [$o, $e] = $run($s->comandoBloqueoIP($ip), $dirKo);
            $this->addCase($results, 'bloqueo_iptables_falla_sin_ok', !$tieneOk($o) && $e === '', 'salida: '.$o.' stderr: '.$e);
            [$o] = $run($s->comandoDesbloqueoIP($ip), $dirKo);
            $this->addCase($results, 'desbloqueo_iptables_falla_sin_ok', !$tieneOk($o), 'salida: '.$o);
            @unlink($dirKo.'/log'); [$o] = $run($s->comandoBloqueoIP($ip, 7200), $dirKo);
            $this->addCase($results, 'bloqueo_caducidad_ambas_fallan_sin_ok', !$tieneOk($o) && substr_count($log($dirKo), '-A INPUT') === 2, 'salida: '.$o.' log: '.$log($dirKo));

            // iptables falso que funciona: OK y tokens esperados
            [$o, $e] = $run($s->comandoBloqueoIP($ip), $dirOk);
            $this->addCase($results, 'bloqueo_permanente_con_iptables_ok', $tieneOk($o) && $e === '' && strpos($log($dirOk), '-A INPUT -s '.$ip.' -j DROP') !== false, 'salida: '.$o.' log: '.$log($dirOk));
            @unlink($dirOk.'/log'); [$o] = $run($s->comandoBloqueoIP($ip, 7200), $dirOk);
            $this->addCase($results, 'bloqueo_caducidad_con_iptables_ok', $tieneOk($o) && preg_match('/-A INPUT -s '.preg_quote($ip, '/').' -m time --utc --datestop \d{4}-\d\d-\d\dT\d\d:\d\d:\d\d -j DROP/', $log($dirOk)) === 1, 'salida: '.$o.' log: '.$log($dirOk));
            [$o] = $run($s->comandoBloqueoIP($ip, 7200), $dirTemp);
            $lt = $log($dirTemp);
            $this->addCase($results, 'bloqueo_caducidad_alternativa_cuenta', $tieneOk($o) && strpos($lt, '--datestop') !== false && strpos($lt, '-A INPUT -s '.$ip.' -j DROP') !== false, 'salida: '.$o.' log: '.$lt);
            @unlink($dirOk.'/log'); [$o, $e] = $run($s->comandoDesbloqueoIP($ip), $dirOk);
            $this->addCase($results, 'desbloqueo_con_iptables_ok', $tieneOk($o) && $e === '' && strpos($log($dirOk), '-S INPUT') !== false, 'salida: '.$o.' log: '.$log($dirOk));

            // tareasServer: PATH sin iptables => success false; con iptables falso => success true
            putenv('PATH='.$dirSin);
            $r1 = $s->tareasServer($ip, 1, 7200); $r3 = $s->tareasServer($ip, 3);
            putenv('PATH='.$dirOk);
            $r1ok = $s->tareasServer($ip, 1, 7200); $r3ok = $s->tareasServer($ip, 3);
            putenv($pathPrev === false ? 'PATH' : 'PATH='.$pathPrev);
            $this->addCase($results, 'tareasServer_sin_iptables_false', ($r1['success'] ?? true) === false && ($r3['success'] ?? true) === false && strpos((string)($r1['data'] ?? ''), 'No se recibió confirmación') !== false, json_encode($r1).json_encode($r3));
            $this->addCase($results, 'tareasServer_con_iptables_true', ($r1ok['success'] ?? false) === true && ($r3ok['success'] ?? false) === true, json_encode($r1ok).json_encode($r3ok));
        } catch (Throwable $e) {
            $this->addCase($results, 'ejecucion', false, $e->getMessage());
        } finally {
            putenv($pathPrev === false ? 'PATH' : 'PATH='.$pathPrev);
            foreach ([$dirSin, $dirOk, $dirKo, $dirTemp] as $d) {
                foreach (glob($d.'/*') ?: [] as $f) { @unlink($f); }
                @rmdir($d);
            }
            @rmdir($base);
        }
        return $results;
    }

    /**
     * BruteForceService::check(): el envio a la lista negra va protegido (fallo del firewall no rompe el login).
     * Por fuente: forzar la rama exige datos en BD y `new FunctionsServerSecurity()` no es inyectable.
     */
    public function bruteForceFirewallProtegidoTest(){
        $results = [];
        $src = (string) file_get_contents((new ReflectionClass('BruteForceService'))->getFileName());
        $ok  = preg_match('/try\s*\{\s*\$Server->sendIPtoBlackList\([^;]*\);\s*\}\s*catch\s*\(\\\\Throwable \$e\)\s*\{\s*error_log\(([^;]*)\);\s*\}\s*\/\/[^\n]*\n\s*return true;/', $src, $m) === 1;
        $this->addCase($results, 'check_try_catch_throwable', $ok, 'sendIPtoBlackList debe ir en try/catch (\\Throwable) y check() seguir con return true');
        $this->addCase($results, 'check_log_sin_datos_sensibles', $ok && strpos($m[1], 'get_class($e)') !== false && strpos($m[1], 'getMessage') === false && strpos($m[1], '$IP_Client') === false, 'error_log solo con la clase de la excepcion');
        // Unico llamador de sendIPtoBlackList en admin/ y vendors/ (fuera de testing y del propio wrapper FunctionsServerSecurity): BruteForceService, ya protegido
        $raiz = dirname((new ReflectionClass('BruteForceService'))->getFileName(), 4);
        $uso  = [];
        foreach (['admin', 'vendors'] as $sub) {
        $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($raiz.'/'.$sub, FilesystemIterator::SKIP_DOTS));
        foreach ($it as $f) {
            $r = $f->getPathname();
            if ($f->getExtension() !== 'php' || strpos($r, '/testing/') !== false || strpos($r, '/vendors/fatfree/') !== false || basename($r) === 'FunctionsServerSecurity.php' || strpos($r, '/controller/testeos.php') !== false) { continue; }
            if (preg_match('/->\s*sendIPtoBlackList\s*\(/', (string) file_get_contents($r)) === 1) { $uso[] = basename($r); }
        }
        }
        sort($uso);
        $this->addCase($results, 'unico_llamador_firewall_protegido', $uso === ['BruteForceService.php'], 'llamadores: '.implode(',', $uso));
        return $results;
    }

    /**
     * BruteForceService liga la lista negra a Seguridad_BloqueoMaxSeg y el limit del conteo supera los umbrales.
     */
    public function bruteForceListaNegraPoliticaTest(){
        $results = [];
        $src = (string) file_get_contents((new ReflectionClass('BruteForceService'))->getFileName());
        $this->addCase($results, 'blacklist_usa_maxseg', strpos($src, "sendIPtoBlackList(\$IP_Client, SecurityPolicyService::get('Seguridad_BloqueoMaxSeg'))") !== false, 'check() debe pasar Seguridad_BloqueoMaxSeg a sendIPtoBlackList');
        $this->addCase($results, 'limit_supera_umbrales', strpos($src, "max(60, \$intentos + 1, ConfigAPP::APP[\"checkBruteMaxConections\"] + 1)") !== false, 'el limit del conteo debe superar intentos y checkBruteMaxConections');
        $this->addCase($results, 'default_maxseg_7200', SecurityPolicyService::DEFAULTS['Seguridad_BloqueoMaxSeg']['default'] === 7200, 'default de MaxSeg debe seguir en 7200');
        $max = SecurityPolicyService::get('Seguridad_BloqueoMaxSeg');
        $this->addCase($results, 'maxseg_en_rango', $max >= 10 && $max <= 604800, 'MaxSeg fuera de rango: '.$max);
        return $results;
    }

    /**
     * Purga de reglas caducadas: parser sobre salida simulada de `iptables -S INPUT` y texto del script (sin ejecutar iptables).
     */
    public function purgaCaducadasTest(){
        $results = [];
        $s     = new FunctionsServerShell();
        $ahora = strtotime('2026-12-03 12:00:00 UTC');
        // Fixtures con el formato REAL de `iptables -S INPUT` (1.8.x nf_tables): --utc NO se imprime al listar
        $vieja = '-A INPUT -s 203.0.113.45/32 -m time --datestop 2026-12-03T11:59:59 -j DROP';
        $viva  = '-A INPUT -s 203.0.113.46/32 -m time --datestop 2026-12-03T12:00:01 -j DROP';
        $justa = '-A INPUT -s 203.0.113.47/32 -m time --datestop 2026-12-03T12:00:00 -j DROP';
        $perm  = '-A INPUT -s 203.0.113.48/32 -j DROP';
        $otra  = '-A FORWARD -s 203.0.113.49/32 -m time --datestop 2020-01-01T00:00:00 -j DROP';
        $accep = '-A INPUT -s 203.0.113.50/32 -m time --datestop 2020-01-01T00:00:00 -j ACCEPT';
        $ktz   = '-A INPUT -s 203.0.113.51/32 -m time --datestop 2020-01-01T00:00:00 --kerneltz -j DROP';
        $ltz   = '-A INPUT -s 203.0.113.54/32 -m time --datestop 2020-01-01T00:00:00 --localtz -j DROP';
        $comOk = '-A INPUT -s 203.0.113.55/32 -m comment --comment bloqueo -m time --datestop 2020-01-01T00:00:00 -j DROP';
        $coment = '-A INPUT -s 203.0.113.52/32 -m comment --comment "x; rm -rf /" -m time --datestop 2020-01-01T00:00:00 -j DROP';
        $inyec = '-A INPUT -s 203.0.113.53/32 -m time --datestop 2020-01-01T00:00:00;id -j DROP';
        $conUtc = '-A INPUT -s 203.0.113.56/32 -m time --utc --datestop 2020-01-01T00:00:00 -j DROP';
        $salida = implode("\n", ['-P INPUT ACCEPT', $vieja, $viva, $justa, $perm, $otra, $accep, $ktz, $ltz, $coment, $inyec, '-A INPUT -p tcp --dport 22 -j ACCEPT']);

        $r = $s->parsearReglasCaducadas($salida, $ahora);
        $this->addCase($results, 'parser_solo_la_vencida', count($r) === 1 && $r[0]['regla'] === $vieja && $r[0]['datestop'] === '2026-12-03T11:59:59', 'esperaba 1 regla vencida, obtuvo '.json_encode($r));
        $this->addCase($results, 'parser_args_sin_cadena', ($r[0]['args'] ?? [])[0] === '-s' && !in_array('-A', $r[0]['args'] ?? [], true), 'args debe empezar tras -A INPUT');
        $this->addCase($results, 'parser_no_vencida_ni_limite', $s->parsearReglasCaducadas($viva."\n".$justa, $ahora) === [], 'datestop >= ahora no debe purgarse');
        $this->addCase($results, 'parser_ignora_sin_datestop', $s->parsearReglasCaducadas($perm, $ahora) === [], 'regla permanente intocable');
        $this->addCase($results, 'parser_ignora_otra_cadena', $s->parsearReglasCaducadas($otra, $ahora) === [], 'solo cadena INPUT');
        $this->addCase($results, 'parser_ignora_no_drop', $s->parsearReglasCaducadas($accep, $ahora) === [], 'solo -j DROP');
        $this->addCase($results, 'parser_acepta_formato_real_sin_utc', count($s->parsearReglasCaducadas($vieja, $ahora)) === 1, 'iptables 1.8 no imprime --utc al listar: la regla vencida debe purgarse');
        $this->addCase($results, 'parser_acepta_utc_opcional', count($s->parsearReglasCaducadas($conUtc, $ahora)) === 1, '--utc presente tambien es valido');
        $this->addCase($results, 'parser_descarta_kerneltz_localtz', $s->parsearReglasCaducadas($ktz."\n".$ltz, $ahora) === [], 'con --kerneltz/--localtz la hora no es UTC: no se purga');
        $cm = $s->parsearReglasCaducadas($comOk, $ahora);
        $this->addCase($results, 'parser_comment_simple_se_purga', count($cm) === 1 && in_array('--comment', $cm[0]['args'], true), 'comentario sin espacios es seguro y se conserva en args');
        $this->addCase($results, 'parser_ignora_args_inseguros', $s->parsearReglasCaducadas($coment."\n".$inyec, $ahora) === [], 'comillas/metacaracteres no se purgan');
        $this->addCase($results, 'parser_salida_vacia_o_error', $s->parsearReglasCaducadas('', $ahora) === [] && $s->parsearReglasCaducadas('iptables: Permission denied (you must be root).', $ahora) === [], 'salida vacia o de error');
        $dup = $s->parsearReglasCaducadas($vieja."\n".$vieja, $ahora);
        $this->addCase($results, 'parser_duplicadas_una_por_linea', count($dup) === 2, 'cada linea duplicada se borra una vez');
        $conAhora = $s->parsearReglasCaducadas('-A INPUT -s 203.0.113.60/32 -m time --utc --datestop '.gmdate('Y-m-d\TH:i:s', time() - 5).' -j DROP');
        $this->addCase($results, 'parser_ahora_por_defecto', count($conAhora) === 1, 'sin $ahora usa time()');

        $sc = $s->comandoPurgaCaducadas($salida, $ahora);
        $this->addCase($results, 'script_borra_exacta', substr_count($sc, 'iptables -D INPUT') === 1 && strpos($sc, "'203.0.113.45/32'") !== false && strpos($sc, "'--datestop' '2026-12-03T11:59:59'") !== false, 'script: '.$sc);
        $this->addCase($results, 'script_d_sin_utc_como_listado', strpos($sc, "'--utc'") === false && strpos($sc, "'-m' 'time' '--datestop' '2026-12-03T11:59:59' '-j' 'DROP'") !== false, 'el -D debe usar los tokens como los lista iptables: '.$sc);
        $this->addCase($results, 'script_marca_purgada', strpos($sc, 'echo PURGADA') !== false, 'cada borrado debe marcar PURGADA');
        $this->addCase($results, 'script_no_toca_otras', strpos($sc, '203.0.113.46') === false && strpos($sc, '203.0.113.47') === false && strpos($sc, '203.0.113.48') === false && strpos($sc, 'FORWARD') === false && strpos($sc, '-F') === false && strpos($sc, 'ACCEPT') === false, 'script: '.$sc);
        $this->addCase($results, 'script_persiste', strpos($sc, 'netfilter-persistent save') !== false, 'debe persistir tras borrar');
        $this->addCase($results, 'script_vacio_sin_caducadas', $s->comandoPurgaCaducadas("-P INPUT ACCEPT\n".$viva."\n".$perm, $ahora) === '', 'sin caducadas no hay script ni persistencia');

        // Sin bashismos (shell_exec usa /bin/sh = dash) y script de bloqueo con salida de confirmacion
        $bash = ['&>', '[[', '<<<', 'source ', 'function ', '=('];
        $scripts = ['bloqueo_perm' => $s->comandoBloqueoIP('203.0.113.45'), 'bloqueo_temp' => $s->comandoBloqueoIP('203.0.113.45', 60), 'desbloqueo' => $s->comandoDesbloqueoIP('203.0.113.45'), 'purga' => $sc];
        $hallados = [];
        foreach ($scripts as $nom => $txt) {
            foreach ($bash as $b) {
                if (strpos($txt, $b) !== false) { $hallados[] = $nom.':'.$b; }
            }
        }
        $this->addCase($results, 'scripts_sin_bashismos', $hallados === [], 'bashismos: '.implode(', ', $hallados));
        $this->addCase($results, 'scripts_persistencia_redirige_posix', strpos($sc, 'command -v netfilter-persistent >/dev/null 2>&1') !== false, 'redireccion POSIX >/dev/null 2>&1');
        $this->addCase($results, 'bloqueo_ok_condicionado', preg_match('/if iptables -A INPUT [^\n]*; then[\s\S]*echo OK\s+fi\s*$/', $scripts['bloqueo_perm']) === 1 && preg_match('/if iptables -A INPUT [^\n]*; then[\s\S]*echo OK\s+fi\s*$/', $scripts['bloqueo_temp']) === 1, 'echo OK solo dentro del if de la regla -A');
        $this->addCase($results, 'desbloqueo_ok_condicionado', preg_match('/if iptables -S INPUT >\/dev\/null 2>&1; then[\s\S]*echo OK\s+fi\s*$/', $scripts['desbloqueo']) === 1, 'echo OK solo si iptables -S INPUT responde');
        $this->addCase($results, 'purga_no_emite_ok', strpos($sc, 'echo OK') === false, 'la purga cuenta lineas PURGADA, sin OK');
        $this->addCase($results, 'tareasServer_exige_confirmacion', strpos($fuenteShell = (string) file_get_contents((new ReflectionClass('FunctionsServerShell'))->getFileName()), "preg_match('/^OK\$/m', \$resultado)") !== false, 'tareasServer Type 1/3 debe exigir la linea OK');

        $this->addCase($results, 'wrapper_publico_sin_excepcion', (new ReflectionMethod('FunctionsServerShell', 'purgarReglasCaducadas'))->isPublic(), 'purgarReglasCaducadas debe ser publico');
        $fuente = (string) file_get_contents((new ReflectionClass('FunctionsServerShell'))->getFileName());
        $this->addCase($results, 'wrapper_falla_seguro', strpos($fuente, "strpos(\$salida, '-P INPUT') === false") !== false && strpos($fuente, 'catch (\\Throwable $th)') !== false, 'sin -P INPUT (sin permisos) debe abortar sin tocar; captura Throwable');
        $this->addCase($results, 'wrapper_sin_sudo', preg_match('/[\'"]sudo /', $fuente) !== 1, 'mismo mecanismo que tareasServer: iptables directo');
        return $results;
    }

    /**
     * Cron `sistema/firewallPurgaCron`: metadatos, contrato del runner y delegacion en el core (sin ejecutar Run()).
     */
    public function firewallPurgaCronTest(){
        $results = [];
        $ruta = (new ReflectionClass('FunctionsServerShell'))->getFileName();
        $ruta = dirname($ruta, 4).'/admin/app/modules/sistema/cron/firewallPurgaCron.php';
        $this->addCase($results, 'cron_existe', is_file($ruta), 'falta '.$ruta);
        if (!is_file($ruta)) {
            return $results;
        }
        if (!class_exists('firewallPurgaCron', false)) {
            require_once $ruta;
        }
        $meta = firewallPurgaCron::ListDataCron();
        $this->addCase($results, 'cron_metadatos', trim((string)($meta['Nombre'] ?? '')) !== '' && is_int($meta['Timeout'] ?? null) && $meta['Timeout'] >= 10 && $meta['Timeout'] <= 3600 && preg_match('/^(\S+\s+){4}\S+$/', (string)($meta['Expresion'] ?? '')) === 1, 'metadatos invalidos');
        $rm = new ReflectionMethod('firewallPurgaCron', 'Run');
        $this->addCase($results, 'cron_Run_contrato', $rm->isPublic() && !$rm->isStatic() && (string)$rm->getReturnType() === 'array', 'Run publico no estatico con retorno array');
        $fuente = (string) file_get_contents($ruta);
        $this->addCase($results, 'cron_delega_en_core', strpos($fuente, 'purgarReglasCaducadas()') !== false && strpos($fuente, 'catch (\\Throwable') !== false, 'debe delegar en FunctionsServerShell y capturar Throwable');
        $this->addCase($results, 'cron_fallo_omitido_400', strpos($fuente, "'code' => 400") !== false, 'sin permisos termina como Omitido (400), no como Error');
        $this->addCase($results, 'cron_sin_http_ni_sesion', !preg_match('/Response::|\bexit\b|getUserData|\$_POST|\$_SESSION/', preg_replace('#/\*.*?\*/#s', '', $fuente)), 'sin Response/exit/sesion');
        return $results;
    }

    /*******************************************************************/
    // Helpers
    /*******************************************************************/
    private function addCase(array &$results, string $caso, bool $ok, string $razon = ''){
        $results[$caso] = $ok ? 'OK' : 'FALLO: '.$razon;
    }

}
