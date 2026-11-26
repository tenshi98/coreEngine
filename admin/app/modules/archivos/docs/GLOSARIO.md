# Glosario — módulo `archivos`

Términos que aparecen en esta documentación y en el código del explorador. Cada entrada indica
dónde se define o se usa. Las definiciones describen **lo que hace el código leído**, no una
intención supuesta.

Rutas base citadas en las evidencias:

- Módulo: `admin/app/modules/archivos/`
- Core: `vendors/application/`
- Rutas, datos de sesión y endpoints: `admin/app/utils/`, `admin/app/modules/root_plataforma/`

## 1. Conceptos del explorador

| Término | Definición | Dónde aparece |
|---|---|---|
| **Explorador de archivos** | Interfaz que lista carpetas y archivos de una subruta del almacenamiento y permite navegar, subir, crear carpetas, previsualizar y borrar según el nivel concedido. En este módulo se renderiza con `widget_fileExplorer`. | `UIWidgetsFileExplorer.php:64`; `views/archivosListado-List.php:12-22` |
| **Vista de cuadrícula** (`grid`) | Modo por defecto del explorador: tarjetas con icono, nombre, tamaño y fecha. | `UIWidgetsFileExplorer.php:64-75`; README §Funcionalidades principales |
| **Vista de lista** (`list`) | Modo tabla del mismo explorador (`setView('list')`), con columnas de nombre, tamaño, fecha y **Acciones** cuando el nivel alcanza el borrado. | `UIWidgetsFileExplorer.php:630-640` |
| **Breadcrumb** | Ruta de migas que muestra la posición actual y permite volver a un nivel superior. | `UIWidgetsFileExplorer.php:369-409` |
| **Subruta** | Ruta relativa dentro de la raíz del explorador (`/folder/sub`), sin el prefijo de la carpeta de subidas. | `FileExplorer.php:126-137`; `UIWidgetsFileExplorer.php:330-361` |
| **`rootPath`** | URL pública base de la carpeta de subidas que recibe el widget. El módulo la toma de `UserData.MainPathUrl`. | `views/archivosListado-List.php:14`; `FileManager.php:228-236` |
| **`Route`** | Subruta de almacenamiento que usa el widget. En esta pantalla es fija: `fileExplorer`. | `views/archivosListado-List.php:15`; `UIWidgetsFileExplorer.php:76` |
| **`ValidarTipo`** | Lista de tipos MIME admitidos que el widget transporta al endpoint de listado. Vacío significa "sin restricción adicional". | `views/archivosListado-List.php:16`; `UIWidgetsFileExplorer.php:78-79` |

## 2. Autorización

| Término | Definición | Dónde aparece |
|---|---|---|
| **Ámbito** (*scope*) | Etiqueta que identifica al módulo que concede el acceso. En esta pantalla es `archivosListado`; los endpoints exigen que exista una concesión para ese ámbito. | `archivosListado.php:36`; `views/archivosListado-List.php:20` |
| **Concesión** (*grant*) | Registro en sesión (`arrScopeAccess`) con el ámbito, el nivel y una caducidad, emitido al renderizar la vista. Es el único dato de autorización que el endpoint acepta. | `ScopeAccess.php:42-45,85-117` |
| **`ScopeAccess`** | Clase del core que concede (`grant`), valida (`check`) y normaliza (`normalizeScope`) ámbitos. | `ScopeAccess.php:39-196` |
| **`normalizeScope()`** | Reduce el ámbito recibido a `[A-Za-z0-9_-]`; si no queda nada utilizable devuelve cadena vacía y la validación falla. | `ScopeAccess.php:59-68` |
| **`AccessScope`** | Parámetro con el que el widget transporta el ámbito en cada petición (URL de listado o campo `formData` de las acciones). No transporta el nivel. | `UIWidgetsFileExplorer.php:87-88,369,1003,1109` |
| **`LevelAccess`** | Nivel efectivo del usuario para la pantalla, calculado por `getArrLevel` a partir de la sesión. Rango esperado 0..4. | `ControllerFiles.php:119-153`; `archivosListado.php:33-36,55` |
| **`levelPermission`** | Opción del widget con el nivel concedido; decide si pinta botones de escritura (≥ 2) y de borrado (≥ 3). | `views/archivosListado-List.php:17`; `UIWidgetsFileExplorer.php:90-91` |
| **`getArrLevel()`** | Método de `ControllerFiles` que devuelve los datos de acceso del usuario (incluido `LevelAccess`) para el controlador indicado. | `ControllerFiles.php:119-153` |
| **TTL de la concesión** | Tiempo de vida de una concesión: 15 minutos por defecto (`DEFAULT_TTL_MINUTES`). Pasado ese plazo, el endpoint vuelve a denegar. | `ScopeAccess.php:44-45,108-112` |
| **Fail-closed** | Política de seguridad del explorador: si falta la concesión, el ámbito no normaliza o el nivel es insuficiente, la operación se deniega (HTTP 403) en lugar de continuar. | `sistemaFuncionalidad.php:60-82`; `ScopeAccess.php:132-166` |

## 3. Almacenamiento y validación de archivos

| Término | Definición | Dónde aparece |
|---|---|---|
| **Driver de almacenamiento** | Implementación que ejecuta las operaciones físicas (listar, subir, borrar). Se elige con `ConfigAPP::APP['uploadServer']`. | `ConfigAPP.php:88`; `FileManager.php:239-247` |
| **`LocalStorageDriver`** | Driver para el sistema de archivos del servidor. Es el activo en esta instalación (`uploadServer = 'local'`) y exige que la carpeta base exista. | `ConfigAPP.php:88,95`; `LocalStorageDriver.php:13-26` |
| **Carpeta de subidas** | Directorio físico base: `<MAINFOLDER>/public/upload/`, configurado en `uploadFolder`. | `ConfigAPP.php:95` |
| **`FileManager`** | Fachada del core que valida, sube, lista, crea y borra a través del driver. | `FileManager.php:55-247` |
| **`FilePolicy`** | Reglas declarativas del dominio de archivos: MIME permitidos, nombres excluidos, extensiones bloqueadas y tokens de ruta. | `FilePolicy.php:20-343` |
| **`FilePathGuard`** | Sanitizadores de rutas, carpetas y nombres de archivo (`sanitizePath`, `sanitizeFolderName`, `sanitizeFileName`). | `FilePathGuard.php:14-79` |
| **MIME real** | Tipo detectado con `finfo` sobre el contenido del archivo, no la extensión declarada. En local se usa para aceptar o descartar la subida. | `FileExplorer.php:247-265`; `LocalStorageDriver.php:166-177,237` |
| **Lista blanca de MIME** | Conjunto de tipos admitidos que el widget envía en `ValidarTipo` y que el backend contrasta contra el MIME real. | `FilePolicy.php:260-279`; `FileExplorer.php:247-265` |
| **Extensión bloqueada** | Extensión prohibida por política (por ejemplo ejecutables o scripts), rechazada aunque el MIME declarado sea válido. | `FilePolicy.php:117-131,291-305` |
| **Nombre excluido** | Nombre de archivo o carpeta reservado por el sistema que no se lista ni se admite como destino. | `FilePolicy.php:107-116,132-144,306-343` |
| **Token de raíz `asdqwe`** | Valor que ocupa el segmento `@path` cuando la ruta relativa está vacía, porque Fat-Free no acepta un segmento vacío en la URL. | `FilePolicy.php:232`; `UIWidgetsFileExplorer.php:355-356` |
| **Token de barra `ntn`** | Sustituto de `/` dentro del segmento `@path` (`/folder/sub` → `folderntnsub`), que el backend vuelve a convertir en separadores. | `FilePolicy.php:233`; `UIWidgetsFileExplorer.php:343-361` |

## 4. Infraestructura del módulo

| Término | Definición | Dónde aparece |
|---|---|---|
| **`ControllerFiles`** | Controlador base de pantallas con explorador de archivos: resuelve datos de usuario, nivel de acceso y renderizado de vistas. | `ControllerFiles.php:5-241` |
| **`ControllerInstaller`** | Controlador base de instaladores de módulo: alta de permisos, rutas y metadatos en las tablas `core_*`. | `ControllerInstaller.php:5` |
| **`core_permisos_listado`** | Tabla que registra el permiso de pantalla del módulo (nombre, descripción, categoría, tipo y nivel). | `install.sql:773-786` (esquema); `archivosInstaller.php:76-85` (alta) |
| **`core_permisos_listado_rutas`** | Tabla que asocia el permiso con la ruta web que debe existir en la sesión del usuario. | `install.sql:812-828` (esquema); `archivosInstaller.php:87-100` (alta) |
| **`idTipo`** | Campo que clasifica el permiso dentro de `core_permisos_listado`. El instalador de este módulo usa `4`, que el catálogo `core_permisos_listado_tipo` define como **Otros**. | `archivosInstaller.php:79`; `install.sql:849-865` |
| **`idPermisosCat`** | Categoría de menú del permiso. Aquí vale `7`, que el catálogo `core_permisos_categorias` define como **Gestión Documentación**. | `archivosInstaller.php:77`; `install.sql:764` |
| **Ruta dinámica** | Ruta que no está escrita en un archivo de rutas: se registra en `$f3` desde `SESSION.arrPermisos` al construir la sesión del usuario. | `userData.php:34-41`; `INSTALACION.md` §Ruta |
| **`RutaWeb`** | Ruta relativa del permiso (`gestionDocumentacion/fileManager/listado`) que se concatena con `/listAll` para formar el enlace del menú. | `archivosInstaller.php:45-56`; `archivosListado.php:28` |
| **Pantalla puntual vs. proyecto SDD** | Clasificación de trabajo definida en `AGENTS.md`: esta documentación es puntual y no crea artefactos en `projects/`. | `AGENTS.md` §1 |

## 5. Términos de documentación

| Término | Definición |
|---|---|
| **Evidencia** | Referencia `Archivo:Líneas` a código real leído durante el análisis estático. Sin evidencia, una afirmación no se incluye. |
| **⚠️ Pendiente por confirmar** | Marcador exacto para un dato que el código no permite verificar (por ejemplo, un catálogo ausente en el esquema). |
| **Placeholder** | SVG simbólico en `docs/screenshots/` que sustituye a una captura real y solo declara que está pendiente. |
| **Análisis estático** | Lectura de código sin ejecutar la aplicación, el instalador, las pruebas ni ninguna funcionalidad. |
