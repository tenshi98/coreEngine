# Flujos funcionales — módulo `archivos`

Formato: `Vista → Acción → Servicio → Tabla/almacén`. Todos los flujos se deducen del código; no se
ejecutaron.

## 1. Acceso a la pantalla

| Elemento | Valor |
|---|---|
| Objetivo | Renderizar el explorador para un usuario autorizado |
| Punto de entrada | `GET /gestionDocumentacion/fileManager/listado/listAll` |
| Definición de la ruta | Dinámica, desde `SESSION.arrPermisos` → `admin/app/utils/userData.php:34-41` |
| Controlador / método | `archivosListado->listAll` |
| Parámetros | ninguno |
| Servicios | `ScopeAccess::grant`, `getArrLevel`, `getUserData`, `returnRutaVista`, `showVista` |
| Tablas | lectura indirecta de la sesión (poblada desde `core_permisos_*` al iniciar sesión) |
| Resultado | HTML de página completa (`user-header.php` + vista + `user-footer.php`) |
| Errores | `403 Acceso denegado: autorización insuficiente…` si no hay ámbito o falta `LevelAccess` |

```mermaid
sequenceDiagram
    participant N as Navegador
    participant F3 as Router F3
    participant C as archivosListado
    participant S as ScopeAccess
    participant V as archivosListado-List.php
    N->>F3: GET .../listado/listAll
    F3->>C: beforeroute (CsrfToken::guard)
    F3->>C: listAll($f3)
    C->>S: grant('archivosListado', getArrLevel()['LevelAccess'] ?? 0)
    alt scope vacío o nivel ausente
        C-->>N: HTTP 403
    else autorizado
        C->>V: showVista(1, ruta)
        V-->>N: HTML + widget
    end
```

Evidencia: `archivosListado.php:28-65`; `ControllerFiles.php:47-52,185-225`.

## 2. Listado y navegación de carpetas

| Elemento | Valor |
|---|---|
| Objetivo | Pintar el contenido de una carpeta |
| Punto de entrada | `GET /core/fileExplorer/updateList/{route}/{tipos}/{path}/{scope}` |
| Controlador / método | `sistemaFuncionalidad->FileExplorer_updateView` |
| Parámetros | `route` (subruta cifrada, aquí siempre el cifrado de `fileExplorer`), `tipos` (`all`), `path` (ruta con `/`→`ntn`, raíz→`asdqwe`), `scope` (`archivosListado`) |
| Validaciones | `ScopeAccess::check(scope, 1)`; descifrado de `route`; `sanitizePath`; seguro de `..` |
| Servicios | `FileManager::fileExplorer` → `FileExplorer::fileExplorer` → `FilePolicy`, `FileInspector`, `StorageDriver::listDirectory` |
| Almacén | `public/upload/<ruta descifrada>/<path>` |
| Resultado | JSON: arreglo de `{name, type, size, date, …}` |
| Errores | `403` JSON `{"message":"No tiene permisos para acceder al explorador de archivos"}`; lista vacía si la ruta no descifra |

Secuencia de datos:

```text
widget.loadFiles(path)
  → sanitizePath (quita "..")
  → path.replace("/", "ntn") o "asdqwe"
  → GET /core/fileExplorer/updateList/<Route cifrado>/all/<path>/<AccessScope>
  → requireScope(1)
  → FileManager::fileExplorer()
      → resolveExplorerRelativePath()  (descifra route + sanitiza path)
      → FilePolicy::allowedMimes('word,excel,powerpoint,pdf,image,txt,zip,video,music')
      → storage.listDirectory(ruta)
      → filterAndBuildFileList() (nombres, carpetas, extensiones, MIME real)
  → files.filter(isAllowed) en cliente
  → render() / renderBreadcrumb()
```

Evidencia: `UIWidgetsFileExplorer.php:322-434`; `sistemaFuncionalidad.php:90-116`;
`FileExplorer.php:75-92,218-272,284-330`; `FilePolicy.php:260-280`.

## 3. Crear carpeta

| Elemento | Valor |
|---|---|
| Objetivo | Crear una carpeta hija de la carpeta actual |
| Punto de entrada | `POST /core/fileExplorer/createFolder` |
| Controlador / método | `sistemaFuncionalidad->FileExplorer_createFolder` |
| Parámetros (`FormData`) | `SubRoute` (subruta base), `path` (carpeta actual), `name` (nombre), `AccessScope` |
| Validaciones | verbo POST; `check(scope, 2)`; `name` no vacío; `sanitizeFolderName` no vacío; `sanitizePath` de `SubRoute`/`path` |
| Servicios | `FileManager::createFolder` → `FileExplorer::createFolder` → `StorageDriver::createDirectory` |
| Almacén | `public/upload/fileExplorer/<path>/<name>` |
| Resultado | `{"success":true,"message":"Carpeta creada correctamente"}` |
| Errores | `405` si no es POST; `{"success":false,"message":"No tiene permisos para realizar esta acción"}`; `Nombre no definido`; `Nombre de carpeta inválido`; `La carpeta ya existe` |

Diálogo en cliente: `Swal.fire` pide el nombre, valida no vacío y recarga el listado
(`UIWidgetsFileExplorer.php:977-1025`). El botón solo existe con nivel ≥ 2.

## 4. Subir archivo

| Elemento | Valor |
|---|---|
| Objetivo | Guardar un archivo en la carpeta actual |
| Punto de entrada | `POST /core/fileExplorer/uploadFile` (multipart) |
| Controlador / método | `sistemaFuncionalidad->FileExplorer_uploadFile` |
| Parámetros | `file` (`$_FILES`), `SubRoute`, `path`, `AccessScope` |
| Validaciones | verbo POST; `check(scope, 2)`; existencia de `$_FILES['file']`; `validateFiles` (RN-26…RN-32) |
| Servicios | `FileManager::validateFiles` → `FileUploader::validateFiles`; luego `FileManager::uploadFile` → `FileUploader::uploadFile` → `StorageDriver::upload` |
| Almacén | `public/upload/fileExplorer/<path>/<nombre con extensión del MIME real>` |
| Resultado | `{"success":true,…}` y recarga del listado |
| Errores | `No hay archivo`; mensajes de `validateFiles` (uno por archivo); `405` si no es POST; 403 JSON del ámbito |

```mermaid
flowchart TD
    A[Selección de archivo] --> B[POST uploadFile]
    B --> C{POST y ámbito nivel 2}
    C -- no --> Z[403/405]
    C -- sí --> D{¿Existe $_FILES['file']?}
    D -- no --> E[No hay archivo]
    D -- sí --> F[validateFiles]
    F -->|falla| G[mensaje de validación]
    F -->|ok| H[uploadFile: MIME real, extensión derivada, no sobrescribir]
    H --> I[storage.upload]
    I --> J[success true + loadFiles]
```

Evidencia: `UIWidgetsFileExplorer.php:1103-1153`; `sistemaFuncionalidad.php:150-211`;
`FileUploader.php:74-162,292-384`.

## 5. Borrar carpeta

| Elemento | Valor |
|---|---|
| Objetivo | Eliminar una carpeta y su contenido |
| Punto de entrada | `POST /core/fileExplorer/deleteFolder` |
| Controlador / método | `sistemaFuncionalidad->FileExplorer_delFolder` |
| Parámetros | `SubRoute`, `path`, `name`, `AccessScope` |
| Validaciones | verbo POST; `check(scope, 3)`; `name` no vacío; no colapsar a vacío; raíz protegida |
| Servicios | `FileManager::deleteFolder` → `FileExplorer::deleteFolder` → `StorageDriver::deleteDirectory` |
| Almacén | borrado recursivo de `public/upload/fileExplorer/<path>/<name>` |
| Resultado | `{"success":true,"message":"…"}` + aviso de éxito y recarga |
| Errores | `403` del ámbito; `Nombre de carpeta no definido`; `No se permite eliminar la carpeta raíz`; `Nombre de carpeta inválido` |

> ⚠️ El parámetro `AccessScope` de esta operación se envía como literal inválido desde el widget
> (`UIWidgetsFileExplorer.php:1050`), por lo que en la práctica el endpoint responde 403. Ver
> [Observaciones](OBSERVACIONES.md) §O-03.

## 6. Borrar archivo

| Elemento | Valor |
|---|---|
| Objetivo | Eliminar un archivo |
| Punto de entrada | `POST /core/fileExplorer/deleteFile` |
| Controlador / método | `sistemaFuncionalidad->FileExplorer_delFile` |
| Parámetros | `name`, `SubRoute`, `path`, `AccessScope` |
| Validaciones | verbo POST; `check(scope, 3)`; `name` no vacío (en `FileManager`) |
| Servicios | `FileManager::deleteFile` → `StorageDriver::delete` |
| Almacén | `public/upload/fileExplorer/<path>/<name>` |
| Resultado | `{"success":true,"message":true}` |
| Errores | `El archivo no se ha eliminado en el servidor`; 403 del ámbito (afectado por el literal de §5) |

Evidencia: `UIWidgetsFileExplorer.php:1157-1227`; `sistemaFuncionalidad.php:245-285`;
`FileManager.php:164-174`.

## 7. Previsualizar y descargar

| Elemento | Valor |
|---|---|
| Objetivo | Mostrar el contenido del archivo en un modal y permitir descarga |
| Punto de entrada | Doble clic en una tarjeta/fila (`openItem`) |
| Controlador | ninguno: resolución en cliente |
| Servicios | `preview(file)`, `getIcon(file)`, `formatSize(bytes)`, `normalizarURL(path)` |
| Almacén | URL pública del archivo (`rootPath` + ruta actual + nombre) |
| Resultado | Modal con `<img>`, `<iframe>` (PDF), `<video>` o `<audio>`; siempre botón «Descargar» |
| Errores | No hay manejo de error de carga de la URL; si el archivo no es accesible, el `<img>`/`<iframe>` queda vacío |

Evidencia: `UIWidgetsFileExplorer.php:811-833,1237-1300`.

## 8. Instalación y desinstalación

Ver [INSTALACION](INSTALACION.md). Resumen del flujo:

```text
Pantalla de módulos (root_plataforma)
  → GET /Core/plataforma/instalacion/resumen → archivosInstaller::ListDataModule()
  → PUT /Core/plataforma/instalacion/installModule  → archivosInstaller::InstallModule()
  → PUT /Core/plataforma/instalacion/uninstallModule → archivosInstaller::UninstallModule()
```

Evidencia: `admin/app/utils/userAdmin.php:211-217`; `sistemaInstalacion.php:354-388,479`.

## 9. Errores transversales

| Situación | Resultado observable |
|---|---|
| Sesión sin `SESSION.DataInfo` | `getUserData()` devuelve `[]`; la vista recibe `rootPath` vacío y el widget aborta con alerta «No ha ingresado el rootPath.» (`UIWidgetsFileExplorer.php:68`) |
| `BASE` vacío | el widget aborta con «No ha ingresado el BASE.» (`:67`) |
| `Route` vacío | el widget aborta con «No ha ingresado el Route.» (`:69`) |
| Concesión vencida | el endpoint responde 403 JSON; el JS lanza «Sin acceso al explorador de archivos» (`:375-377`) |
| Token CSRF inválido | HTTP 419 con `csrf: true` |
