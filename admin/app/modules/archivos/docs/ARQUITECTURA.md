# Arquitectura del módulo `archivos`

> Ámbito: `admin/app/modules/archivos/`. Todo lo citado se verificó leyendo el código; lo no
> determinable se marca como pendiente.

## 1. Tipo de módulo

No es un CRUD: **no tiene modelo propio ni tablas propias**. Es una pantalla de infraestructura que
compone tres piezas del core:

1. un controlador de vista (`archivosListado`) que autoriza y prepara datos;
2. una vista mínima (`archivosListado-List.php`) que delega todo en un widget;
3. un instalador (`archivosInstaller`) que crea el permiso y la ruta en las tablas `core_*`.

Las operaciones sobre ficheros viven fuera del módulo, en el controlador genérico
`sistemaFuncionalidad` y en la fachada `FileManager`.

## 2. Estructura real de carpetas

```text
admin/app/modules/archivos/
├── .htaccess                          Apache: deny from all
├── README.md                          Este documento y índice
├── controller/
│   ├── .htaccess                      Apache: deny from all
│   └── archivosListado.php            class archivosListado extends ControllerFiles
├── docs/                              Documentación (generada)
│   └── screenshots/                   Placeholders SVG
├── installer/
│   ├── .htaccess                      Apache: deny from all
│   └── archivosInstaller.php          class archivosInstaller extends ControllerInstaller
├── testing/
│   ├── .htaccess                      Apache: deny from all
│   └── archivosTesting.php            class archivosTesting extends ControllerBase
└── views/
    ├── .htaccess                      Apache: deny from all
    └── archivosListado-List.php       Vista del explorador
```

No existe carpeta `functions/`, `widgets/`, `models/` ni `files/` dentro del módulo; el widget que
usa la vista es del core.

```text
Archivo: admin/app/modules/archivos/.htaccess
Líneas: 1-7
```

Los cinco `.htaccess` contienen el mismo bloque (`deny from all`), verificado por
`archivosTesting.php:165-181`.

## 3. Responsabilidad de cada archivo

| Archivo | Responsabilidad | No hace |
|---|---|---|
| `controller/archivosListado.php` | Autorizar la pantalla (`ScopeAccess::grant`), armar `$f3->data` y renderizar | No toca BD, no sube ni borra archivos |
| `views/archivosListado-List.php` | Declarar las opciones del widget y llamarlo | No contiene lógica de negocio |
| `installer/archivosInstaller.php` | Alta/baja del permiso y de la ruta en BD, conteo de instalación | No crea tablas (el módulo no tiene) |
| `testing/archivosTesting.php` | Suite `sistemaTesteos` (10 métodos `*Test`) | No modifica código productivo |
| `.htaccess` | Bloquear acceso HTTP directo a los archivos PHP | — |

## 4. Componentes MVC

```mermaid
flowchart LR
    subgraph Cliente
        A[Menú: Gestor de Archivos]
        JS[fetch del widget]
    end

    subgraph coreEngine
        R[Ruta dinámica<br/>GET gestionDocumentacion/fileManager/listado/listAll]
        C[archivosListado<br/>listAll]
        SA[ScopeAccess<br/>grant/check]
        V[archivosListado-List.php]
        W[UIWidgetsFileExplorer<br/>widget_fileExplorer]
        F[sistemaFuncionalidad<br/>FileExplorer_*]
        FM[FileManager<br/>FileExplorer/FileUploader]
        DB[(core_permisos_listado<br/>core_permisos_listado_rutas)]
        FS[(public/upload/fileExplorer)]
    end

    A --> R --> C
    C -->|getArrLevel / getUserData| C
    C --> SA
    C --> V --> W
    W --> JS
    JS -->|GET/POST| F
    F -->|ScopeAccess::check| SA
    F --> FM
    FM --> FS
    C -.->|lee| DB
```

- **Modelo:** no hay clase de modelo en el módulo. El acceso a datos del instalador se hace con
  `QueryBuilder` a través de `ControllerInstaller` (`Base_installModule`,
  `Base_getCountDataModule`); el acceso a ficheros lo hace `FileManager`, que delega en
  `FileExplorer` y `FileUploader`.
- **Vista:** una sola, sin formularios propios; el HTML/JS completo lo genera el widget.
- **Controlador:** uno de pantalla (`archivosListado`) y uno de instalación (`archivosInstaller`).

## 5. Flujo controlador → vista → servicios

```text
archivosListado::listAll($f3)
  ├─ $this->getArrLevel($f3, 'archivosListado')        → SESSION.arrLevel
  ├─ ScopeAccess::grant($f3, 'archivosListado', nivel)  → SESSION.arrScopeAccess
  ├─ si scope vacío o nivel 0 → $f3->error(403)         → fin
  ├─ $f3->data = [PageTitle, UserData, UserAccess, Fnc_WidgetsCommon, Fnc_WidgetsFileExplorer]
  └─ showVista(1, returnRutaVista(__DIR__,'app').'/archivosListado-List.php')
        └─ templates/user-header.php + vista + templates/user-footer.php
```

```text
Archivo: admin/app/modules/archivos/controller/archivosListado.php
Líneas: 28-65
```

```text
Archivo: vendors/application/controller/ControllerFiles.php
Líneas: 185-225 (showVista), 155-167 (returnRutaVista)
```

## 6. Relación con el core

| Pieza del core | Rol respecto al módulo |
|---|---|
| `ControllerFiles` | Padre del controlador: sesión, niveles, rutas de vista, render y `beforeroute` CSRF |
| `ControllerInstaller` | Padre del instalador: transacciones, `Base_insert`, alta de rutas, desinstalación |
| `ControllerBase` | Padre de la suite de pruebas (conexión BD + QueryBuilder + CheckData) |
| `ScopeAccess` | Concesión y validación del ámbito del explorador |
| `UIWidgetsFileExplorer` | Interfaz completa del explorador (HTML + CSS + JS) |
| `FileManager` / `FileExplorer` / `FileUploader` / `FilePolicy` / `FilePathGuard` | Reglas y ejecución sobre el almacenamiento |
| `Response` | Contrato JSON de los endpoints (`fileData`, `error`) |
| `ConfigAPP` | `SOFTWARE`, `APP['uploadFolder']`, `APP['uploadServer']` |

## 7. Relación con otros módulos

- **`root_plataforma`** (obligatoria en ejecución): define las 5 rutas `/core/fileExplorer/*`
  (`admin/app/utils/sistemaFuncionalidad.php:5-9`) y el controlador que las atiende. También contiene
  el instalador de módulos y el runner de pruebas que invocan a este módulo.
- **`root_maquetacion`** (opcional): expone el mismo widget en una pantalla de muestra del core
  (`admin/app/utils/userAdmin.php:43`).
- **`installer`** (plataforma): provee las tablas `core_*` y los seeds de categorías y niveles.

No hay llamadas desde este módulo hacia el código de otros módulos.

## 8. Dependencias internas del módulo

```mermaid
flowchart TD
    I[archivosInstaller] -->|crea permiso+ruta| P[(core_permisos_*)]
    L[archivosListado] -->|depende de| P
    L --> S[ScopeAccess]
    L --> V[views/archivosListado-List.php]
    V --> W[UIWidgetsFileExplorer]
    T[archivosTesting] --> L
    T --> W
    T --> S
    T --> FM[FileManager]
```

El controlador depende de que el installer haya creado la fila del permiso (`RutaController =
archivosListado`), porque `getArrLevel` indexa la sesión por ese valor
(`admin/app/helpers/PermissionService.php:169-181`).

## 9. Ubicación del almacenamiento

```text
ConfigAPP::APP['uploadFolder'] = admin/app/config/../../../<SOFTWARE_MAINFOLDER>/public/upload/
ConfigAPP::APP['uploadServer'] = 'local'
```

```text
Archivo: admin/app/config/ConfigAPP.php
Líneas: 88, 95
```

La vista fija la subruta `Route = 'fileExplorer'`, por lo que el explorador opera sobre
`public/upload/fileExplorer` (ruta relativa resuelta por `FileExplorer::resolveExplorerRelativePath`,
`vendors/application/models/FileExplorer.php:284-330`).

## 10. Deuda arquitectónica visible

- El módulo no tiene modelo ni capa de servicio: la vista habla directamente con endpoints del core
  mediante JavaScript embebido en el widget.
- La autorización se apoya en estado de sesión con TTL (`ScopeAccess::DEFAULT_TTL_MINUTES = 15`);
  si la vista queda abierta más de 15 minutos sin recargar, las operaciones de escritura dejan de
  autorizarse. Detalle en [Seguridad](SEGURIDAD.md) y [Observaciones](OBSERVACIONES.md).
