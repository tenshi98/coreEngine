# Reglas de negocio — módulo `archivos`

Se distingue **evidencia comprobada** (código leído) de **pendiente**. Las reglas de archivos viven
en el core (`vendors/application/models/`), pero son las que rigen esta pantalla y se documentan aquí
con su archivo y línea.

## 1. Reglas de acceso

| # | Regla | Evidencia |
|---|---|---|
| RN-01 | El usuario debe tener una fila de permiso asociada a su usuario (o ser super administrador) para que la ruta `.../listAll` exista en su sesión | `PermissionService.php:118-156`, `userData.php:34-41` |
| RN-02 | El nivel efectivo de la pantalla es el `idLevelLimit` asignado en `usuarios_listado_permisos` (o el del permiso para super administrador) | `PermissionService.php:82-102,169-181` |
| RN-03 | Al renderizar, el módulo concede el ámbito `archivosListado` con ese nivel (acotado a 0..4) | `archivosListado.php:36`; `ScopeAccess.php:85-117` |
| RN-04 | Sin concesión válida, toda operación del explorador se deniega (fail-closed) | `sistemaFuncionalidad.php:60-82`; `ScopeAccess.php:132-166` |
| RN-05 | Ver/listar exige nivel ≥ 1; subir y crear carpeta ≥ 2; borrar archivo o carpeta ≥ 3 | `sistemaFuncionalidad.php:33-35,95,132,161,227,256` |
| RN-06 | Los botones de escritura y la columna "Acciones" solo se pintan si hay ámbito y el nivel alcanza 2 / 3 | `UIWidgetsFileExplorer.php:90-91,108-115,138,630-640` |
| RN-07 | La concesión caduca a los 15 minutos por defecto y está atada al `UserID` de la sesión | `ScopeAccess.php:42-45,108-112,149-157` |

> Los umbrales 1/2/3 del explorador **no** coinciden con el catálogo `core_permisos_listado_level_limit`
> (1 Solo Ver, 2 Ver/Editar, 3 Ver/Editar/Crear, 4 Ver/Editar/Crear/Borrar). Ver
> [Observaciones](OBSERVACIONES.md) §O-02.

## 2. Reglas del listado (navegación)

| # | Regla | Evidencia |
|---|---|---|
| RN-08 | La ruta base es la subruta `fileExplorer`, cifrada con `encryptDecrypt('encrypt', …)` antes de viajar al cliente | `UIWidgetsFileExplorer.php:76-77` |
| RN-09 | La ruta relativa viaja en un solo segmento: `/` → `ntn`, raíz → `asdqwe` | `UIWidgetsFileExplorer.php:355-361`; `FilePolicy.php:232-233` |
| RN-10 | Si la ruta cifrada no descifra, el explorador devuelve lista vacía (raíz) | `FileExplorer.php:288-292` |
| RN-11 | Se ocultan nombres sensibles, carpetas de sistema, extensiones prohibidas y archivos sin extensión | `FileExplorer.php:229-245` |
| RN-12 | En almacenamiento local se valida el MIME real con `finfo` y se descarta si no está en la lista blanca del widget | `FileExplorer.php:247-265` |
| RN-13 | El widget vuelve a filtrar en cliente con listas equivalentes (defensa en profundidad) | `UIWidgetsFileExplorer.php:192-297` |
| RN-14 | Carpetas primero y luego archivos, orden alfabético case-insensitive | `UIWidgetsFileExplorer.php:401-409` |

## 3. Reglas de creación de carpetas

| # | Regla | Mensaje real | Evidencia |
|---|---|---|---|
| RN-15 | `name` vacío → rechazo | `Nombre no definido` | `FileExplorer.php:111-113` |
| RN-16 | Nombre que se sanitiza a vacío (`..`, `.`, `!!!`) → rechazo, sin crear directorio | `Nombre de carpeta inválido` | `FileExplorer.php:116-124` |
| RN-17 | El nombre solo admite `[A-Za-z0-9_-]`; `/` y espacios se eliminan | — | `FilePathGuard.php:57-63` |
| RN-18 | La ruta se compone `SubRoute/path/name`, se colapsan dobles barras | — | `FileExplorer.php:126-137` |
| RN-19 | Si la carpeta ya existe, el driver responde error y se propaga al cliente | `La carpeta ya existe` | `LocalStorageDriver` vía `FileExplorer.php:140`; aserción en `archivosTesting.php:743-746` |

## 4. Reglas de borrado de carpetas

| # | Regla | Mensaje real | Evidencia |
|---|---|---|---|
| RN-20 | `name` vacío → rechazo | `Nombre de carpeta no definido` | `FileExplorer.php:156-158` |
| RN-21 | Nombre que colapsa a vacío **y** sin subruta → rechazo | `No se permite eliminar la carpeta raíz` | `FileExplorer.php:175-181` |
| RN-22 | Nombre que colapsa a vacío **con** subruta → rechazo con causa correcta y sin tocar la subruta | `Nombre de carpeta inválido` | `FileExplorer.php:175-181`; regresión cubierta por `archivosTesting.php:924-1054` |
| RN-23 | La ruta final nunca puede quedar vacía | `No se permite eliminar la carpeta raíz` | `FileExplorer.php:193-195` |
| RN-24 | El borrado es recursivo: elimina la carpeta y todo su contenido | — | `FileExplorer.php:198`; aviso en `UIWidgetsFileExplorer.php:1032-1033` |

## 5. Reglas de subida de archivos

Configuración fija del endpoint del explorador (es la que aplica la pantalla):

```text
Archivo: admin/app/modules/root_plataforma/controller/sistemaFuncionalidad.php
Líneas: 176-188
```

| Parámetro | Valor |
|---|---|
| `Identificador` | `file` |
| `SubCarpeta` | `sanitizePath($_POST['SubRoute'])` + `/` + `sanitizePath($_POST['path'])` |
| `NombreArchivo` | vacío (se conserva el nombre original) |
| `SufijoArchivo` | vacío |
| `ValidarTipo` | `word,excel,powerpoint,pdf,image,txt,zip,video,music` |
| `ValidarPeso` | `10` (MB) |
| `Base64` | `false` |

Orden de validación (`FileUploader.php:74-162`):

| # | Regla | Mensaje real |
|---|---|---|
| RN-25 | Sin reglas configuradas se aprueba | — (`:77-79`) |
| RN-26 | El archivo debe existir en `$_FILES` | `<id> es obligatorio` |
| RN-27 | `error` nativo de PHP > 0 → rechazo | texto de `uploadPHPError()` |
| RN-28 | Extensión prohibida (lista negra) → rechazo | `Extensión de archivo no permitida por seguridad` |
| RN-29 | Nombre sensible o archivo oculto (empieza por `.`) → rechazo | `Nombre de archivo no permitido por seguridad` |
| RN-30 | El MIME real (`finfo`) debe pertenecer a las categorías permitidas | `Tipo de archivo no permitido` |
| RN-31 | Tamaño `>= ValidarPeso * 1048576` → rechazo (10 MB exactos ya se rechazan) | `Archivo excede el tamaño permitido` |
| RN-32 | Duplicado en el destino → rechazo | `el archivo que intenta subir ya existe` |
| RN-33 | La extensión final se deriva del MIME real, no del cliente | — (`:312-322`) |
| RN-34 | Los puntos del nombre base se sustituyen por `_` (anti doble extensión) | — (`:411-414`) |

Lista negra de extensiones (`FilePolicy.php:117-128`): `php`, `php3..php8`, `phtml`, `pht`, `phtm`,
`phar`, `phps`, `phpt`, `ini`, `env`, `conf`, `config`, `yaml`, `yml`, `toml`, `log`, `sh`, `bash`,
`zsh`, `bat`, `cmd`, `ps1`, `exe`, `bin`, `run`, `sql`, `bak`, `old`, `backup`, `dump`, `cgi`, `pl`,
`py`, `rb`, `jsp`, `asp`, `aspx`, `shtml`, `shtm`, `xhtml`, `inc`, `htaccess`, `htpasswd`.

Lista negra de nombres (`FilePolicy.php:107-113`): `.htaccess`, `.htpasswd`, `.env` y variantes,
`.gitignore`, `.gitattributes`, `config.php`, `configuration.php`, `settings.php`, `web.config`,
`composer.json`, `composer.lock`, `package.json`, `package-lock.json`, `yarn.lock`, `Dockerfile`,
`docker-compose.yml`, `phpunit.xml`, `README.md`, `LICENSE`, `error_log`, `access.log`.

Carpetas excluidas del listado (`FilePolicy.php:132-141`): `.git`, `.svn`, `.hg`, `node_modules`,
`vendor`, `.idea`, `.vscode`, `bin`, `etc`, `var`, `proc`, `sys`, `dev`, `tmp`, `logs`, `log`,
`cache`, `storage`, `backup`, `backups`, `.docker`, `.github`, `tests`, `test`.

## 6. Reglas de borrado de archivos

| # | Regla | Evidencia |
|---|---|---|
| RN-35 | Nombre vacío → `deleteFile()` devuelve `false` sin borrar | `FileManager.php:166-167` |
| RN-36 | La ruta se construye `carpeta . '/' . archivo` con `ltrim('/')` | `FileManager.php:169-173` |
| RN-37 | El endpoint responde `El archivo no se ha eliminado en el servidor` si el driver devuelve algo distinto de `true` | `sistemaFuncionalidad.php:270-273` |

## 7. Reglas de previsualización

El modal del widget decide por extensión del nombre (`UIWidgetsFileExplorer.php:1237-1300`):

| Tipo | Extensiones | Render |
|---|---|---|
| Imagen | `jpg, jpeg, png, gif, webp, svg, bmp` | `<img>` |
| PDF | `pdf` | `<iframe>` |
| Vídeo | `mp4, webm, ogg, mov, mkv` | `<video controls>` |
| Audio | `mp3, wav, ogg, aac, flac` | `<audio controls>` |
| Otro | — | solo botón de descarga |

La URL se compone con `rootPath` (de `UserData['MainPathUrl']`) + ruta actual + nombre.

## 8. Transacciones

| Constante/método | Dónde se usa | Qué agrupa |
|---|---|---|
| `Base_transactionBegin()` | `archivosInstaller.php:67` | alta de permiso + ruta |
| `Base_transactionCommit()` | `archivosInstaller.php:108` | confirmación |
| `Base_transactionRollback()` | `archivosInstaller.php:114` (y dentro de `Base_installModule` y `Base_uninstallModule`) | reversión |
| `Base_inTransaction()` | `archivosInstaller.php:99` | detecta rollback interno del padre |

No hay transacciones en la operación normal del explorador: los cambios son de filesystem y no
requieren atomicidad de BD.

## 9. Restricciones no implementadas (observadas)

- El nombre de archivo subido **no** se deduplica con sufijo aleatorio: si existe, se rechaza
  (`FileUploader.php:362-365`).
- No hay límite de tamaño total por carpeta ni cuota de usuario (no se encontró en el código leído).
- No hay papelera ni recuperación: el borrado es definitivo (`StorageDriver::delete`/`deleteDirectory`).
