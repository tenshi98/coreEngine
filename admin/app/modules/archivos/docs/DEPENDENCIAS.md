# Dependencias — módulo `archivos`

Solo se listan dependencias **usadas realmente** por el código del módulo o por la pantalla que
renderiza. Cada fila indica archivo donde se usa y método/símbolo concreto.

## 1. Clases del core (PHP)

### 1.1 Usadas directamente por el módulo

| Clase | Archivo de origen | Dónde se usa | Métodos / símbolos | Finalidad |
|---|---|---|---|---|
| `ControllerFiles` | `vendors/application/controller/ControllerFiles.php` | `controller/archivosListado.php:5,19` | `__construct`, `getUserData`, `getArrLevel`, `returnRutaVista`, `showVista`, `beforeroute` | base del controlador de pantalla |
| `ControllerInstaller` | `vendors/application/controller/ControllerInstaller.php` | `installer/archivosInstaller.php:5,23` | `Base_transactionBegin/Commit/Rollback`, `Base_inTransaction`, `Base_installModule`, `Base_uninstallModule`, `Base_getCountDataModule`, `Base_insert`, `Base_GetList`, `Base_GetCountData`, `Base_queryExecute` | instalación y desinstalación |
| `ControllerBase` | `vendors/application/controller/ControllerBase.php` | `testing/archivosTesting.php:25,50` | `__construct($DBConn, $queryBuilder, $checkData)` | base de la suite de pruebas |
| `ScopeAccess` | `vendors/application/security/ScopeAccess.php` | `controller/archivosListado.php:36`; `testing/archivosTesting.php:798-908` | `grant`, `check`, `normalizeScope`, `revoke`, `SESSION_KEY` | concesión y validación del ámbito |
| `UIWidgetsCommon` | `vendors/application/functions/UIWidgetsCommon.php` | `controller/archivosListado.php:57`; `UIWidgetsFileExplorer.php:28` | `__construct`, `alertPostData` | instancia común / alertas del widget |
| `UIWidgetsFileExplorer` | `vendors/application/functions/UIWidgetsFileExplorer.php` | `controller/archivosListado.php:58`; `views/archivosListado-List.php:22` | `widget_fileExplorer` | interfaz del explorador |
| `Database` | `vendors/application/utils/Database.php` | `installer/archivosInstaller.php:17`; `testing/archivosTesting.php:46` | `getSQLConnection` | conexión MySQL |
| `QueryBuilder` | `vendors/application/models/QueryBuilder.php` | `installer/archivosInstaller.php:18`; `testing/archivosTesting.php:47` | `queryRow`, `queryArray`, `queryNRows` (vía base) | construcción de consultas |
| `CheckData` | `vendors/application/models/CheckData.php` | `installer/archivosInstaller.php:19`; `testing/archivosTesting.php:48` | pasado al padre | validaciones `dataCheck_*` |
| `ConfigAPP` | `admin/app/config/ConfigAPP.php` | `controller/archivosListado.php:51-52`; `UIWidgetsFileExplorer.php` (indirecto) | `SOFTWARE['SoftwareName']`, `APP['uploadFolder']`, `APP['uploadServer']` | configuración |
| `ConfigDataBase` | `admin/app/config/ConfigDataBase.php` | `installer/archivosInstaller.php:17`; `testing/archivosTesting.php:46` | `MySQL_ADMIN`, `MySQL_1` | selección de conexión |

### 1.2 Usadas indirectamente por la pantalla (vía widget y endpoints)

| Clase | Archivo | Métodos | Finalidad |
|---|---|---|---|
| `FileManager` | `vendors/application/models/FileManager.php` | `fileExplorer`, `createFolder`, `deleteFolder`, `deleteFile`, `validateFiles`, `uploadFile`, `sanitizePath`, `getStorageDriver` | fachada del subsistema de archivos |
| `FileExplorer` | `vendors/application/models/FileExplorer.php` | `fileExplorer`, `createFolder`, `deleteFolder` | listado y carpetas |
| `FileUploader` | `vendors/application/models/FileUploader.php` | `validateFiles`, `uploadFile` | validación y subida |
| `FilePolicy` | `vendors/application/models/FilePolicy.php` | `allowedMimes`, `forbiddenExtension`, `excludedName`, `excludedEntryName`, `excludedFolder`, `extensionFromMime`, `splitList`, `EXPLORER_*` | reglas puras de seguridad |
| `FilePathGuard` | `vendors/application/models/FilePathGuard.php` | `sanitizePath`, `sanitizeFolderName`, `sanitizeFileName` | saneado de rutas y nombres |
| `FileInspector` | `vendors/application/models/FileInspector.php` | `realMimeType` | MIME real con `finfo` |
| `StorageDriverFactory` | `vendors/application/storage/StorageDriverFactory.php` | `make` | selección del driver |
| `StorageDriverInterface` | `vendors/application/storage/StorageDriverInterface.php` | `listDirectory`, `createDirectory`, `deleteDirectory`, `delete`, `upload`, `exists`, `getUrl`, `getMainPathUrl` | contrato de almacenamiento |
| `LocalStorageDriver` | `vendors/application/storage/LocalStorageDriver.php` | implementación de los anteriores | driver por defecto |
| `FunctionsSecurityCodification` | `vendors/application/functions/FunctionsSecurityCodification.php` | `encryptDecrypt` | cifrado de la subruta |
| `Response` | `vendors/application/utils/Response.php` | `fileData`, `error`, `direct`, `success` | contrato JSON de los endpoints |
| `CsrfToken` | `vendors/application/security/CsrfToken.php` | `guard`, `getToken`, `validate` | CSRF |
| `AuditLogger` | `vendors/application/security/AuditLogger.php` | `log` | trazabilidad de denegaciones |
| `PermissionService` | `admin/app/helpers/PermissionService.php` | `getMenu`, `getRoutes`, `getLevels` | origen de `SESSION.arrPermisos` y `SESSION.arrLevel` |
| `SessionService` | `admin/app/helpers/SessionService.php` | `check`, `validate`, `set` | carga la sesión con permisos |
| `UserRepository` | `admin/app/helpers/UserRepository.php` | `getMainPathUrl()` → `MainPathUrl` | URL pública de archivos |

## 2. Dependencias del lado cliente

| Dependencia | Dónde se usa | Finalidad | Versión |
|---|---|---|---|
| Bootstrap 5 | clases del widget (`UIWidgetsFileExplorer.php:99-162`) | layout, tabla, modal | ⚠️ Pendiente por confirmar (la carga el layout) |
| Bootstrap Icons | `<i class="bi bi-*">` | iconografía | ⚠️ Pendiente por confirmar |
| SweetAlert2 (`Swal`) | `:979,1019,1031,…` | diálogos y avisos | ⚠️ Pendiente por confirmar |
| `window.CSRF_TOKEN` | `:1010,1055,1122,1183` | cabecera `X-CSRF-Token` | publicado por `CsrfToken::guard` |

## 3. Extensiones de PHP requeridas

| Extensión | Uso | Evidencia |
|---|---|---|
| `finfo` (fileinfo) | detección de MIME real | `FileInspector`; degradación controlada en `archivosTesting.php:632-639` |
| `openssl` | AES-256-CBC | `FunctionsSecurityCodification.php:320-331` |
| `json` | respuestas y `json_encode` del widget | `Response.php:158,188` |
| `mysqli`/PDO | conexión MySQL | `Database::getSQLConnection` |

## 4. Dependencias entre módulos

| Módulo | Dirección | Qué aporta |
|---|---|---|
| `root_plataforma` | **dependencia dura** | rutas `/core/fileExplorer/*`, controlador `sistemaFuncionalidad`, instalador y runner de pruebas |
| `root_maquetacion` | dependencia blanda | pantalla de muestra del widget (`/Core/Widgets/fileExplorer`) |
| `installer` (plataforma) | dependencia de datos | tablas `core_*` y semillas de categorías/niveles |

Ningún módulo depende de `archivos`.

## 5. Dependencias de configuración

| Clave | Archivo | Valor | Uso |
|---|---|---|---|
| `SOFTWARE_MAINFOLDER` | `.env` (vía `ConfigAPP.php:15`) | ⚠️ Pendiente por confirmar por entorno | componente de `uploadFolder` |
| `APP['uploadFolder']` | `ConfigAPP.php:95` | `<…>/public/upload/` | raíz física del almacenamiento |
| `APP['uploadServer']` | `ConfigAPP.php:88` | `local` | driver activo |
| `APP['N_MaxItems']` | usado por el padre del instalador | ⚠️ valor por entorno | límite de listados de permisos |
| `ConfigToken::ENCODE_KEYS['KEY_4']` | `admin/app/config/ConfigToken.php` | ⚠️ no reproducido (secreto) | clave del cifrado de rutas |
| `SOFTWARE['SoftwareName']` | `ConfigAPP.php:52` | `ENV_SOFTWARE_NAME` | metadatos de página |

## 6. Lo que el módulo NO usa

Se verificó y **no** aparecen en el código del módulo: `Base_transactionBegin` fuera del instalador,
`UIFormInputs`, `FunctionsDataDate`, `FunctionsCommonData`, `Response::success` (lo usa la pantalla
de instalación, no el módulo), ni ninguna librería de terceros empaquetada en el repositorio.
