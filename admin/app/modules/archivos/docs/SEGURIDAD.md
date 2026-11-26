# Seguridad — módulo `archivos`

Alcance: mecanismos que protegen la pantalla del explorador y sus endpoints. Todos los hallazgos se
basan en lectura de código; no se ejecutó ninguna petición.

## 1. Modelo de autorización

El módulo separa **quién concede** de **quién valida**:

```mermaid
sequenceDiagram
    participant U as Usuario
    participant C as archivosListado::listAll
    participant S as ScopeAccess (sesión)
    participant W as Widget (navegador)
    participant E as sistemaFuncionalidad->FileExplorer_*

    U->>C: GET /gestionDocumentacion/fileManager/listado/listAll
    C->>C: getArrLevel('archivosListado')
    C->>S: grant('archivosListado', nivel)
    C-->>U: HTML + widget (AccessScope = 'archivosListado')
    U->>W: interacción
    W->>E: GET/POST con AccessScope (sin nivel)
    E->>S: check(scope, nivelMinimo)
    S-->>E: true / false
    E-->>W: JSON o 403
```

- **El nivel nunca viaja por el cliente.** Vive en `SESSION.arrScopeAccess`
  (`ScopeAccess.php:103-114`).
- **El `AccessScope` del cliente solo selecciona una concesión**; no puede crearla ni elevarla
  (`ScopeAccess.php:132-147`).
- **Fail-closed:** ámbito vacío, no normalizable, sin concesión, de otro usuario o vencido → `false`
  (`ScopeAccess.php:136-165`).
- **Registro de intentos denegados** en auditoría (`sistemaFuncionalidad.php:69-73`).

### Umbrales por operación

```text
Archivo: admin/app/modules/root_plataforma/controller/sistemaFuncionalidad.php
Líneas: 33-35
```

```php
private const NIVEL_VER       = 1;
private const NIVEL_ESCRITURA = 2;   // subir archivos y crear carpetas
private const NIVEL_BORRADO   = 3;   // eliminar archivos y carpetas
```

## 2. `getArrLevel()` y datos de usuario

```text
Archivo: vendors/application/controller/ControllerFiles.php
Líneas: 74-93 (getUserData), 119-139 (getArrLevel)
```

| Elemento | Origen | Uso en el módulo |
|---|---|---|
| `UserData` | `SESSION.DataInfo` (incluye `MainPathUrl`, `UserID`) | `archivosListado.php:54`; URL base del explorador |
| `UserAccess` | `SESSION.arrLevel['archivosListado']` | `archivosListado.php:55`; `LevelAccess` → widget |
| `LevelAccess` | `usuarios_listado_permisos.idLevelLimit` | base de la concesión del ámbito |
| `RouteAccess` | `core_permisos_listado.RutaWeb` | no usado por el módulo; usado por otras pantallas |

Ambos métodos devuelven arreglo vacío ante datos ausentes o mal tipados; no lanzan excepción
(`ControllerFiles.php:82-91,122-137`).

## 3. Cifrado de identificadores y rutas

```text
Archivo: vendors/application/functions/FunctionsSecurityCodification.php
Líneas: 305-360
```

- Algoritmo: **AES-256-CBC** con clave `hash('sha256', ConfigToken::ENCODE_KEYS['KEY_4'])` y **IV
  aleatorio por operación** antepuesto al ciphertext (línea 330).
- Salida **Base64 URL-safe** (sin `+`, `/`, `=`), apta para segmentos de ruta.
- Acciones permitidas: `encrypt`, `decrypt`; entradas vacías se rechazan (líneas 309-316).
- Uso en este módulo: cifrar la subruta base antes de publicarla en el HTML
  (`UIWidgetsFileExplorer.php:76-77`) y descifrarla en el servidor
  (`FileExplorer.php:288-292`). Si el descifrado falla, se navega a la raíz segura.

La ruta base **no** se expone en claro: la suite comprueba que la URL de listado no contiene
`updateList/fileExplorer/` (`archivosTesting.php:449-454`).

## 4. CSRF

- `ControllerFiles::beforeroute()` ejecuta `CsrfToken::guard($f3)` en cada ruta despachada
  (`ControllerFiles.php:47-52`); el guard publica `CSRF_TOKEN` en la vista y valida los métodos de
  escritura (`CsrfToken.php:200-234`).
- El widget envía el token en la cabecera `X-CSRF-Token` en las cuatro operaciones POST
  (`UIWidgetsFileExplorer.php:1010, 1055, 1122, 1183`).
- Un fallo de CSRF produce **HTTP 419** con `{"csrf": true, "Token": …}`
  (`CsrfToken.php:219-233`).

## 5. Defensa frente a path traversal

| Capa | Medida | Evidencia |
|---|---|---|
| Sanitización de rutas | `rawurldecode` + eliminación de `..` + whitelist `[a-zA-Z0-9/-_]` | `FilePathGuard.php:32-41` |
| Sanitización de nombres de carpeta | whitelist `[a-zA-Z0-9_-]` (sin `/`) | `FilePathGuard.php:57-63` |
| Sanitización de nombres de archivo | `basename()` + whitelist `[a-zA-Z0-9._-]` | `FilePathGuard.php:79-90` |
| Seguro final del explorador | si la ruta combinada contiene `..`, vuelve a la base | `FileExplorer.php:325-327` |
| Bloqueo de raíz | ruta vacía tras normalizar → rechazo | `FileExplorer.php:193-195`; `LocalStorageDriver.php:136-138` |
| Nombre que colapsa a vacío | rechazo explícito con mensaje por causa | `FileExplorer.php:122-124,175-181` |

La suite cubre `../../etc/passwd`, `%2e%2e%2f`, `..././` y nombres con espacios
(`archivosTesting.php:524-557`), además del borrado con nombre vacío sobre subruta controlada
(`archivosTesting.php:924-1054`).

## 6. Validación de contenido subido

| Control | Implementación |
|---|---|
| Extensión prohibida | `FilePolicy::forbiddenExtension` (`FilePolicy.php:291`) |
| Nombre sensible / archivo oculto | `FilePolicy::excludedName` (`FilePolicy.php:306`) |
| MIME real con `finfo`, no el header | `FileInspector::realMimeType` usado en `FileUploader.php:129` |
| Extensión final derivada del MIME | `FileUploader.php:312-322` |
| Anti doble extensión | `FileUploader.php:411-414` |
| Peso máximo | `FileUploader.php:138-142` |
| No sobrescritura | `FileUploader.php:362-365` |

## 7. Exposición de datos en el HTML/JS

- `Route` (subruta cifrada) y `AccessScope` se filtran con `preg_replace` antes de entrar en el
  script (`UIWidgetsFileExplorer.php:87-88`).
- `SubRoute` y `rootPath` se incrustan con `json_encode(..., JSON_HEX_TAG|APOS|QUOT|AMP)`
  (`UIWidgetsFileExplorer.php:94-95`).
- Los nombres de archivo se insertan en plantillas JS con `${file.name}`; el render ocurre en el DOM
  del navegador (`UIWidgetsFileExplorer.php:626-642`). No se encontró escapado explícito de
  `file.name` en ese punto: ver riesgo §9.3.

## 8. Permisos del sistema de archivos y `.htaccess`

- Las cinco carpetas del módulo (`raíz`, `controller`, `views`, `installer`, `testing`) contienen
  `.htaccess` con `deny from all`, lo que impide servirlas por HTTP aunque el `AUTOLOAD` las
  incluya desde PHP (`archivosTesting.php:165-181`).
- La carpeta de subidas queda bajo `public/upload/`, fuera del árbol del módulo
  (`ConfigAPP.php:95`).

## 9. Vulnerabilidades observables (análisis estático)

### 9.1. Ámbito de borrado enviado como literal (defecto funcional con efecto de seguridad)

```text
Archivo: vendors/application/functions/UIWidgetsFileExplorer.php
Líneas: 1050 (deleteFolder), 1178 (deleteFile)
```

El código queda dentro de una cadena PHP de comillas simples:

```php
formData.append("AccessScope", ".$AccessScope.");
```

La interpolación solo ocurre con `'.$AccessScope.'`; aquí el texto `. $AccessScope .` se envía
literal. `ScopeAccess::normalizeScope()` lo reduce a `AccessScope`, ámbito sin concesión → **toda
operación de borrado desde la interfaz se deniega** con «No tiene permisos para realizar esta
acción». Impacto: disponibilidad funcional del borrado; no permite escalada.

### 9.2. `deleteFile()` no sanitiza el nombre del archivo

```text
Archivo: vendors/application/models/FileManager.php
Líneas: 164-174
```

`$SIS_Carpeta` viene saneada por el endpoint (`sistemaFuncionalidad.php:263-264`), pero `$SIS_File`
llega de `$_POST['name']` sin `FilePathGuard::sanitizeFileName`. `LocalStorageDriver::delete()`
concatena la ruta sin normalizar (`LocalStorageDriver.php:56-65`). Un usuario con nivel 3 podría
intentar rutas con `..` fuera de la base de subidas. Riesgo **potencial** (no explotado en las
pruebas del módulo, que solo borran archivos de sus carpetas temporales). ⚠️ Pendiente por confirmar
el impacto real con una prueba controlada.

### 9.3. Inserción de nombres en el DOM del navegador

```text
Archivo: vendors/application/functions/UIWidgetsFileExplorer.php
Líneas: 626-642 (renderList), 461-500 (renderGrid)
```

Los nombres provienen del servidor, que ya filtra extensiones y nombres sensibles, pero no se aplica
escapado HTML explícito antes de `innerHTML`. Un nombre con marcado (p. ej. `<img onerror=…>`) podría
inyectarse si supera los filtros del servidor. Riesgo **potencial**.

### 9.4. Ventana de validez de la concesión

La concesión caduca a los 15 minutos (`ScopeAccess.php:45`). Si el usuario revoca permisos en BD o
queda sin nivel, la pantalla abierta sigue mostrando los botones hasta que caduque la concesión o se
recargue la vista; el endpoint, en cambio, valida contra la concesión vigente. Comportamiento
documentado en el propio código (`ScopeAccess.php:19-28`).

### 9.5. Lista blanca de MIME en almacenamiento remoto

La inspección por «magic bytes» solo se ejecuta con `uploadServer = local`
(`FileExplorer.php:221,247-265`). En S3/GCS el filtrado del listado depende solo de nombres y
extensiones. El proyecto usa `local` por defecto (`ConfigAPP.php:88`), por lo que hoy no aplica.

## 10. Controles ausentes (observados)

- No hay registro de auditoría de operaciones exitosas del explorador (solo de denegaciones CSRF y
  AUTHZ).
- No se aplica cuota ni límite de espacio por usuario.
- No se valida el `UserID` contra la BD en cada operación: se confía en la sesión y en el TTL de la
  concesión.
