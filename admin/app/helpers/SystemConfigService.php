<?php
/*******************************************************************************************************************/
/*                                              Se define la clase                                                 */
/*******************************************************************************************************************/
/**
 * Empaqueta / desempaqueta las opciones de configuracion de la plataforma que se guardan
 * en `core_sistemas.Config_Opciones` (un unico JSON plano: {"<nombre de la opcion>": valor}).
 *
 * Reemplaza a las columnas sueltas (Config_API_GoogleMaps, KanbanTareasUsoTareas, Config_IA_*, etc.)
 * para que agregar o quitar una opcion no obligue a modificar la Base de Datos: basta con
 * declararla en self::KEYS.
 *
 * Las claves del JSON usan el nombre historico de la columna, tal como esta en el DDL
 * (por ejemplo `Config_IA_apiKey`). Los formularios y las consultas de administracion usan
 * `Config_IA_ApiKey`, `Config_IA_Model` y `Config_IA_Base_URL` (MariaDB no distingue
 * mayusculas en columnas, un JSON si): self::ALIASES las resuelve.
 *
 * `Config_Principal_Widgets` NO forma parte de este JSON: sigue siendo una columna propia
 * gestionada por WidgetsOrderService.
 *
 * Es estatica; solo `prepareAsistenteIA` consulta la BD (lectura del catalogo de modelos) y unicamente con
 * `AsistenteIA_Modo` 2 o 3.
 *
 * Uso tipico:
 *  - Lectura:   $row = SystemConfigService::flatten($row);            // las opciones quedan como claves planas
 *  - Escritura: $_POST['Config_Opciones'] = SystemConfigService::pack($_POST, $rowActual['Config_Opciones'] ?? null);
 */
class SystemConfigService {

    /*******************************************************************/
    // Nombre de la columna que contiene el JSON
    /*******************************************************************/
    const COLUMN = 'Config_Opciones';

    /*******************************************************************/
    // Opciones soportadas: clave => [tipo, valor por defecto]
    // Tipos: 'int' (1 = No, 2 = Si, o un ID de catalogo) | 'string'
    // El valor por defecto se usa solo cuando la clave no existe en el JSON ni en la fila.
    /*******************************************************************/
    const KEYS = [
        'Config_API_GoogleMaps'         => ['string', ''],
        'Config_WhatsappToken'          => ['string', ''],
        'Config_WhatsappInstanceId'     => ['string', ''],
        'KanbanTareasUsoTareas'         => ['int', 1],
        'KanbanTareasAdminTabIndepend'  => ['int', 1],
        'entidadesListadoVerCargas'     => ['int', 1],
        'entidadesListadoVerContactos'  => ['int', 1],
        'entidadesListadoVerDocumentos' => ['int', 1],
        'productosListadoVerDocumentos' => ['int', 1],
        'serviciosListadoVerDocumentos' => ['int', 1],
        'entidadesListadoUsoPassword'   => ['int', 1],
        'gestionDocumentosUsoBodega'    => ['int', 1],
        'entidadesListadoUsoPlanes'     => ['int', 1],
        'entidadesListadoUsoUsuarios'   => ['int', 1],
        'maquinasListadoVerDocumentos'  => ['int', 1],
        'maquinasListadoComponentes'    => ['int', 1],
        'maquinasListadoTelemetria'     => ['int', 1],
        'maquinasListadoBackups'        => ['int', 1],
        'sistemaModalSubtitle'          => ['int', 1],
        'sistemaModalCloseBTN'          => ['int', 1],
        'entidadesListadoUsoMaquinas'   => ['int', 1],
        'maquinasListadoNotificaciones' => ['int', 1],
        'sistemaUsoWhatsapp'            => ['int', 1],
        'Config_motorEmail'             => ['int', 1],
        'Config_motorMap'               => ['int', 1],
        'Config_Principal_Meteo'        => ['int', 1],
        'Config_Principal_Radio'        => ['int', 1],
        'Config_Principal_Feed'         => ['int', 1],
        'Config_Principal_FeedURL'      => ['string', ''],
        'Config_IA_Provider'            => ['int', null],
        'Config_IA_apiKey'              => ['string', ''],
        'Config_IA_model'               => ['string', ''],
        'Config_IA_base_url'            => ['string', ''],
        'Config_IA_Name'                => ['string', ''],
        'Config_IA_Tone'                => ['string', ''],
        'Config_IA_Uso'                 => ['int', 1],
        'Config_IA_UsoCache'            => ['int', null],
        'AsistenteIA_Uso'               => ['int', 1],
        'AsistenteIA_Provider'          => ['string', 'chat_completions'],
        'AsistenteIA_Endpoint'          => ['string', ''],
        'AsistenteIA_Model'             => ['string', ''],
        'AsistenteIA_ApiKey'            => ['string', ''],
        'AsistenteIA_ResponsePath'      => ['string', ''],
        'AsistenteIA_Timeout'           => ['int', 20],
        'AsistenteIA_MaxTokens'         => ['int', 700],
        'AsistenteIA_Temperature'       => ['string', '0.3'],
        'AsistenteIA_RateMax'           => ['int', 30],
        'AsistenteIA_Modo'              => ['int', 1],
        'AsistenteIA_ModeloLocal'       => ['string', 'llm-qwen2.5-0.5b'],
        'usuariosPermisosBodegas'       => ['int', 1],
        'usuariosPermisosMaquinas'      => ['int', 1],
        'idOpcionesGen_39'              => ['int', 1],
        'idOpcionesGen_40'              => ['int', 1],
        // Seguridad y sesion (RF-020): rangos en SecurityPolicyService::DEFAULTS y en el dataCheck de sistemaOpciones
        'Seguridad_SesionInactividadSeg'   => ['int', 86400],
        'Seguridad_SesionDuracionSeg'      => ['int', 86400],
        'Seguridad_BloqueoIntentos'        => ['int', 5],
        'Seguridad_BloqueoBaseSeg'         => ['int', 7200],
        'Seguridad_BloqueoMaxSeg'          => ['int', 7200],
        'Seguridad_PasswordLargoMin'       => ['int', 3],
        'Seguridad_RetencionAuditoriaDias' => ['int', 0],
        'Seguridad_RetencionCorreosDias'   => ['int', 0],
        'Seguridad_RetencionRateLimitDias' => ['int', 0],
        // Limites del asistente (D-27): no pasan por securityPolicy.json (las lee el motor desde la BD)
        'AsistenteCorreos_TopeIAGlobalUsd' => ['int', 0],
        'AsistenteCorreos_AdjuntosMaxMB'   => ['int', 2048],
        'AsistenteCorreos_FallosJobAlerta' => ['int', 3],
        // Correos del sistema por caso de uso (MailTemplateService): Activo (1 = No, 2 = Si), Motor (0 = el global Config_motorEmail,
        // 1 SMTP, 2 Gmail, 3 SendingBlue) y CC (correos separados por coma). Casos: InternalFunctionsPlantillasCorreo::casosConfigurables()
        'Correo_recuperar_password_Activo'  => ['int', 2],
        'Correo_recuperar_password_Motor'   => ['int', 0],
        'Correo_recuperar_password_CC'      => ['string', ''],
        'Correo_reserva_creada_Activo'      => ['int', 2],
        'Correo_reserva_creada_Motor'       => ['int', 0],
        'Correo_reserva_creada_CC'          => ['string', ''],
        'Correo_reserva_actualizada_Activo' => ['int', 2],
        'Correo_reserva_actualizada_Motor'  => ['int', 0],
        'Correo_reserva_actualizada_CC'     => ['string', ''],
    ];

    /*******************************************************************/
    // Alias (nombre usado por formularios / consultas de admin => clave canonica del JSON)
    /*******************************************************************/
    const ALIASES = [
        'Config_IA_ApiKey'   => 'Config_IA_apiKey',
        'Config_IA_Model'    => 'Config_IA_model',
        'Config_IA_Base_URL' => 'Config_IA_base_url',
    ];

    /*******************************************************************/
    // Copiloto del modulo asistenteIA: proveedores admitidos (clave => nombre) y rangos de los numericos
    // `AsistenteIA_ApiKey` se guarda CIFRADA en el JSON (ver prepareAsistenteIA / decryptAsistenteIAKey)
    /*******************************************************************/
    const ASISTENTE_PROVIDERS = [
        'chat_completions' => 'Chat Completions (generico)',
        'anthropic'        => 'Anthropic (Claude)',
        'generic_json'     => 'JSON generico',
    ];
    const ASISTENTE_RANGES = [
        'AsistenteIA_Timeout'   => [1, 120],
        'AsistenteIA_MaxTokens' => [1, 8192],
        'AsistenteIA_RateMax'   => [1, 600],
    ];

    /*******************************************************************/
    // Convierte un valor al tipo declarado para la clave (null se respeta)
    /*******************************************************************/
    private static function cast(string $key, $value) {

        /************************************/
        // null se conserva (columnas que antes eran NULL)
        if($value === null){
            return null;
        }

        /************************************/
        // Segun el tipo declarado
        if((self::KEYS[$key][0] ?? 'string') === 'int'){
            return (is_int($value) || (is_string($value) && is_numeric($value)) || is_float($value)) ? (int) $value : $value;
        }
        return is_scalar($value) ? (string) $value : '';
    }

    /*******************************************************************/
    // Decodifica el JSON de la columna a un arreglo clave => valor (solo claves conocidas)
    // Tolerante: null, '' o un JSON invalido devuelven un arreglo vacio
    /*******************************************************************/
    public static function decode($json): array {

        /************************************/
        // Sin dato utilizable
        if(!is_string($json) || trim($json) === ''){
            return [];
        }
        $data = json_decode($json, true);
        if(!is_array($data)){
            return [];
        }

        /************************************/
        // Solo se aceptan las claves declaradas (alias incluidos), con su tipo
        $result = [];
        foreach ($data as $key => $value) {
            $key = self::ALIASES[$key] ?? $key;
            if(isset(self::KEYS[$key])){
                $result[$key] = self::cast($key, $value);
            }
        }
        return $result;
    }

    /*******************************************************************/
    // Funde las opciones del JSON como claves planas en la fila y quita la columna JSON
    // - El JSON gana sobre una columna legada (tolerancia durante la migracion)
    // - Si una clave no existe ni en el JSON ni en la fila, se rellena con su valor por defecto
    // - $legacyAliases = true agrega Config_IA_ApiKey / Config_IA_Model / Config_IA_Base_URL
    //   (nombres que usan las vistas de administracion)
    /*******************************************************************/
    public static function flatten($row, bool $legacyAliases = false) {

        /************************************/
        // Si no es un arreglo (consulta fallida / sin datos) se devuelve tal cual
        if(!is_array($row)){
            return $row;
        }

        /************************************/
        // Opciones guardadas
        $options = self::decode($row[self::COLUMN] ?? null);
        unset($row[self::COLUMN]);

        /************************************/
        // Se funden en la fila
        foreach (self::KEYS as $key => $def) {
            if(array_key_exists($key, $options)){
                $row[$key] = $options[$key];
            }elseif(array_key_exists($key, $row)){
                $row[$key] = self::cast($key, $row[$key]);
            }else{
                $row[$key] = $def[1];
            }
        }

        /************************************/
        // Alias para las vistas de administracion
        if($legacyAliases){
            foreach (self::ALIASES as $alias => $key) {
                $row[$alias] = $row[$key];
            }
        }
        return $row;
    }

    /*******************************************************************/
    // Arma el JSON a guardar: parte del JSON actual y sobrescribe solo las claves presentes en $post
    // - Las claves no enviadas conservan su valor (secciones ocultas por permiso)
    // - int vacio ('' / null) = sin cambio (igual que QueryBuilder::queryUpdate)
    // - string vacio se guarda (permite vaciar un token o una URL)
    // - Claves fuera de self::KEYS se ignoran
    // - Se escapa a ASCII (sin JSON_UNESCAPED_UNICODE): la tabla es latin1
    /*******************************************************************/
    public static function pack(array $post, $currentJson = null): string {

        /************************************/
        // Datos actuales
        $options = self::decode($currentJson);

        /************************************/
        // Se aplican los datos enviados
        foreach ($post as $key => $value) {
            $key = self::ALIASES[$key] ?? $key;
            if(!is_string($key) || !isset(self::KEYS[$key]) || !is_scalar($value) && $value !== null){
                continue;
            }
            if(self::KEYS[$key][0] === 'int'){
                // Entero: vacio o no numerico = sin cambio
                if($value === null || $value === '' || !is_numeric($value)){
                    continue;
                }
                $options[$key] = (int) $value;
            }else{
                $options[$key] = trim((string) $value);
            }
        }

        /************************************/
        // Se codifica
        $json = json_encode($options, JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
        if($json === false || $options === []){
            // Un arreglo vacio debe quedar como objeto JSON, no como lista
            return $json === false ? (is_string($currentJson) && $currentJson !== '' ? $currentJson : '{}') : '{}';
        }
        return $json;
    }

    /*******************************************************************/
    // Prepara en $post las opciones del copiloto asistenteIA antes de `pack`
    // - Valida proveedor (lista blanca), endpoint (solo http/https), rangos numericos y temperatura (0-2)
    // - `AsistenteIA_ApiKey`: vacia = conserva la guardada; con valor = se cifra;
    //   `AsistenteIA_ApiKeyBorrar` = 2 (switch activado) la elimina
    // - `AsistenteIA_Modo` (1..3) y `AsistenteIA_ModeloLocal` (Clave valida, no vacia, <= 48). Con Modo 1 solo se
    //   valida el formato (no se consulta el catalogo). Con Modo 2 o 3 la Clave debe existir, activa y con tarea
    //   `generacion` en `asistente_ia_modelos`; con Modo 2 ademas debe estar instalada (EstadoDescarga = 3).
    //   Con Modo 3 se acepta un modelo no descargado (en ejecucion degrada a remoto).
    //   Ambos campos van juntos: si el POST trae uno sin el otro se rechaza (se exige enviar los dos, para conocer
    //   siempre el modo efectivo al aplicar la regla de catalogo). Si no trae ninguno no se valida ni se rechaza
    //   (los formularios que no los envian siguen guardando igual; `pack` conserva los valores guardados)
    // - $catalogLookup: costura para pruebas, `fn(string $clave): ?array` que devuelve la fila
    //   `['Tarea' => string, 'EstadoDescarga' => int]` o null si no existe; null = consulta real a la BD
    // - Devuelve null si todo esta bien, o el mensaje de error
    /*******************************************************************/
    public static function prepareAsistenteIA(array &$post, ?callable $catalogLookup = null): ?string {

        /************************************/
        // Modo y modelo local (formato; la regla de catalogo solo con Modo 2 o 3)
        $traeModo   = isset($post['AsistenteIA_Modo']) && $post['AsistenteIA_Modo'] !== '';
        $traeModelo = array_key_exists('AsistenteIA_ModeloLocal', $post);
        if($traeModo !== $traeModelo){
            return 'Asistente IA: el modo y el modelo local deben enviarse juntos (falta '.($traeModo ? 'AsistenteIA_ModeloLocal' : 'AsistenteIA_Modo').')';
        }
        $modo = null;
        if(isset($post['AsistenteIA_Modo']) && $post['AsistenteIA_Modo'] !== ''){
            if(!is_scalar($post['AsistenteIA_Modo']) || !preg_match('/^[1-3]$/D', (string) $post['AsistenteIA_Modo'])){
                return 'Asistente IA: el modo debe ser 1, 2 o 3';
            }
            $modo = (int) $post['AsistenteIA_Modo'];
        }
        $modelo = null;
        if(array_key_exists('AsistenteIA_ModeloLocal', $post)){
            $modelo = is_string($post['AsistenteIA_ModeloLocal']) ? trim($post['AsistenteIA_ModeloLocal']) : '';
            if($modelo === '' || strlen($modelo) > 48 || $modelo[0] === '.' || !preg_match('/^[A-Za-z0-9._-]+$/D', $modelo)){
                return 'Asistente IA: el modelo local es inválido (letras, números, punto, guion y guion bajo; hasta 48 caracteres)';
            }
            $post['AsistenteIA_ModeloLocal'] = $modelo;
        }
        if(($modo === 2 || $modo === 3) && $modelo !== null){
            $row = $catalogLookup !== null ? $catalogLookup($modelo) : self::lookupModeloCatalogo($modelo);
            if(!is_array($row) || (string) ($row['Tarea'] ?? '') !== 'generacion'){
                return 'Asistente IA: el modelo local no existe en el catálogo como modelo de generación';
            }
            if($modo === 2 && (int) ($row['EstadoDescarga'] ?? 0) !== 3){
                return 'Asistente IA: el modelo local no está instalado; descárguelo antes en el catálogo de modelos (Modelos IA) o use el modo automático';
            }
        }

        /************************************/
        // Proveedor
        if(isset($post['AsistenteIA_Provider']) && $post['AsistenteIA_Provider'] !== '' && !isset(self::ASISTENTE_PROVIDERS[$post['AsistenteIA_Provider']])){
            return 'Asistente IA: proveedor inválido';
        }

        /************************************/
        // Endpoint
        if(isset($post['AsistenteIA_Endpoint']) && trim((string) $post['AsistenteIA_Endpoint']) !== ''){
            if(!is_string($post['AsistenteIA_Endpoint']) || !preg_match('#^https?://[^\s]+$#i', trim($post['AsistenteIA_Endpoint']))){
                return 'Asistente IA: el endpoint debe ser una URL http(s)';
            }
        }

        /************************************/
        // Rangos numericos
        foreach (self::ASISTENTE_RANGES as $key => [$min, $max]) {
            if(isset($post[$key]) && $post[$key] !== ''){
                if(!is_scalar($post[$key]) || !preg_match('/^\d+$/', (string) $post[$key]) || (int) $post[$key] < $min || (int) $post[$key] > $max){
                    return 'Asistente IA: '.$key.' debe estar entre '.$min.' y '.$max;
                }
            }
        }
        if(isset($post['AsistenteIA_Temperature']) && $post['AsistenteIA_Temperature'] !== ''){
            $t = str_replace(',', '.', (string) $post['AsistenteIA_Temperature']);
            if(!is_numeric($t) || (float) $t < 0 || (float) $t > 2){
                return 'Asistente IA: la temperatura debe estar entre 0 y 2';
            }
            $post['AsistenteIA_Temperature'] = (string) (float) $t;
        }

        /************************************/
        // Clave de la API: se cifra o se conserva
        $borrar = isset($post['AsistenteIA_ApiKeyBorrar']) && (string) $post['AsistenteIA_ApiKeyBorrar'] === '2';
        unset($post['AsistenteIA_ApiKeyBorrar']);
        $key = isset($post['AsistenteIA_ApiKey']) && is_string($post['AsistenteIA_ApiKey']) ? trim($post['AsistenteIA_ApiKey']) : '';
        if($borrar){
            $post['AsistenteIA_ApiKey'] = '';
        }elseif($key === ''){
            unset($post['AsistenteIA_ApiKey']);
        }else{
            if(strlen($key) > 255){
                return 'Asistente IA: la clave excede 255 caracteres';
            }
            $enc = (new FunctionsSecurityCodification())->simpleEncode($key, '');
            if(empty($enc['success'])){
                return 'Asistente IA: no se pudo cifrar la clave';
            }
            $post['AsistenteIA_ApiKey'] = $enc['data'];
        }
        return null;
    }

    /*******************************************************************/
    // Consulta de un modelo activo del catalogo por Clave (solo lectura, parametrizada)
    // Devuelve ['Tarea' => ..., 'EstadoDescarga' => ...] o null si no existe o falla la consulta
    /*******************************************************************/
    private static function lookupModeloCatalogo(string $clave): ?array {
        try {
            $r = (new QueryBuilder())->queryArray([
                'data'   => 'Tarea,EstadoDescarga',
                'table'  => 'asistente_ia_modelos',
                'join'   => '',
                'where'  => 'idEstado = ? AND Clave = ?',
                'params' => [1, $clave],
                'group'  => '',
                'having' => '',
                'order'  => '',
                'limit'  => 1,
            ], Database::getSQLConnection(ConfigDataBase::MySQL_1));
        } catch (\Throwable $e) {
            return null;
        }
        if(($r['status'] ?? false) !== true || empty($r['data'][0]) || !is_array($r['data'][0])){
            return null;
        }
        return $r['data'][0];
    }

    /*******************************************************************/
    // Descifra la clave guardada del copiloto ('' si no hay o es ilegible)
    /*******************************************************************/
    public static function decryptAsistenteIAKey($cipher): string {
        if(!is_string($cipher) || $cipher === ''){
            return '';
        }
        $dec = (new FunctionsSecurityCodification())->simpleDecode($cipher, '');
        return (!empty($dec['success']) && is_string($dec['data'])) ? $dec['data'] : '';
    }

    /*******************************************************************/
    // Fila lista para una vista: la clave cifrada NUNCA sale; se agrega una mascara (****1234)
    // en `AsistenteIA_ApiKeyMask` ('' si no hay clave guardada)
    /*******************************************************************/
    public static function maskForView($row) {
        if(!is_array($row)){
            return $row;
        }
        $plain = self::decryptAsistenteIAKey($row['AsistenteIA_ApiKey'] ?? '');
        $row['AsistenteIA_ApiKeyMask'] = $plain === '' ? '' : '****'.substr($plain, -4);
        $row['AsistenteIA_ApiKey']     = '';
        return $row;
    }
}
