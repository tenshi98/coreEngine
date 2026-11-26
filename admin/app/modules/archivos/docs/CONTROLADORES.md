# Controladores del módulo `archivos`

Dos controladores:

| Clase | Archivo | Padre | Uso |
|---|---|---|---|
| `archivosListado` | `admin/app/modules/archivos/controller/archivosListado.php` | `ControllerFiles` | Pantalla del explorador |
| `archivosInstaller` | `admin/app/modules/archivos/installer/archivosInstaller.php` | `ControllerInstaller` | Alta/baja del permiso y la ruta |

La suite `archivosTesting` (que extiende `ControllerBase`) se documenta en
[Testing](TESTING.md).

---

## 1. `archivosListado`

```text
Archivo: admin/app/modules/archivos/controller/archivosListado.php
Líneas: 5-67
```

### 1.1 Ficha

- **Clase padre:** `ControllerFiles` (`vendors/application/controller/ControllerFiles.php:5`).
- **Responsabilidad:** conceder el ámbito de autorización del explorador, preparar los datos de la
  página y renderizar la vista. No ejecuta operaciones sobre ficheros ni consulta la BD.
- **Constructor:** sin argumentos; solo fija `$this->controllerName = 'archivosListado'` y llama a
  `parent::__construct()` (líneas 15-20). No inyecta conexión de BD, a diferencia de los CRUD.
- **Herencia de seguridad:** `ControllerFiles::beforeroute()` ejecuta `CsrfToken::guard($f3)` en cada
  despacho del router (`ControllerFiles.php:47-52`).

### 1.2 Dependencias

| Dependencia | Uso | Línea |
|---|---|---|
| `ControllerFiles` | sesión, niveles, render | 5, 19 |
| `ScopeAccess` | `grant()` del ámbito | 36 |
| `ConfigAPP::SOFTWARE` | metadatos de página | 51-52 |
| `UIWidgetsCommon` | instancia para el widget común | 57 |
| `UIWidgetsFileExplorer` | instancia del widget del explorador | 58 |
| `getUserData()`, `getArrLevel()`, `showVista()`, `returnRutaVista()` | heredados de `ControllerFiles` | 54-55, 63 |

### 1.3 Métodos

#### Vistas

**`listAll($f3)` — público** (`líneas 28-65`)

| Aspecto | Detalle |
|---|---|
| Parámetros | `$f3` (instancia Fat-Free) |
| Retorno | `void` (emite HTML o error 403) |
| Validaciones | `ScopeAccess::grant()` debe devolver ámbito no vacío **y** `LevelAccess` distinto de 0 |
| Error | `$f3->error(403, 'Acceso denegado: autorización insuficiente para acceder al explorador de archivos.')` y `return` |
| Tablas afectadas | ninguna |
| Transacciones | ninguna |
| Respuesta | HTML de página completa (`showVista(1, …)`) |

Pasos exactos:

1. `$scope = ScopeAccess::grant($f3, 'archivosListado', $this->getArrLevel($f3, 'archivosListado')['LevelAccess'] ?? 0)` (línea 36).
2. Gate: si `$scope === ''` o el nivel es 0 → `error(403)` y salir (líneas 39-44).
3. `$f3->data` con `PageTitle`/`PageDescription` = `Explorador Archivos`, `PageAuthor`/`PageKeywords`
   = `ConfigAPP::SOFTWARE['SoftwareName']`, `UserData`, `UserAccess`, `Fnc_WidgetsCommon`,
   `Fnc_WidgetsFileExplorer` (líneas 47-59).
4. `showVista(1, returnRutaVista(__DIR__, 'app').'/archivosListado-List.php')` (línea 63).

> Nota de precedencia en la línea 39: `??` tiene menor precedencia que `===`, así que la expresión
> se evalúa como `$nivel ?? (0 === 0)`, es decir `$nivel ?? true`. Efectos reales:
> - clave `LevelAccess` ausente → el operando derecho es `true` → **403**;
> - `LevelAccess = 0` → el valor `0` es falsy → **no** se deniega y la pantalla se renderiza;
> - `LevelAccess >= 1` → se permite el render.
>
> Como `ScopeAccess::grant()` nunca devuelve cadena vacía para un ámbito válido, la comprobación de
> nivel 0 anunciada en el comentario del código no se cumple: el usuario sin nivel ve el HTML, pero
> todas las llamadas a los endpoints se le deniegan en `ScopeAccess::check()`. Ver
> [Observaciones](OBSERVACIONES.md) §O-01.

#### Acciones de datos

No existen. La suite lo verifica: no debe haber `Insert`, `Update`, `Delete` ni `DelFiles`
(`archivosTesting.php:234-241`).

---

## 2. `archivosInstaller`

```text
Archivo: admin/app/modules/archivos/installer/archivosInstaller.php
Líneas: 5-186
```

### 2.1 Ficha

- **Clase padre:** `ControllerInstaller` (`vendors/application/controller/ControllerInstaller.php:19`).
- **Responsabilidad:** declarar el permiso del módulo, instalar/desinstalar la fila en BD y reportar
  si el módulo está instalado.
- **Constructor:** crea `Database::getSQLConnection(ConfigDataBase::MySQL_ADMIN)`, `QueryBuilder` y
  `CheckData`, fija `controllerName = 'archivosInstaller'` y los pasa al padre (líneas 15-24).

### 2.2 Métodos

**`ListDataModule()` — público** (`32-54`)

- Devuelve el descriptor que consume la pantalla de instalación:
  `Nombre`, `Descripcion`, `Controller`, `countPermisos`.
- `countPermisos` = `1` si `GetCountDataModule()` devuelve un número distinto de 0; `0` si no
  (líneas 36-40).
- `Nombre` = `Módulo de Gestión de Documentación`; `Descripcion` = `Módulo para gestionar los
  archivos y documentos`.
- Tablas: solo lectura indirecta sobre `core_permisos_listado_rutas` (vía
  `Base_getCountDataModule`).

**`InstallModule()` — público** (`59-123`)

| Aspecto | Detalle |
|---|---|
| Parámetros | ninguno |
| Transacción | `Base_transactionBegin()` (67) / `Base_transactionCommit()` (108) / `Base_transactionRollback()` (114) |
| Escrituras | `core_permisos_listado` (1 fila) y `core_permisos_listado_rutas` (1 fila) vía `Base_installModule()` |
| Idempotencia | `Base_installModule` busca por `RutaWeb + RutaController` y reutiliza si existe (`ControllerInstaller.php:596-617`) |
| Retorno | `true` si commit OK; `false` si la transacción ya no está activa (99-102) o si el commit falla (112-117) |

Permiso declarado (líneas 76-85):

| Campo | Valor | Verificable |
|---|---|---|
| `idPermisosCat` | `7` (Gestión Documentación) | Sí: `install.sql:764` |
| `idEstado` | `1` (activo) | Sí: `core_permisos_listado.idEstado` se filtra por 1 en `PermissionService` |
| `idTipo` | `4` | ⚠️ Pendiente por confirmar (no hay tabla ni seed `core_permisos_tipo` en `install.sql`) |
| `Nombre` | `Gestor de Archivos` | Sí |
| `Descripcion` | `Permite administrar los archivos` | Sí |
| `idLevelLimit` | `4` (Ver/Editar/Crear/Borrar) | Sí: `install.sql:805` |
| `RutaWeb` | `gestionDocumentacion/fileManager/listado` | Sí |
| `RutaController` | `archivosListado` | Sí |

**`UninstallModule()` — público** (`128-134`)

- Delega en `Base_uninstallModule('archivosListado')`.
- Borra las filas de `usuarios_listado_permisos`, `core_permisos_listado` y
  `core_permisos_listado_rutas` cuyo controlador sea `archivosListado`
  (`ControllerInstaller.php:794-800`). No borra tablas porque el módulo no pasa `$listTables`.
- Retorno: `true`/`false` según `Base_uninstallModule`.

**`GetCountDataModule()` — público** (`139-145`)

- Devuelve `Base_getCountDataModule('archivosListado')`: cuenta filas de
  `core_permisos_listado_rutas` con `Controller IN ('archivosListado')`
  (`ControllerInstaller.php:891-927`).

**`listRouteModule(int $type, mixed $permisosID): array` — público** (`150-157`)

- Obtiene la definición de rutas con `getRouteDefinitions($type)` e inyecta `idPermisos` en cada
  una. Es el método que `Base_installModule` invoca por convención (`ControllerInstaller.php:648-649`).

**`getRouteDefinitions(int $type): array` — público** (`162-169`)

Devuelve, para `$type === 1`:

| Campo | Valor |
|---|---|
| `idMetodo` | `1` (GET; `install.sql:841-842`) |
| `RutaWeb` | `gestionDocumentacion/fileManager/listado/listAll` |
| `RutaController` | `archivosListado->listAll` |
| `Descripcion` | `Permite visualizar los archivos` |
| `idLevelLimit` | `4` |
| `Controller` | `archivosListado` |

Para cualquier otro `$type` devuelve `[]`.

**`RutaController()` — privado** (`174-183`)

- Retorna la constante de facto del módulo: `'archivosListado'`. Se usa como clave de
  `SESSION.arrLevel`, de `core_permisos_listado.RutaController` y de `ScopeAccess`.

### 2.3 Validaciones del instalador

El padre aplica `dataCheck_1()` y `dataCheck_2()` antes de insertar
(`ControllerInstaller.php:937-972` y `977-1010`):

- Permiso: `ValidarNumero`/`ValidarEntero` sobre `idPermisosCat,idEstado,idTipo,idLevelLimit`;
  longitud mínima 3 en `Nombre` y `Descripcion`; máximo 120 en `Nombre`; palabras censuradas en
  ambos.
- Ruta: `ValidarNumero`/`ValidarEntero` sobre `idPermisos,idMetodo,idLevelLimit`; longitud mínima 3
  en `Descripcion`; palabras censuradas en `Descripcion`.
- Unicidad: `Nombre-RutaWeb-RutaController` para el permiso y `RutaWeb-RutaController` para la ruta.

No se encontró evidencia de otros métodos públicos o privados en el archivo.
