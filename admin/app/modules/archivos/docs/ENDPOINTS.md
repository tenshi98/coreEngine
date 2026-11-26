# Endpoints — módulo `archivos`

## 1. Criterio de confirmación

Solo se listan rutas **definidas explícitamente** en archivos de rutas o **registradas desde la
base de datos** por el instalador del módulo. No se deduce ninguna ruta a partir del nombre de un
método.

## 2. Ruta propia del módulo

| Acción/Ruta | Verbo | Tipo | Descripción | Parámetros | Respuesta |
|---|---|---|---|---|---|
| `/gestionDocumentacion/fileManager/listado/listAll` | GET | Vista | Pantalla del explorador | — | HTML página completa; `403` si no hay autorización |

**Definición:** no está escrita en un archivo de rutas. Se materializa en dos pasos:

1. El instalador la inserta en BD: `RutaWeb = gestionDocumentacion/fileManager/listado/listAll`,
   `RutaController = archivosListado->listAll`
   (`archivosInstaller.php:162-169`).
2. Al iniciar la sesión, `userData.php` recorre `SESSION.arrPermisos` y registra
   `$f3->route($Metodo.' /'.$RutaWeb, $RutaController)` (`admin/app/utils/userData.php:34-41`).

**Consecuencia:** para un usuario sin el permiso, la URL **no existe** en el router y F3 responde su
404 genérico. Evidencia de la prueba que lo comprueba: `archivosTesting.php:345-348`.

Entrada en el menú: `BASE . '/' . RutaWeb . '/listAll'`
(`admin/app/templates/user-header-menu-left.php:34`).

## 3. Endpoints del core que consume la pantalla

Definidos en `admin/app/utils/sistemaFuncionalidad.php:5-9`; se registran para todo usuario
autenticado que no esté en cambio de contraseña forzado (`admin/public/index.php:116-126`).

| Acción/Ruta | Verbo | Tipo | Descripción | Parámetros | Respuesta |
|---|---|---|---|---|---|
| `/core/fileExplorer/updateList/@route/@tipos/@path/@scope` | GET | AJAX (JSON) | Listado del contenido de una carpeta | `route` cifrado; `tipos` (`all` o lista); `path` (`/`→`ntn`, raíz `asdqwe`); `scope` (`archivosListado`) | JSON: arreglo de entradas; `403` JSON si `check(scope,1)` falla |
| `/core/fileExplorer/createFolder` | POST | AJAX (JSON) | Crear carpeta | `SubRoute`, `path`, `name`, `AccessScope` | `{"success":bool,"message":string}` (HTTP 200 siempre); `405` si no es POST |
| `/core/fileExplorer/uploadFile` | POST | AJAX (JSON, multipart) | Subir un archivo | `file`, `SubRoute`, `path`, `AccessScope` | `{"success":bool,"message":string}`; `405` si no es POST |
| `/core/fileExplorer/deleteFolder` | POST | AJAX (JSON) | Borrar carpeta y contenido | `SubRoute`, `path`, `name`, `AccessScope` | `{"success":bool,"message":string}`; `405` si no es POST |
| `/core/fileExplorer/deleteFile` | POST | AJAX (JSON) | Borrar archivo | `name`, `SubRoute`, `path`, `AccessScope` | `{"success":bool,"message":string}`; `405` si no es POST |

Controlador: `sistemaFuncionalidad` (`admin/app/modules/root_plataforma/controller/sistemaFuncionalidad.php`),
métodos `FileExplorer_updateView` (`:90`), `FileExplorer_createFolder` (`:121`),
`FileExplorer_uploadFile` (`:150`), `FileExplorer_delFolder` (`:216`), `FileExplorer_delFile` (`:245`).

### 3.1 Niveles exigidos

| Endpoint | Nivel mínimo | Constante |
|---|---|---|
| `updateList` | 1 | `NIVEL_VER` |
| `createFolder`, `uploadFile` | 2 | `NIVEL_ESCRITURA` |
| `deleteFolder`, `deleteFile` | 3 | `NIVEL_BORRADO` |

```text
Archivo: admin/app/modules/root_plataforma/controller/sistemaFuncionalidad.php
Líneas: 33-35
```

### 3.2 Formatos de respuesta

`Response::fileData($success, $message)` (`vendors/application/utils/Response.php:176-192`):

```json
{"success": true, "message": "..."}
```

`Response::error($message, $status, $data)` (`Response.php:49-74,123-125`):

```json
{"status": 403, "message": "...", "data": null}
```

`Response::direct($files)` (`Response.php:146-161`): arreglo JSON plano del listado.

## 4. Endpoints del instalador que afectan al módulo

| Acción/Ruta | Verbo | Tipo | Descripción | Parámetros | Respuesta |
|---|---|---|---|---|---|
| `/Core/plataforma/instalacion/resumen` | GET | Vista | Lista módulos con `ListDataModule()` | — | HTML |
| `/Core/plataforma/instalacion/resumenUpdate` | GET | Vista parcial | Refresco del listado | — | HTML parcial |
| `/Core/plataforma/instalacion/checkModuleData/@Controller` | GET | AJAX | Rutas del instalador vs BD | `Controller` | ⚠️ Pendiente por confirmar formato exacto |
| `/Core/plataforma/instalacion/checkModuleBBDD/@Controller` | GET | AJAX | Rutas de BD vs instalador | `Controller` | ⚠️ Pendiente por confirmar formato exacto |
| `/Core/plataforma/instalacion/installModule` | PUT | Acción de datos | Ejecuta `archivosInstaller->InstallModule()` | `Controller=archivosInstaller` (cuerpo `PUT`) | `Response::success(true)` o `500` |
| `/Core/plataforma/instalacion/updateModule` | PUT | Acción de datos | Reejecuta `InstallModule()` | ídem | ídem |
| `/Core/plataforma/instalacion/uninstallModule` | PUT | Acción de datos | Ejecuta `UninstallModule()` | ídem | ⚠️ Pendiente por confirmar |

Definición: `admin/app/utils/userAdmin.php:211-217`.

## 5. Endpoints de testing que ejercitan el módulo

| Acción/Ruta | Verbo | Tipo | Descripción | Parámetros | Respuesta |
|---|---|---|---|---|---|
| `/Core/plataforma/testeos/resumen` | GET | Vista | Lista suites por módulo | — | HTML |
| `/Core/plataforma/testeos/executeTest` | POST | AJAX | Ejecuta un método de prueba | módulo + prueba | JSON de resultados |
| `/Core/plataforma/testeos/executeAllTests` | POST | AJAX | Ejecuta toda la suite | módulo | JSON de resultados |

Definición: `admin/app/utils/userAdmin.php:223-226`.

## 6. Pantalla de muestra del widget (otro módulo)

| Acción/Ruta | Verbo | Tipo | Descripción |
|---|---|---|---|
| `/Core/Widgets/fileExplorer` | GET | Vista | Renderiza el widget con opciones fijas (`coreWidgets->fileExplorer`) |

Definición: `admin/app/utils/userAdmin.php:43`. **No pertenece al módulo `archivos`**; se documenta
porque usa la misma pieza de UI y puede confundirse al auditar.

## 7. Rutas no encontradas

- No hay rutas propias de tipo API REST ni endpoints internos definidos dentro del módulo.
- No existe archivo `routes.php`, `routes.ini` ni `mcp.php` en `admin/app/modules/archivos/`.
- ⚠️ Pendiente por confirmar cualquier ruta adicional registrada por terceros sobre
  `archivosListado` en la base de datos de un entorno concreto.
