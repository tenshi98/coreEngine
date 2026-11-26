<?php
/*******************************************************************************************************************/
/*                                              Se define la clase                                                 */
/*******************************************************************************************************************/
/**
 * Class maquinasListadoTesting
 *
 * Pruebas del modulo `maquinas` - controlador `maquinasListado`.
 *
 * Alcance: pruebas NO destructivas. `Insert/Update/Delete/delFiles` terminan en
 * `Response::*()` (exit) y escriben en BD: se verifican por fuente y reflexion.
 * Cubre el cableado de la ubicacion (Latitud/Longitud, GeoComuna, checkCoordenadas).
 *
 * @see skills/testing/SKILL.md
 */
class maquinasListadoTesting extends ControllerBase {

    /*******************************************************************/
    // Variables
    /*******************************************************************/
    private const CONTROLADOR = 'maquinasListado';
    private const RUTA_WEB    = 'administracion/maquinas/listado';

    /*******************************************************************/
    // Constructor
    /*******************************************************************/
    public function __construct(){
        $DB_conn_1     = Database::getSQLConnection(ConfigDataBase::MySQL_1);
        $queryBuilder  = new QueryBuilder();
        $checkData     = new CheckData();
        parent::__construct($DB_conn_1, $queryBuilder, $checkData);
    }

    /******************************************************************************/
    /*                             HELPERS INTERNOS                               */
    /******************************************************************************/
    private function addCase(array &$results, string $caso, bool $ok, string $razon = ''){
        $results[$caso] = $ok ? 'OK' : 'FALLO: '.$razon;
    }

    private function rutaModulo(string $sub = ''): string{
        return rtrim(__DIR__.'/'.$sub, '/');
    }

    private function codigoFuente(string $ruta): string{
        return is_file($ruta) ? (string)file_get_contents($ruta) : '';
    }

    private function fuenteControlador(): string{
        return $this->codigoFuente($this->rutaModulo('../controller/'.self::CONTROLADOR.'.php'));
    }

    private function fuenteInstalador(): string{
        return $this->codigoFuente($this->rutaModulo('../installer/maquinasInstaller.php'));
    }

    private function fuenteVista(string $sufijo): string{
        return $this->codigoFuente($this->rutaModulo('../views/'.self::CONTROLADOR.$sufijo.'.php'));
    }

    /* Cuerpo de un metodo (desde su firma hasta el siguiente metodo de la clase) */
    private function cuerpoMetodo(string $codigo, string $metodo): string{
        if (!preg_match('/function\s+'.preg_quote($metodo, '/').'\s*\(/', $codigo, $m, PREG_OFFSET_CAPTURE)) {
            return '';
        }
        $resto = substr($codigo, $m[0][1] + 1);
        $fin   = preg_match('/\n    (?:public|private|protected)\s+function\s/', $resto, $f, PREG_OFFSET_CAPTURE) ? $f[0][1] : strlen($resto);
        return substr($resto, 0, $fin);
    }

    private function invocarCheckCoordenadas(array $post){
        $reflector = new ReflectionMethod(self::CONTROLADOR, 'checkCoordenadas');
        $reflector->setAccessible(true);
        $instancia = (new ReflectionClass(self::CONTROLADOR))->newInstanceWithoutConstructor();
        return $reflector->invoke($instancia, $post);
    }

    /******************************************************************************/
    /*                       UBICACION DE LA MAQUINA                              */
    /******************************************************************************/
    public function ubicacionMaquinaTest(){
        $results = [];

        $ctrl  = $this->fuenteControlador();
        $inst  = $this->fuenteInstalador();
        $vRes  = $this->fuenteVista('-Resumen');
        $vResU = $this->fuenteVista('-Resumen-Update');

        $this->addCase($results, 'fuentes_legibles', $ctrl !== '' && $inst !== '' && $vRes !== '' && $vResU !== '',
            'no se pudo leer controlador, instalador o vistas Resumen/Resumen-Update');

        /*********** Instalador ***********/
        $optim = $this->cuerpoMetodo($inst, 'optimizeTables');
        $this->addCase($results, 'installer_optimize_latitud',
            (bool)preg_match('/ALTER TABLE maquinas_listado\s[^\']*ADD COLUMN IF NOT EXISTS Latitud\b/i', $optim),
            'optimizeTables no anade Latitud a maquinas_listado con ADD COLUMN IF NOT EXISTS');
        $this->addCase($results, 'installer_optimize_longitud',
            (bool)preg_match('/ALTER TABLE maquinas_listado\s[^\']*ADD COLUMN IF NOT EXISTS Longitud\b/i', $optim),
            'optimizeTables no anade Longitud a maquinas_listado con ADD COLUMN IF NOT EXISTS');
        $this->addCase($results, 'installer_create_latitud_longitud',
            (bool)preg_match('/`Latitud`\s+double/i', $inst) && (bool)preg_match('/`Longitud`\s+double/i', $inst),
            'el CREATE de maquinas_listado no define Latitud/Longitud double');

        /*********** Controlador: Resumen / ResumenUpdate ***********/
        $this->addCase($results, 'resumen_define_geocomuna',
            str_contains($this->cuerpoMetodo($ctrl, 'Resumen'), 'GeoComuna'),
            'Resumen() no define GeoComuna');
        $this->addCase($results, 'resumen_update_define_geocomuna',
            str_contains($this->cuerpoMetodo($ctrl, 'ResumenUpdate'), 'GeoComuna'),
            'ResumenUpdate() no define GeoComuna');
        $this->addCase($results, 'controlador_sin_getGeocodeDataInverso',
            !str_contains($ctrl, 'getGeocodeDataInverso'),
            'el controlador llama a getGeocodeDataInverso (geocodificacion externa); debe usar comunaPorCoordenadas');

        /*********** Controlador: Insert / Update / dataCheck ***********/
        $update = $this->cuerpoMetodo($ctrl, 'Update');
        $insert = $this->cuerpoMetodo($ctrl, 'Insert');
        $this->addCase($results, 'update_llama_checkCoordenadas',
            str_contains($update, 'checkCoordenadas('),
            'Update() no llama a checkCoordenadas()');
        $this->addCase($results, 'update_incluye_latitud_longitud',
            str_contains($update, 'Latitud') && str_contains($update, 'Longitud'),
            'Update() no incluye Latitud/Longitud en sus campos');
        $this->addCase($results, 'insert_sin_latitud',
            $insert !== '' && !str_contains($insert, 'Latitud') && !str_contains($insert, 'Longitud'),
            'Insert() menciona Latitud/Longitud (la ubicacion se edita solo desde Resumen)');
        $dc = $this->cuerpoMetodo($ctrl, 'dataCheck');
        $this->addCase($results, 'dataCheck_validar_numero_coordenadas',
            (bool)preg_match("/'ValidarNumero'\s*=>\s*'[^']*Latitud,Longitud/", $dc),
            "dataCheck() no incluye Latitud,Longitud en 'ValidarNumero'");

        /*********** Vistas ***********/
        $this->addCase($results, 'vista_resumen_dragabbleFormItems',
            str_contains($vRes, 'dragabbleFormItems') && str_contains($vRes, 'Edit_Latitud,Edit_Longitud'),
            "Resumen no usa dragabbleFormItems => 'Edit_Latitud,Edit_Longitud'");
        $this->addCase($results, 'vista_resumen_inputs_edit',
            str_contains($vRes, "'Id' => 'Edit_Latitud'") && str_contains($vRes, "'Id' => 'Edit_Longitud'"),
            'Resumen no declara los inputs Edit_Latitud/Edit_Longitud');
        // GeoComuna se pinta en Resumen-Update, que Resumen incluye (no se usa en Resumen directamente)
        $this->addCase($results, 'vista_resumen_incluye_resumen_update',
            str_contains($vRes, "maquinasListado-Resumen-Update.php"), 'Resumen no incluye la vista Resumen-Update (donde se pinta GeoComuna)');
        $this->addCase($results, 'vista_resumen_update_usa_geocomuna',
            str_contains($vResU, 'GeoComuna'), 'Resumen-Update no usa GeoComuna');

        /*********** checkCoordenadas (logica pura, 4 casos) ***********/
        $existe = class_exists(self::CONTROLADOR) && method_exists(self::CONTROLADOR, 'checkCoordenadas')
            && class_exists('FunctionsLocation');
        $this->addCase($results, 'checkCoordenadas_disponible', $existe,
            'no existe '.self::CONTROLADOR.'::checkCoordenadas() o FunctionsLocation');
        if ($existe) {
            $casos = [
                'checkCoordenadas_ambas_vacias_valido'  => [['Latitud' => '', 'Longitud' => ''], true],
                'checkCoordenadas_una_sola_error'       => [['Latitud' => '-33.45', 'Longitud' => ''], false],
                'checkCoordenadas_fuera_de_rango_error' => [['Latitud' => '95', 'Longitud' => '-70.66'], false],
                'checkCoordenadas_validas_ok'           => [['Latitud' => '-33.45', 'Longitud' => '-70.66'], true],
            ];
            foreach ($casos as $nombre => [$post, $esperaNull]) {
                $real = $this->invocarCheckCoordenadas($post);
                $this->addCase($results, $nombre, $esperaNull ? $real === null : (is_string($real) && $real !== ''),
                    'esperado '.($esperaNull ? 'null' : 'mensaje de error').', obtenido '.var_export($real, true));
            }
        }

        return $results;
    }
}
