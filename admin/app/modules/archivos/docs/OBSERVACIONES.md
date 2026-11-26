# Observaciones técnicas — módulo `archivos`

Hallazgos obtenidos por **análisis estático** del código en su estado actual. No se ejecutó la
aplicación, ni el instalador, ni las pruebas. Cada hallazgo indica archivo y línea; nada se marca
como defecto sin evidencia en el código.

Clasificación usada:

- **Defecto confirmado**: la lectura del código demuestra que el comportamiento real difiere del
  esperado.
- **Inconsistencia confirmada**: dos piezas del sistema usan escalas o contratos distintos.
- **Riesgo**: el código carece de una defensa, pero la explotación depende de condiciones externas
  (datos preexistentes, permisos, configuración).

## Resumen

| ID | Tipo | Severidad | Tema | Estado |
|---|---|---|---|---|
| O-01 | Defecto confirmado | Crítica | Condición de acceso invertida en `listAll` | Abierto |
| O-02 | Inconsistencia confirmada | Alta | Umbrales 1/2/3 del explorador frente al catálogo 1..4 | Abierto |
| O-03 | Defecto confirmado | Alta (funcional) | `AccessScope` literal en el borrado del widget | Abierto |
| O-04 | Defecto confirmado | Alta (seguridad) | `deleteFile` no sanitiza el nombre del archivo | Abierto |
| O-05 | Riesgo | Media | Nombres insertados sin escapar en el DOM | Abierto |
| O-06 | Riesgo | Baja | La concesión caduca sin renovación ni aviso en la UI | Abierto |
| O-07 | Observación | Baja | `getArrLevel` se evalúa hasta tres veces por petición | Abierto |
| O-08 | Riesgo operativo | Baja | Driver local lanza excepción si falta `uploadFolder` | Abierto |

---

## O-01 — Condición de acceso invertida en `listAll`

**Tipo:** defecto confirmado · **Severidad:** crítica

**Archivo:** `admin/app/modules/archivos/controller/archivosListado.php`
**Líneas:** 36-44

```php
$scope = ScopeAccess::grant($f3, $this->controllerName, $this->getArrLevel($f3, $this->controllerName)['LevelAccess'] ?? 0);

if ($scope === '' || $this->getArrLevel($f3, $this->controllerName)['LevelAccess'] ?? 0 === 0) {
```

**Problema.** En PHP, `===` tiene mayor precedencia que `??` y `||` mayor que `??`. La condición se
evalúa como:

```php
($scope === '') || ( $nivel ?? (0 === 0) )
```

es decir, `($scope === '') || $nivel`, donde `$nivel` es el `LevelAccess` ya calculado.

**Evidencia.** Comprobación de la precedencia con el intérprete del propio servidor:

```text
$l=2, $s="x"  → bool(true)     // nivel 2: entra al if → 403
$l=0, $s="x"  → bool(false)    // nivel 0: NO entra → renderiza
$l=null,$s="x"→ bool(false)    // sin nivel: NO entra → renderiza
```

**Impacto.**

- Un usuario **sin** permiso (`LevelAccess = 0` o nulo) **sí** obtiene la vista. Los endpoints
  siguen denegando las operaciones, pero la pantalla se muestra y el `grant` de nivel 0 queda en
  sesión (comportamiento *fail-open* en la capa de vista).
- Un usuario **con** permiso (`LevelAccess` de 1 a 4) recibe **HTTP 403** y no puede usar el
  módulo. La pantalla queda inutilizable para los usuarios legítimos.

**Recomendación.** Calcular el nivel una sola vez y comparar explícitamente:

```php
$level = (int) ($this->getArrLevel($f3, $this->controllerName)['LevelAccess'] ?? 0);
$scope = ScopeAccess::grant($f3, $this->controllerName, $level);
if ($scope === '' || $level < 1) {
    $f3->error(403, '...');
    return;
}
```

**Verificación pendiente.** Confirmar en ejecución real (no realizada en este análisis) que el
403 afecta a los usuarios con nivel ≥ 1 y que la vista se abre con nivel 0.

---

## O-02 — Umbrales del explorador frente al catálogo de niveles del core

**Tipo:** inconsistencia confirmada · **Severidad:** alta

**Archivos y líneas:**

- Explorador (widget): `vendors/application/functions/UIWidgetsFileExplorer.php:90-91`
- Explorador (endpoint): `admin/app/modules/root_plataforma/controller/sistemaFuncionalidad.php:33-35`
- Catálogo del core: `admin/app/modules/installer/files/install.sql:802-805`

**Problema.** El explorador interpreta el nivel como una escala funcional propia, mientras que el
catálogo del core le asigna otro significado:

| Nivel | Catálogo `core_permisos_listado_level_limit` | Explorador (widget y endpoint) |
|---|---|---|
| 1 | Solo Ver | Ver / listar |
| 2 | Ver / Editar | Ver + **subir** + **crear carpeta** |
| 3 | Ver / Editar / Crear | Ver + subir + crear + **borrar** |
| 4 | Ver / Editar / Crear / Borrar | Igual que 3 |

**Evidencia en código.**

```text
UIWidgetsFileExplorer.php:90   $escrituraPermitida = ($AccessScope !== '') && ((int)$levelPermission >= 2);
UIWidgetsFileExplorer.php:91   $borradoPermitido   = ($AccessScope !== '') && ((int)$levelPermission >= 3);

sistemaFuncionalidad.php:33    private const NIVEL_VER       = 1;
sistemaFuncionalidad.php:34    private const NIVEL_ESCRITURA = 2;
sistemaFuncionalidad.php:35    private const NIVEL_BORRADO   = 3;

install.sql:803                (2, 'Ver / Editar', ...)
install.sql:804                (3, 'Ver / Editar / Crear', ...)
install.sql:805                (4, 'Ver / Editar / Crear / Borrar', ...)
```

**Impacto.**

- Un usuario con nivel **2** ("Ver / Editar" según el catálogo) puede **subir archivos y crear
  carpetas**, operaciones que el catálogo no le reconoce.
- Un usuario con nivel **3** ("Ver / Editar / Crear") puede **borrar archivos y carpetas**, cuando
  el catálogo reserva el borrado al nivel **4**.
- El nivel **4** no aporta nada adicional sobre el 3 en el explorador.

Es una divergencia de semántica de autorización: un administrador que asigne niveles confiando en
el catálogo obtiene permisos distintos de los esperados.

**Recomendación.** Unificar la escala. Si se mantiene el catálogo del core, el explorador debería
exigir 3 para escribir y 4 para borrar. Si se mantiene la escala 1/2/3, documentarla como escala
propia del explorador y no reutilizar los identificadores del catálogo. Cualquier cambio debe
ajustar a la vez widget, endpoint, pruebas y textos de ayuda.

**Nota.** El instalador asigna `idLevelLimit = 4` al permiso y a su ruta
(`archivosInstaller.php:82,165`), por lo que la pantalla nace con el nivel máximo; la diferencia se
manifiesta al asignar niveles menores por usuario.

---

## O-03 — `AccessScope` literal en las acciones de borrado del widget

**Tipo:** defecto confirmado · **Severidad:** alta (funcional, falla en cerrado)

**Archivo:** `vendors/application/functions/UIWidgetsFileExplorer.php`
**Líneas:** 1050 (`deleteFolder`), 1178 (`deleteFile`)

```php
formData.append("AccessScope", ".$AccessScope.");
```

**Problema.** La línea está dentro de un bloque JavaScript construido con una **cadena PHP entre
comillas simples**. En ese contexto, `'.$AccessScope.'` es la forma correcta de interpolar (así se
hace en las líneas 1003 y 1109); `".$AccessScope."` se envía como texto literal.

**Evidencia.** El valor que llega al servidor es `.$AccessScope.`. `ScopeAccess::normalizeScope()`
elimina todo lo que no sea `[A-Za-z0-9_-]` (`ScopeAccess.php:59-68`), de modo que el ámbito queda
como `AccessScope`, que nunca fue concedido. `ScopeAccess::check()` devuelve `false`
(`ScopeAccess.php:132-166`) y el endpoint responde:

```text
Response::fileData(false, 'No tiene permisos para realizar esta acción')
```

**Impacto.** Los botones de borrado de carpeta y de archivo **siempre fallan** desde la interfaz,
aunque el usuario tenga nivel 3 o 4. No es una escalada de privilegios: el fallo es en cerrado. La
operación solo funcionaría con una petición manual que envíe un `AccessScope` válido.

**Recomendación.** Sustituir ambas apariciones por `'.$AccessScope.'`. Añadir una prueba de humo
que verifique que el HTML generado contiene el ámbito concedido y no la cadena `$AccessScope`.

---

## O-04 — `deleteFile` no sanitiza el nombre del archivo

**Tipo:** defecto confirmado · **Severidad:** alta (seguridad)

**Archivos y líneas:**

- `admin/app/modules/root_plataforma/controller/sistemaFuncionalidad.php:267`
- `vendors/application/models/FileManager.php:164-173`
- `vendors/application/storage/LocalStorageDriver.php:56-64`

**Problema.** `FileExplorer_delFile()` pasa `$_POST['name']` directamente a `deleteFile()`:

```php
$delFile = $FileManager->deleteFile($_POST['name'], $subFolder);
```

`FileManager::deleteFile()` solo comprueba que no esté vacío y concatena:

```php
$rutaRelativa = ltrim($SIS_Carpeta . '/' . $SIS_File, '/');
return $this->storage->delete($rutaRelativa);
```

`LocalStorageDriver::delete()` concatena la ruta a la carpeta base y ejecuta `unlink()` sin
normalizar ni comprobar que el resultado permanezca dentro de `uploadFolder`.

**Impacto.** Un `name` como `../otro-archivo.php` (o con más `../`) permite **borrar archivos fuera
de la carpeta de subidas**, con los permisos del usuario del servidor web. Las operaciones de
carpeta sí sanitizan (`FileExplorer.php:116,169` usa `FilePathGuard::sanitizeFolderName`), lo que
hace la omisión más visible. La explotación requiere sesión autenticada, token CSRF válido
(`ControllerBase::beforeroute()` → `CsrfToken::guard()`) y una concesión de nivel ≥ 3; es decir,
un usuario interno con permiso de borrado, no un visitante anónimo.

**Recomendación.** Aplicar `FilePathGuard::sanitizeFileName()` a `$_POST['name']`, rechazar el
nombre si tras sanitizar queda vacío o contiene `..`/separadores, y añadir en el driver una
comprobación de contención (`realpath()` del destino dentro de `baseDir`) antes de `unlink()`.

---

## O-05 — Nombres insertados sin escapar en el DOM

**Tipo:** riesgo · **Severidad:** media

**Archivo:** `vendors/application/functions/UIWidgetsFileExplorer.php`
**Líneas:** 544-546 (cuadrícula), 626-636 (lista y `onclick`), 853-870 (breadcrumb)

**Problema.** Los nombres de archivo y los segmentos de ruta se interpolan en plantillas asignadas
a `innerHTML`:

```js
div.innerHTML = `
    <div class="file-icon">${getIcon(file)}</div>
    <div class="file-name">${file.name}</div>
`;
```

y en atributos `onclick` construidos por concatenación:

```js
? `deleteFolder(\'${file.name}\')`
: `deleteFile(\'${file.name}\')`
```

**Impacto.** Un nombre que contenga HTML o comillas podría ejecutar marcado o romper el manejador.
La subida normal sanitiza el nombre con `FilePathGuard::sanitizeFileName()`
(`FileUploader.php:275,320`), que reduce a `[A-Za-z0-9._-]`, por lo que el escenario requiere
archivos creados fuera de la aplicación (copias por FTP, migraciones, nombres heredados) o un
cambio futuro en esa sanitización. Por eso se clasifica como riesgo y no como defecto explotable
hoy.

**Recomendación.** Usar `textContent` para los nombres, `document.createElement` con
`addEventListener` en lugar de `onclick` en línea, y escapar los segmentos del breadcrumb.

---

## O-06 — La concesión caduca sin renovación ni aviso en la interfaz

**Tipo:** riesgo · **Severidad:** baja

**Archivo:** `vendors/application/security/ScopeAccess.php`
**Líneas:** 44-45 (`DEFAULT_TTL_MINUTES = 15`), 108-112 (cálculo de `Exp`), 155-157 (comprobación)

**Problema.** La concesión se emite al renderizar la vista y **no se renueva** en `check()`. Pasados
15 minutos, cualquier operación del explorador devuelve "No tiene permisos para realizar esta
acción", aunque el usuario siga trabajando en la misma pantalla y conserve su permiso real.

**Impacto.** Pérdida de operaciones y mensajes confusos; el usuario debe recargar la página para
obtener una concesión nueva. No hay implicación de seguridad: el fallo es en cerrado.

**Recomendación.** Renovar la concesión cuando `check()` la encuentra vigente (TTL deslizante) o
devolver un código específico que la UI traduzca a "sesión de explorador caducada, recargue la
página". Cualquier renovación debe mantener la validación de `UserID` y de vigencia.

---

## O-07 — `getArrLevel` se evalúa hasta tres veces por petición

**Tipo:** observación · **Severidad:** baja

**Archivo:** `admin/app/modules/archivos/controller/archivosListado.php`
**Líneas:** 36, 39, 55

**Problema.** El nivel se obtiene en el `grant`, otra vez en la condición y otra vez para la vista.
Además de repetir trabajo, la repetición permitió que la comparación de O-01 pasara desapercibida.

**Recomendación.** Calcular `$level` una vez y reutilizarlo en `grant`, en la comprobación y en
`UserAccess`.

---

## O-08 — El driver local lanza excepción si falta la carpeta de subidas

**Tipo:** riesgo operativo · **Severidad:** baja

**Archivos y líneas:**

- `vendors/application/storage/LocalStorageDriver.php:26-34`
- `admin/app/config/ConfigAPP.php:95`

**Problema.** El constructor lanza `RuntimeException("LocalStorageDriver: uploadFolder no existe: …")`
si el directorio configurado no existe. Ningún punto del explorador captura esa excepción, de modo
que una ruta mal configurada o una carpeta borrada convierte listado, subida y borrado en un error
500 sin mensaje funcional.

**Recomendación.** Validar la carpeta al instalar/desplegar y devolver un error controlado
(`Response::error` con mensaje comprensible) cuando el driver no pueda inicializarse.

---

## Observaciones neutrales (no son defectos)

| # | Observación | Evidencia |
|---|---|---|
| N-01 | El módulo no tiene tablas propias: solo escribe en `core_permisos_listado` y `core_permisos_listado_rutas` al instalarse. | `MODELO_DATOS.md`; `install.sql:773-828` |
| N-02 | La ruta de la pantalla no existe en ningún archivo de rutas: se registra en sesión desde la BD. Si el instalador no se ejecutó, la URL responde 404. | `userData.php:34-41`; `INSTALACION.md` |
| N-03 | El permiso se instala con `idLevelLimit = 4`, el máximo del catálogo. La granularidad real se define al asignar usuarios. | `archivosInstaller.php:82,165` |
| N-04 | El nivel nunca viaja desde el cliente: solo viaja el ámbito, y el endpoint lo contrasta con la concesión de sesión. | `sistemaFuncionalidad.php:60-82`; `ScopeAccess.php:132-166` |
| N-05 | El borrado de carpeta es recursivo por diseño y la UI lo advierte antes de ejecutar. | `FileExplorer.php:198`; `UIWidgetsFileExplorer.php:1032-1033` |

## Prioridad sugerida de corrección

1. **O-01** — sin él, los usuarios autorizados no pueden entrar y los no autorizados sí ven la
   pantalla.
2. **O-04** — borrado de archivos fuera del almacenamiento con permisos del servidor web.
3. **O-03** — el borrado desde la interfaz no funciona para nadie.
4. **O-02** — alinear la semántica de niveles antes de asignar permisos a usuarios reales.
5. **O-05**, **O-06**, **O-07**, **O-08** — endurecimiento y mantenimiento.

> Los ocho hallazgos se derivan de lectura de código. Ninguno se reprodujo en ejecución: este
> documento no sustituye a una prueba funcional ni a una auditoría de seguridad con explotación
> controlada.
