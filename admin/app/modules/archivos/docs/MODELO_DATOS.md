# Modelo de datos — módulo `archivos`

## 1. Resumen

El módulo **no tiene tablas propias**. Escribe y lee exclusivamente tablas del core vinculadas al
sistema de permisos, y utiliza el sistema de archivos (o el driver de almacenamiento configurado)
como almacén de documentos.

| Naturaleza | Elemento | Uso en el módulo |
|---|---|---|
| Tabla core | `core_permisos_listado` | Alta del permiso del módulo; lectura para el menú y el nivel |
| Tabla core | `core_permisos_listado_rutas` | Alta de la ruta `.../listAll`; conteo de instalación; borrado al desinstalar |
| Tabla core (catálogo) | `core_permisos_listado_rutas_metodo` | JOIN para obtener el verbo HTTP (`GET`) |
| Tabla core | `usuarios_listado_permisos` | Borrado en cascada al desinstalar; lectura para niveles de usuario |
| Tabla core (catálogo) | `core_permisos_categorias`, `core_iconos_colores` | JOIN de presentación del menú (fuera del módulo) |
| Almacenamiento | `ConfigAPP::APP['uploadFolder']` + `fileExplorer` | Archivos y carpetas del explorador |

DDL de referencia (no generado por este módulo):
`admin/app/modules/installer/files/install.sql`.

## 2. `core_permisos_listado`

Propósito: catálogo de permisos (una fila = una entrada de menú/transacción).

```text
Archivo: admin/app/modules/installer/files/install.sql
Líneas: 773-784
```

| Columna | Tipo | Uso en el módulo |
|---|---|---|
| `idPermisos` | `int(10) unsigned` PK | identificador recuperado/generado |
| `idPermisosCat` | `int(10) unsigned` | `7` |
| `idEstado` | `int(10) unsigned` | `1` |
| `idTipo` | `int(10) unsigned` | `4` |
| `Nombre` | `varchar(120)` | `Gestor de Archivos` |
| `Descripcion` | `text` | `Permite administrar los archivos` |
| `idLevelLimit` | `int(10) unsigned` | `4` |
| `RutaWeb` | `varchar(255)` | `gestionDocumentacion/fileManager/listado` |
| `RutaController` | `varchar(255)` | `archivosListado` |

Consultas que la tocan:

| Operación | Sentencia (forma) | Origen |
|---|---|---|
| SELECT | `SELECT idPermisos FROM core_permisos_listado WHERE RutaWeb = ? AND RutaController = ?` | `ControllerInstaller.php:597-604` |
| INSERT | `INSERT INTO core_permisos_listado (idPermisosCat,idEstado,idTipo,Nombre,Descripcion,idLevelLimit,RutaWeb,RutaController)` con `unique = Nombre-RutaWeb-RutaController` | `ControllerInstaller.php:625-636` |
| SELECT | `SELECT … FROM core_permisos_listado LEFT JOIN core_permisos_categorias LEFT JOIN core_iconos_colores WHERE idEstado = ?` (menú) | `PermissionService.php:62-81` |
| DELETE | `DELETE FROM core_permisos_listado WHERE RutaController IN ('archivosListado')` | `ControllerInstaller.php:798` |

## 3. `core_permisos_listado_rutas`

Propósito: rutas HTTP asociadas a un permiso; es la fuente de `SESSION.arrPermisos` con la que se
registran las rutas de Fat-Free.

```text
Archivo: admin/app/modules/installer/files/install.sql
Líneas: 812-826
```

| Columna | Tipo | Valor en el módulo |
|---|---|---|
| `idRutas` | `int(10) unsigned` PK | generado |
| `idPermisos` | `int(10) unsigned` | FK lógica a `core_permisos_listado.idPermisos` |
| `idMetodo` | `int(10) unsigned` | `1` → `GET` |
| `RutaWeb` | `varchar(255)` | `gestionDocumentacion/fileManager/listado/listAll` |
| `RutaController` | `varchar(255)` | `archivosListado->listAll` |
| `Descripcion` | `varchar(255)` | `Permite visualizar los archivos` |
| `idLevelLimit` | `int(10) unsigned` | `4` |
| `Controller` | `varchar(255)` | `archivosListado` |

Índices existentes: `idx_cplr_permiso`, `idx_cplr_metodo`, `idx_cplr_level`, `idx_cplr_controller`.

Consultas:

| Operación | Sentencia (forma) | Origen |
|---|---|---|
| SELECT | `SELECT idRutas FROM core_permisos_listado_rutas WHERE RutaWeb = ? AND RutaController = ?` | `ControllerInstaller.php:660-667` |
| INSERT | `INSERT INTO core_permisos_listado_rutas (idPermisos,idMetodo,RutaWeb,RutaController,Descripcion,idLevelLimit,Controller)` con `unique = RutaWeb-RutaController` | `ControllerInstaller.php:688-699` |
| COUNT | `SELECT COUNT(*) AS _total FROM (SELECT idRutas FROM core_permisos_listado_rutas WHERE Controller IN (?)) AS _t` | `ControllerInstaller.php:908-921` + `QueryBuilder.php:269` |
| SELECT (runtime) | rutas del usuario con JOIN a método y permiso | `PermissionService.php:118-156` |
| DELETE | `DELETE FROM core_permisos_listado_rutas WHERE Controller IN ('archivosListado')` | `ControllerInstaller.php:799` |

## 4. `core_permisos_listado_rutas_metodo`

Catálogo de verbos. El módulo solo lo lee mediante JOIN para obtener `Metodo` (texto `GET`).

```text
Archivo: admin/app/modules/installer/files/install.sql
Líneas: 832-836 (DDL), 841-842 (seed idMetodo = 1 → 'GET')
```

Evidencia de que el valor `1` significa `GET`:
`admin/app/modules/archivos/testing/archivosTesting.php:331-332` exige `Metodo === 'GET'`.

## 5. `usuarios_listado_permisos`

Propósito: asignación permiso ↔ usuario con su nivel.

```text
Archivo: admin/app/modules/installer/files/install.sql
Líneas: 2331-2342
```

| Columna | Tipo | Uso |
|---|---|---|
| `idPermisoUsuario` | PK | — |
| `idUsuario` | `int(10) unsigned` | filtro del menú/rutas del usuario |
| `idPermisos` | `int(10) unsigned` | FK lógica |
| `idLevelLimit` | `int(10) unsigned` | nivel asignado; de aquí sale `LevelAccess` |
| `fechaCreacion` | `date` | no usada por el módulo |

Consultas: lectura en `PermissionService.php:82-102` y `138-155`; borrado masivo en la
desinstalación (`ControllerInstaller.php:797`).

## 6. Relaciones (solo las respaldadas por JOIN o claves)

```mermaid
erDiagram
    core_permisos_categorias ||--o{ core_permisos_listado : "idPermisosCat"
    core_permisos_listado   ||--o{ core_permisos_listado_rutas : "idPermisos"
    core_permisos_listado_rutas_metodo ||--o{ core_permisos_listado_rutas : "idMetodo"
    core_permisos_listado   ||--o{ usuarios_listado_permisos : "idPermisos"
    core_iconos_colores     ||--o{ core_permisos_categorias : "IdIconColor"
```

- `core_permisos_listado.idPermisosCat → core_permisos_categorias.idPermisosCat`: JOIN explícito
  (`PermissionService.php:73`).
- `core_permisos_listado.idPermisos → core_permisos_listado_rutas.idPermisos`: JOIN explícito
  (`PermissionService.php:129`) e inserción con ese valor (`ControllerInstaller.php:689-694`).
- `core_permisos_listado_rutas.idMetodo → core_permisos_listado_rutas_metodo.idMetodo`: JOIN
  explícito (`PermissionService.php:130`).
- `core_permisos_listado.idPermisos → usuarios_listado_permisos.idPermisos`: JOIN explícito
  (`PermissionService.php:93`) y borrado por `IN` con los ids obtenidos
  (`ControllerInstaller.php:790-798`).
- `core_permisos_categorias.IdIconColor → core_iconos_colores.idColor`: JOIN explícito
  (`PermissionService.php:74`).

No se declaran FOREIGN KEY en el DDL de estas tablas; las relaciones son lógicas y se sostienen por
JOIN.

## 7. Almacenamiento de archivos (fuera de la base de datos)

| Elemento | Valor | Evidencia |
|---|---|---|
| Driver | `local` (por defecto) | `ConfigAPP.php:88`; `FileManager.php:56-57` |
| Raíz física | `<MAINFOLDER>/public/upload/` | `ConfigAPP.php:95` |
| Subruta del módulo | `fileExplorer` | `views/archivosListado-List.php:15` |
| URL pública base | `getMainPathUrl()` del driver | `FileManager.php:228-231`; consumida en `UserRepository.php:345` |

Estructura lógica: `upload/fileExplorer/<carpetas creadas por el usuario>/<archivos>`.
El nombre final del archivo lo decide `FileUploader` a partir del MIME real
(`FileUploader.php:312-319`), no del nombre enviado por el cliente.

## 8. Operaciones por transacción

Solo el instalador abre transacción; todo lo demás es lectura o escritura directa sobre el
filesystem.

| Método | Transacción | Tablas |
|---|---|---|
| `InstallModule()` | `Base_transactionBegin` → `Base_installModule` (sin transacción anidada, recibe la conexión) → `Base_transactionCommit` / `Base_transactionRollback` | `core_permisos_listado`, `core_permisos_listado_rutas` |
| `UninstallModule()` | transacción propia de `Base_uninstallModule` | `usuarios_listado_permisos`, `core_permisos_listado`, `core_permisos_listado_rutas` |
| `GetCountDataModule()` | ninguna | `core_permisos_listado_rutas` (COUNT) |
| `listAll()` | ninguna | ninguna |

## 9. Pendientes de confirmar

- Semántica y origen del catálogo `idTipo = 4` (no existe tabla ni seed en `install.sql`).
- Existencia efectiva de la carpeta `public/upload/fileExplorer` en el entorno desplegado
  (depende de `SOFTWARE_MAINFOLDER` en `.env`; no se verificó en ejecución).
