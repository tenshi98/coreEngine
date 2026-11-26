# Instalación — módulo `archivos`

> Análisis estático de `admin/app/modules/archivos/installer/archivosInstaller.php`. El instalador
> **no se ejecutó**.

## 1. Qué instala y qué no

| Elemento | ¿Lo hace el módulo? | Evidencia |
|---|---|---|
| Crear tablas | **No** | El módulo no define DDL ni pasa `$listTables` |
| Insertar semillas propias | **No** | No hay carpeta `files/` ni SQL en el módulo |
| Crear el permiso (menú) | **Sí** | `archivosInstaller.php:76-93` |
| Crear la ruta HTTP | **Sí** | `getRouteDefinitions()` + `Base_installModule` |
| Crear la carpeta de subidas | **No** | `LocalStorageDriver` exige que exista (`LocalStorageDriver.php:29-31`) |
| Asignar el permiso a usuarios | **No** | Se hace desde la pantalla de usuarios del core |

## 2. Dependencias previas

| Requisito | Detalle | Evidencia |
|---|---|---|
| Tablas del core instaladas | `core_permisos_listado`, `core_permisos_listado_rutas`, `core_permisos_listado_rutas_metodo`, `usuarios_listado_permisos` | `installer/files/install.sql:773-842, 2331-2342` |
| Categoría `7` (Gestión Documentación) | semilla del instalador de plataforma | `install.sql:764` |
| Niveles 1..4 | semillas del instalador de plataforma | `install.sql:802-805` |
| Carpeta `<public>/upload/` existente | el driver local lanza `RuntimeException` si no existe | `LocalStorageDriver.php:29-31`; ruta en `ConfigAPP.php:95` |
| Constantes de entorno | `SOFTWARE_MAINFOLDER` define la ruta física de `upload/` | `ConfigAPP.php:15,95` |

## 3. Permiso que se crea

```text
Archivo: admin/app/modules/archivos/installer/archivosInstaller.php
Líneas: 76-85
```

| Columna `core_permisos_listado` | Valor |
|---|---|
| `idPermisosCat` | `7` |
| `idEstado` | `1` |
| `idTipo` | `4` (⚠️ Pendiente por confirmar: no existe catálogo `core_permisos_tipo` en `install.sql`) |
| `Nombre` | `Gestor de Archivos` |
| `Descripcion` | `Permite administrar los archivos` |
| `idLevelLimit` | `4` |
| `RutaWeb` | `gestionDocumentacion/fileManager/listado` |
| `RutaController` | `archivosListado` |

## 4. Ruta que se crea

```text
Archivo: admin/app/modules/archivos/installer/archivosInstaller.php
Líneas: 162-169
```

| Columna `core_permisos_listado_rutas` | Valor |
|---|---|
| `idMetodo` | `1` → `GET` |
| `RutaWeb` | `gestionDocumentacion/fileManager/listado/listAll` |
| `RutaController` | `archivosListado->listAll` |
| `Descripcion` | `Permite visualizar los archivos` |
| `idLevelLimit` | `4` |
| `Controller` | `archivosListado` |
| `idPermisos` | el id obtenido o creado en el paso anterior |

La entrada del menú usa `RutaWeb` del permiso y le concatena `/listAll`
(`admin/app/templates/user-header-menu-left.php:34`, `user-header-menu-top.php:27`), por lo que el
enlace final coincide con la ruta registrada.

## 5. Flujo de instalación

```mermaid
sequenceDiagram
    participant UI as Pantalla de módulos
    participant SI as sistemaInstalacion
    participant I as archivosInstaller
    participant DB as MySQL (MySQL_ADMIN)

    UI->>SI: GET /Core/plataforma/instalacion/resumen
    SI->>I: ListDataModule()
    I->>DB: COUNT core_permisos_listado_rutas (Controller='archivosListado')
    I-->>SI: {Nombre, Descripcion, Controller, countPermisos}
    UI->>SI: PUT /Core/plataforma/instalacion/installModule (Controller=archivosInstaller)
    SI->>I: InstallModule()
    I->>DB: BEGIN
    I->>DB: SELECT idPermisos (RutaWeb + RutaController)
    alt no existe
        I->>DB: INSERT core_permisos_listado (validado por dataCheck_1)
    end
    I->>DB: SELECT idRutas (RutaWeb + RutaController)
    alt no existe
        I->>DB: INSERT core_permisos_listado_rutas (validado por dataCheck_2)
    end
    I->>DB: COMMIT
    I-->>SI: true
    SI-->>UI: Response::success(true)
```

Evidencia: `admin/app/utils/userAdmin.php:211-217`; `sistemaInstalacion.php:31-74,354-388,479-494`;
`archivosInstaller.php:32-123`; `ControllerInstaller.php:578-714`.

## 6. Idempotencia (ADR-0013)

- El permiso se busca por `RutaWeb + RutaController`; si existe, se **reutiliza** sin insertar ni
  modificar (`ControllerInstaller.php:596-617`).
- La ruta se busca por la misma pareja; si existe, se omite (`ControllerInstaller.php:659-680`).
- Consecuencia: reejecutar «Instalar» o «Actualizar módulo» no duplica filas ni pierde asignaciones
  de usuarios.
- Unicidad reforzada en BD: ningún `INSERT` del padre puede duplicar (`unique` declarado en las
  queries, `ControllerInstaller.php:628,691`).

## 7. Transacción y errores

| Paso | Manejo |
|---|---|
| `Base_transactionBegin()` | `archivosInstaller.php:67` |
| Fallo de consulta/insert en el padre | rollback interno + `Response::error(500)` (`ControllerInstaller.php:606-612,637-644,669-675,700-707`) |
| Detección del rollback | `Base_inTransaction()` → `InstallModule` devuelve `false` sin commit (`archivosInstaller.php:99-102`) |
| Fallo de commit | rollback explícito + `false` (`archivosInstaller.php:112-117`) |
| Éxito | `true` → `Response::success(true)` en la pantalla de módulos (`sistemaInstalacion.php:375-377`) |

## 8. Desinstalación

```text
Archivo: admin/app/modules/archivos/installer/archivosInstaller.php
Líneas: 128-134
```

`Base_uninstallModule('archivosListado')` ejecuta, en una transacción
(`ControllerInstaller.php:741-875`):

1. `SELECT idPermisos FROM core_permisos_listado WHERE RutaController IN ('archivosListado')`;
   si no hay filas → `false`.
2. `DELETE FROM usuarios_listado_permisos WHERE idPermisos IN (0, <ids>)`.
3. `DELETE FROM core_permisos_listado WHERE RutaController IN ('archivosListado')`.
4. `DELETE FROM core_permisos_listado_rutas WHERE Controller IN ('archivosListado')`.
5. Sin `$listTables`, no se ejecuta ningún `DROP TABLE`.
6. `COMMIT` o rollback si algo falla.

**No elimina archivos ni carpetas** del almacenamiento: los documentos subidos permanecen en
`public/upload/fileExplorer/`.

## 9. Actualización

`PUT /Core/plataforma/instalacion/updateModule` vuelve a invocar `InstallModule()`
(`sistemaInstalacion.php:393+`). Por la idempotencia descrita, añadir rutas nuevas en
`getRouteDefinitions()` basta para que se inserten sin tocar las existentes.

## 10. Comprobaciones que ofrece la pantalla de instalación

| Endpoint | Qué compara | Relación con el módulo |
|---|---|---|
| `GET /Core/plataforma/instalacion/checkModuleData/@Controller` | rutas del instalador vs BD | verifica `gestionDocumentacion/fileManager/listado/listAll` |
| `GET /Core/plataforma/instalacion/checkModuleBBDD/@Controller` | rutas de BD vs instalador | detecta rutas huérfanas |

Evidencia: `admin/app/utils/userAdmin.php:213-214`.

## 11. Pendientes de confirmar

- Significado del `idTipo = 4`.
- Existencia de filas previas con la misma `RutaWeb` creadas por otro módulo (p. ej. `facturacion`):
  serían reutilizadas por la búsqueda por clave. No se consultó la BD.
