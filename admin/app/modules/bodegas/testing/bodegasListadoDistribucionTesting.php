<?php
/*******************************************************************************************************************/
/*                                              Se define la clase                                                 */
/*******************************************************************************************************************/
/**
 * Class bodegasListadoDistribucionTesting
 *
 * Pruebas del modulo `bodegas` - controlador `bodegasListadoDistribucion`.
 *
 * Convenciones del sistema de testeos:
 *  - Toda prueba es un metodo publico que termina en "Test" (las descubre automaticamente
 *    `sistemaTesteos::discoverTests()`).
 *  - Cada metodo devuelve un arreglo [caso => 'OK'|'FALLO: razon'].
 *  - Si el metodo declara parametros, el runner le inyecta la instancia de F3.
 *
 * Nota de diseno: el controlador abre `Base_transactionBegin()` y revierte con
 * `Base_transactionRollback()` + `Response::error()` ante cada fallo, confirmando con `Base_transactionCommit()`
 * antes de `Response::success()`. No se invocan las rutas de escritura (terminan en `exit`).
 *
 * @see skills/testing/SKILL.md
 */
class bodegasListadoDistribucionTesting extends ControllerBase {

    private const CONTROLADOR          = 'bodegasListadoDistribucion';
    private const CONTROLADOR_PERMISOS = 'bodegasListado';
    private const RUTA_WEB             = 'administracion/bodegas/listado/distribucion';
    private const VISTA_BASE           = 'bodegasListadoDistribucion';
    private const VISTAS               = ['Estructura', 'Mapa', 'Visual', 'Posicion', 'Posiciones'];

    public function __construct(){
        $DB_conn_1     = Database::getSQLConnection(ConfigDataBase::MySQL_1);
        $queryBuilder  = new QueryBuilder();
        $checkData     = new CheckData();
        parent::__construct($DB_conn_1, $queryBuilder, $checkData);
    }

    private function addCase(array &$results, string $caso, bool $ok, string $razon = ''){
        $results[$caso] = $ok ? 'OK' : 'FALLO: '.$razon;
    }

    private function rutaModulo(string $sub = ''): string{
        return rtrim(__DIR__.'/'.$sub, '/');
    }

    private function codigoFuente(string $ruta): string{
        return is_file($ruta) ? file_get_contents($ruta) : '';
    }

    private function fuenteControlador(): string{
        return $this->codigoFuente($this->rutaModulo('../controller/'.self::CONTROLADOR.'.php'));
    }

    private function cuerpoMetodo(string $metodo): string{
        $fuente = $this->fuenteControlador();
        $ini = strpos($fuente, 'public function '.$metodo.'(');
        if ($ini === false) {
            return '';
        }
        $braces = 0;
        $inString = false;
        $stringChar = '';
        $len = strlen($fuente);
        for ($i = $ini; $i < $len; $i++) {
            $c = $fuente[$i];
            if (!$inString) {
                if ($c === '"' || $c === "'") {
                    $inString = true;
                    $stringChar = $c;
                } elseif ($c === '{') {
                    $braces++;
                } elseif ($c === '}') {
                    $braces--;
                    if ($braces === 0) {
                        return substr($fuente, $ini, $i - $ini + 1);
                    }
                }
            } else {
                if ($c === $stringChar && ($i === 0 || $fuente[$i-1] !== '\\')) {
                    $inString = false;
                }
            }
        }
        return '';
    }

    // Helper que verifica la firma de un metodo del controlador (reflexion, no regex sobre fuente)
    private function firmaMetodo(array &$results, string $metodo, int $minParam, int $maxParam){
        $existe = method_exists(self::CONTROLADOR, $metodo);
        $this->addCase($results, 'metodo_'.$metodo, $existe, 'no existe '.self::CONTROLADOR.'::'.$metodo.'()');
        if (!$existe) {
            return;
        }
        $reflector = new ReflectionMethod(self::CONTROLADOR, $metodo);
        $this->addCase($results, 'metodo_'.$metodo.'_publico', $reflector->isPublic(),
            $metodo.'() no es publico');
        $n = $reflector->getNumberOfParameters();
        $this->addCase($results, 'metodo_'.$metodo.'_parametros', $n >= $minParam && $n <= $maxParam,
            $metodo.'() declara '.$n.' parametros (esperado entre '.$minParam.' y '.$maxParam.')');
    }

    /******************************************************************************/
    /*                      CONTROLADOR: FIRMAS Y VISTAS                          */
    /******************************************************************************/
    /**
     * Verifica por reflexion las 5 vistas de lectura (`$f3, $params`) y la escritura
     * `PosicionUpdate($f3)`. El controlador no tiene Insert/Update/Delete: solo cambia el
     * estado de una posicion.
     *
     * @return array Resultado por caso
     */
    public function firmaMetodosTest(){
        $results = [];
        foreach (self::VISTAS as $metodo) {
            $this->firmaMetodo($results, $metodo, 2, 2);
        }
        $this->firmaMetodo($results, 'PosicionUpdate', 1, 1);
        foreach (['Insert', 'Update', 'Delete'] as $metodo) {
            $this->addCase($results, 'sin_'.$metodo, !method_exists(self::CONTROLADOR, $metodo),
                'la distribucion no gestiona altas/ediciones/bajas propias: no debe existir '.$metodo.'()');
        }
        return $results;
    }

    /******************************************************************************/
    /*                    CONTROLADOR: TRANSACCION DE ESCRITURA                   */
    /******************************************************************************/
    /**
     * Verifica `PosicionUpdate` SIN ejecutarla: verbo POST, transaccion completa, rollback
     * explicito seguido de `Response::error()` en cada fallo y commit antes de `Response::success()`.
     *
     * @return array Resultado por caso
     */
    public function contratoMetodosTest(){
        $results = [];
        $cuerpo  = $this->cuerpoMetodo('PosicionUpdate');
        $this->addCase($results, 'transaccion_PosicionUpdate_existe', $cuerpo !== '',
            'PosicionUpdate() no encontrado en el controlador');
        if ($cuerpo === '') {
            return $results;
        }
        $this->addCase($results, 'transaccion_PosicionUpdate_verbo',
            str_contains($cuerpo, "REQUEST_METHOD'] !== 'POST'") && str_contains($cuerpo, "Response::error('Error en el Request Method', 405)"),
            'PosicionUpdate(): no valida el verbo POST con respuesta 405');
        $this->addCase($results, 'transaccion_PosicionUpdate_begin',
            substr_count($cuerpo, 'Base_transactionBegin()') === 1,
            'PosicionUpdate(): no abre transaccion (Base_transactionBegin)');
        $this->addCase($results, 'transaccion_PosicionUpdate_commit',
            substr_count($cuerpo, 'Base_transactionCommit()') === 1,
            'PosicionUpdate(): no confirma la transaccion (Base_transactionCommit)');
        $nRollback     = substr_count($cuerpo, 'Base_transactionRollback()');
        $nConRespuesta = preg_match_all("/Base_transactionRollback\(\);(?:(?!Base_transactionRollback)[\s\S])*?Response::error\(/", $cuerpo);
        $this->addCase($results, 'transaccion_PosicionUpdate_rollback', $nRollback === 2,
            'PosicionUpdate(): se esperaban 2 Base_transactionRollback() (Base_update y commit) y hay '.$nRollback);
        $this->addCase($results, 'transaccion_PosicionUpdate_rollback_antes_error',
            $nRollback > 0 && $nConRespuesta === $nRollback
            && substr_count($cuerpo, "Response::error('Error al operar con la Base de Datos', 500, ") === 2,
            'PosicionUpdate(): cada Base_transactionRollback() debe ir seguido de Response::error() y responder 500 ante el fallo de la Base (rollback: '.$nRollback.', con respuesta: '.$nConRespuesta.')');
        $this->addCase($results, 'transaccion_PosicionUpdate_commit_antes_exito',
            strpos($cuerpo, 'Base_transactionCommit()') !== false &&
            strpos($cuerpo, 'Response::success(') !== false &&
            strpos($cuerpo, 'Base_transactionCommit()') < strpos($cuerpo, 'Response::success('),
            'PosicionUpdate(): el commit debe ocurrir antes de Response::success()');
        $this->addCase($results, 'transaccion_PosicionUpdate_tabla',
            str_contains($cuerpo, "'table'     => 'bodegas_posiciones'") && str_contains($cuerpo, "'where'     => 'idPosicion'"),
            'PosicionUpdate(): debe actualizar bodegas_posiciones delimitando por idPosicion');
        return $results;
    }

    /******************************************************************************/
    /*                       PERMISOS, VISTAS E INSTALADOR                        */
    /******************************************************************************/
    /**
     * Verifica que el controlador comparta la raiz de permisos `bodegasListado`, que existan
     * las 5 vistas propias, que cada metodo de vista las instancie y que el instalador publique
     * las 6 rutas y desinstale el controlador.
     *
     * @return array Resultado por caso
     */
    public function permisosYEstructuraTest(){
        $results = [];
        $codigo  = $this->fuenteControlador();
        $this->addCase($results, 'controller_nombre',
            str_contains($codigo, "\$this->controllerName = '".self::CONTROLADOR_PERMISOS."';"),
            'el controlador debe compartir la raiz de permisos bodegasListado');
        $this->addCase($results, 'view_name_propio', str_contains($codigo, "\$this->viewName       = 'bodegasListadoDistribucion';"),
            'el controlador debe publicar las vistas con el prefijo bodegasListadoDistribucion');
        foreach (self::VISTAS as $vista) {
            $this->addCase($results, 'vista_base_existe_'.$vista, is_file($this->rutaModulo('../views/'.self::VISTA_BASE.'-'.$vista.'.php')),
                'no existe la vista '.self::VISTA_BASE.'-'.$vista.'.php');
            $this->addCase($results, 'vista_instanciada_'.$vista,
                str_contains($codigo, "\$this->viewName.'-".$vista.".php'"),
                $vista.'() no instancia la vista '.self::VISTA_BASE.'-'.$vista);
        }
        $this->addCase($results, 'vistas_modal', substr_count($codigo, 'showVista(2,') === 5,
            'se esperaban 5 showVista(2,) (una por cada vista de lectura)');

        /*====================================*/
        // Instalador: rutas y desinstalacion
        /*====================================*/
        $instalador = $this->codigoFuente($this->rutaModulo('../installer/bodegasInstaller.php'));
        $this->addCase($results, 'instalador_rutas',
            substr_count($instalador, "'Controller' => 'bodegasListadoDistribucion'") === 6
            && str_contains($instalador, "'RutaController' => 'bodegasListadoDistribucion->PosicionUpdate'"),
            'el instalador debe publicar 6 rutas de bodegasListadoDistribucion (5 vistas y PosicionUpdate)');
        $this->addCase($results, 'instalador_desinstala',
            str_contains($instalador, "\$RutaController .= ',bodegasListadoDistribucion';"),
            'RutaController() no lista bodegasListadoDistribucion y dejaria rutas huerfanas al desinstalar');
        return $results;
    }
}
