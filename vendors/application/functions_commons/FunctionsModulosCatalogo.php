<?php
/*******************************************************************************************************************/
/*                                              Se define la clase                                                 */
/*******************************************************************************************************************/
/**
 * Descubrimiento de modulos instalables y de sus tablas, a partir de los installers.
 *
 * Logica comun del modulo tokens_listado (matriz de permisos del token) y del servidor MCP (catalogo).
 * Sin estado, sin BD, sin dependencias del MCP ni de constantes del MCP: la ruta de modulos se recibe por parametro.
 * Los installers se instancian sin ejecutar su constructor (no abren conexion MySQL).
 *
 * @package vendors/application/functions_commons
 */
class FunctionsModulosCatalogo {

    /*******************************************************************/
    // Metodos
    /*******************************************************************/
    /**
     * Modulos con installer valido (clase con listTables), sin los excluidos.
     *
     * @param string   $modulesPath Carpeta de modulos, con barra final
     * @param string[] $excluidos   Carpetas de modulo a ignorar
     * @return array<string,string> [modulo => claseInstaller]
     */
    public static function scanModules(string $modulesPath, array $excluidos = []): array {
        $modulos = [];
        $files   = glob($modulesPath . '*/installer/*Installer.php') ?: [];
        foreach ($files as $file) {
            $modulo = basename(dirname(dirname($file)));
            if (in_array($modulo, $excluidos, true)) {
                continue;
            }
            $clase = basename($file, '.php');
            if (class_exists($clase) && method_exists($clase, 'listTables')) {
                $modulos[$modulo] = $clase;
            }
        }
        return $modulos;
    }

    /**
     * Controladores de un modulo (basenames de controller/*.php).
     *
     * @param string $modulesPath Carpeta de modulos, con barra final
     * @param string $modulo      Carpeta del modulo
     * @return string[]
     */
    public static function listControllers(string $modulesPath, string $modulo): array {
        $files = glob($modulesPath . $modulo . '/controller/*.php') ?: [];
        return array_map(static fn(string $f): string => basename($f, '.php'), $files);
    }

    /**
     * Instancia el installer sin ejecutar su constructor.
     *
     * @param string $clase Clase del installer
     * @return object
     */
    public static function readInstaller(string $clase): object {
        return (new ReflectionClass($clase))->newInstanceWithoutConstructor();
    }

    /**
     * Columnas y tipos de un DDL de listTables().
     *
     * @param string $ddl Valor de 'data' de una entrada de listTables()
     * @return array<int,array{nombre:string,tipo:string}>
     */
    public static function parseColumns(string $ddl): array {
        $columnas = [];
        if (preg_match_all('/`([A-Za-z0-9_]+)`\s+([a-z]+)/', $ddl, $m, PREG_SET_ORDER) > 0) {
            foreach ($m as $c) {
                $columnas[] = ['nombre' => $c[1], 'tipo' => $c[2]];
            }
        }
        return $columnas;
    }

    /**
     * Columnas citadas en los INDEX / UNIQUE INDEX de optimizeTables().
     *
     * @param object $installer Installer (sin constructor)
     * @return array<string,string[]> [tabla => columnas]; [] si no hay optimizeTables()
     */
    public static function indexedColumns(object $installer): array {
        if (!method_exists($installer, 'optimizeTables')) {
            return [];
        }
        $out = [];
        foreach ((array) $installer->optimizeTables() as $sql) {
            if (!is_string($sql) || preg_match('/ALTER TABLE (\w+)/i', $sql, $t) !== 1) {
                continue;
            }
            if (preg_match_all('/(?:UNIQUE )?INDEX IF NOT EXISTS \w+ \(([^)]+)\)/i', $sql, $idx) > 0) {
                foreach ($idx[1] as $lista) {
                    foreach (explode(',', $lista) as $col) {
                        $col = trim($col);
                        if ($col !== '' && !in_array($col, $out[$t[1]] ?? [], true)) {
                            $out[$t[1]][] = $col;
                        }
                    }
                }
            }
        }
        return $out;
    }

    /**
     * Tablas del installer con sus columnas (sin permisos ni filtros).
     *
     * @param object $installer Installer (sin constructor)
     * @return array<int,array> Entradas con tabla, pk, descripcion y columnas (con indexada)
     */
    public static function readTables(object $installer): array {
        $indexadas = self::indexedColumns($installer);
        $tablas    = [];
        foreach ((array) $installer->listTables() as $def) {
            if (!is_array($def) || !isset($def['table'], $def['data'], $def['primaryKey'])) {
                continue;
            }
            $columnas = [];
            foreach (self::parseColumns((string) $def['data']) as $c) {
                $columnas[] = [
                    'nombre'      => $c['nombre'],
                    'tipo'        => $c['tipo'],
                    'descripcion' => '',
                    'indexada'    => $c['nombre'] === $def['primaryKey'] || in_array($c['nombre'], $indexadas[$def['table']] ?? [], true),
                ];
            }
            $tablas[] = [
                'tabla'       => (string) $def['table'],
                'pk'          => (string) $def['primaryKey'],
                'descripcion' => '',
                'columnas'    => $columnas,
            ];
        }
        return $tablas;
    }
}
