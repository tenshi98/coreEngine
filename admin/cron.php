<?php
/**
 * Entrada CLI del runner de crons de coreEngine.
 *
 * Se invoca cada minuto desde el crontab del sistema (`php admin/cron.php`). Solo CLI: por web responde 404 sin
 * ejecutar nada. Arranque propio (subconjunto de admin/public/index.php, patron admin/MCP/bootstrap.php): configuracion,
 * manejo de errores y F3 con AUTOLOAD absoluto; sin sesion, CSRF, rutas ni $f3->run().
 * Codigo de salida: 0 si la tanda termino (aunque algun job fallara, ya registrado), 1 si fallo el propio runner.
 *
 * Modo hijo: `php admin/cron.php --job=<idEjecucion>` ejecuta UN job ya reclamado por el padre (el unico argumento
 * aceptado, entero positivo; nunca ruta ni clase: el hijo relee la ruta guardada en BD y la valida con realpath).
 * Lo lanza el propio runner con proc_open para poder cortar el job por tiempo de reloj.
 *
 * @see projects/gestion-cron/specs/technical.md §6.1
 * @see projects/gestion-cron/specs/security.md §2
 */

// Guarda CLI: por web no se ejecuta ni se emite salida
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

ini_set('display_errors', '0');
ini_set('html_errors', '0');
error_reporting(E_ALL);

/**********************************************************************************************************************************/
/*                                                       Configuraciones                                                          */
/**********************************************************************************************************************************/
$cronAdmin = __DIR__;                // .../admin
$cronRoot  = dirname($cronAdmin);    // raiz del proyecto (vendors/, admin/)

require_once $cronAdmin . '/app/config/ConfigAPP.php';
require_once $cronAdmin . '/app/config/ConfigDataBase.php';

/**********************************************************************************************************************************/
/*                                                          Seguridad                                                             */
/**********************************************************************************************************************************/
require_once $cronRoot . '/vendors/application/security/ErrorHandler.php';
ErrorHandler::register();

/**********************************************************************************************************************************/
/*                                                       Include classes                                                          */
/**********************************************************************************************************************************/
$Autoload  = $cronRoot . '/vendors/application/controller/;';
$Autoload .= $cronRoot . '/vendors/application/models/;';
$Autoload .= $cronRoot . '/vendors/application/utils/;';
$Autoload .= $cronRoot . '/vendors/application/functions/;';
$Autoload .= $cronRoot . '/vendors/application/functions_commons/;';
$Autoload .= $cronAdmin . '/app/helpers/;';
$cronModules = $cronAdmin . '/app/modules/';
foreach (array_diff(scandir($cronModules), ['.', '..', '.htaccess']) as $cronModule) {
    $Autoload .= $cronModules . $cronModule . '/controller/;'; // Controladores del modulo (cronRunner)
    $Autoload .= $cronModules . $cronModule . '/installer/;';  // Instalador del modulo
    $Autoload .= $cronModules . $cronModule . '/functions/;';  // Funciones internas del modulo
    $Autoload .= $cronModules . $cronModule . '/cron/;';       // Crons del modulo (clases *Cron)
}

/**********************************************************************************************************************************/
/*                                                             Sistema                                                            */
/**********************************************************************************************************************************/
// Los argumentos se capturan ANTES de cargar F3: en CLI, base.php anade un argumento '/' a $_SERVER['argv'] cuando no hay ninguno
$cronArgs = array_slice((array)($_SERVER['argv'] ?? []), 1);
$f3 = require_once $cronRoot . '/vendors/fatfree/base.php';
$f3->set('AUTOLOAD', $Autoload);
$f3->set('QUIET', true);
$f3->set('DEBUG', 0);
date_default_timezone_set('America/Santiago');
unset($cronAdmin, $cronRoot, $cronModules, $cronModule);

/**********************************************************************************************************************************/
/*                                                            Despacho                                                            */
/**********************************************************************************************************************************/
try {
    if ($cronArgs === []) {
        exit((new cronRunner())->tick());
    }
    // Unico argumento valido: --job=<entero positivo>; cualquier otro -> error sin ejecutar nada
    if (count($cronArgs) === 1 && preg_match('/^--job=([1-9][0-9]{0,17})$/', (string)$cronArgs[0], $cronM) === 1) {
        exit((new cronRunner())->ejecutarHijo((int)$cronM[1]));
    }
    error_log('cron.php: argumentos no validos');
    exit(1);
} catch (Throwable $e) {
    error_log('cron.php: ' . $e->getMessage());
    exit(1);
}
