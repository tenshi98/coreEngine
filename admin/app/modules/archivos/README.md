# Módulo `archivos` — Gestor de Archivos

## Descripción general

El módulo `archivos` es la pantalla del backoffice de coreEngine que expone un **explorador de
archivos** sobre el almacenamiento de la plataforma. No tiene tablas propias: su única vista
renderiza el widget `widget_fileExplorer` y toda la operación sobre ficheros (listar, crear
carpetas, subir, borrar) se resuelve contra endpoints genéricos del core (`/core/fileExplorer/*`)
protegidos por un ámbito de autorización (`ScopeAccess`) que el propio módulo concede al
renderizar la vista.

- Nombre del módulo (carpeta): `archivos`
- Nombre mostrado en el menú: **Gestor de Archivos**
- Título de página de la vista: **Explorador Archivos**
- Categoría de menú: **Gestión Documentación** (`idPermisosCat = 7`)
- Ruta del menú: `gestionDocumentacion/fileManager/listado/listAll`

Evidencia:

```text
Archivo: admin/app/modules/archivos/installer/archivosInstaller.php
Líneas: 45-46 (nombre/descripción del módulo), 76-85 (permiso y categoría)
```

```text
Archivo: admin/app/modules/archivos/controller/archivosListado.php
Líneas: 49-50 (PageTitle = "Explorador Archivos")
```

## Propósito

Dar al usuario autorizado un punto único para **ver y administrar los documentos** almacenados en
la carpeta de subidas de la plataforma (`public/upload/fileExplorer`), sin construir un CRUD: el
módulo solo declara la pantalla, el nivel de permiso y el ámbito de seguridad.

## Problema que resuelve

El core ya dispone de un explorador reutilizable (`UIWidgetsFileExplorer`) y de endpoints genéricos
(`sistemaFuncionalidad->FileExplorer_*`). Esos endpoints no pueden saber qué módulo los invoca, así
que el nivel de acceso no puede viajar desde el cliente. Este módulo resuelve esa pieza: conoce el
nivel real del usuario (`getArrLevel`), lo **concede** en sesión (`ScopeAccess::grant`) y lo publica
como ámbito (`AccessScope = archivosListado`) para que el endpoint lo **valide**
(`ScopeAccess::check`) sin confiar en datos del navegador.

```text
Archivo: admin/app/modules/archivos/controller/archivosListado.php
Líneas: 30-44
```

## Alcance funcional

| Capacidad | Dónde se implementa | Nivel mínimo |
|---|---|---|
| Ver el explorador y navegar carpetas | vista + `GET /core/fileExplorer/updateList/...` | 1 |
| Subir archivos | `POST /core/fileExplorer/uploadFile` | 2 |
| Crear carpetas | `POST /core/fileExplorer/createFolder` | 2 |
| Borrar archivos y carpetas | `POST /core/fileExplorer/deleteFile` / `deleteFolder` | 3 |
| Previsualizar y descargar | JS del widget (modal) | 1 |

Los umbrales 1/2/3 son los que aplica el widget y el endpoint genérico
(`sistemaFuncionalidad.php:33-35`); no coinciden con el catálogo de niveles del core
(`core_permisos_listado_level_limit`), diferencia documentada en
[Observaciones](docs/OBSERVACIONES.md).

## Ubicación dentro de coreEngine

```text
admin/app/modules/archivos/
├── controller/archivosListado.php   Controlador de la pantalla (extiende ControllerFiles)
├── views/archivosListado-List.php   Vista que invoca el widget del explorador
├── installer/archivosInstaller.php  Instalación de permiso y ruta en BD
├── testing/archivosTesting.php      Suite de pruebas del módulo
└── .htaccess                        Deny from all en cada carpeta
```

El código compartido que consume vive fuera del módulo: `vendors/application/` (controladores base,
seguridad, modelos de archivos y widget). Detalle en [Dependencias](docs/DEPENDENCIAS.md).

## Funcionalidades principales

### Explorador en cuadrícula

Vista por defecto del widget: tarjetas con icono, nombre, tamaño y fecha; buscador en vivo y
navegación por breadcrumb.

![Placeholder: explorador de archivos en vista de cuadrícula](docs/screenshots/01-explorador-grid.svg)

### Explorador en lista

La misma pantalla en modo tabla (`setView('list')`), con la columna **Acciones** solo cuando el
nivel concedido es 3 o superior.

![Placeholder: explorador de archivos en vista de lista](docs/screenshots/02-explorador-lista.svg)

### Previsualización y descarga

Modal del widget para imágenes, PDF, vídeo, audio y texto, con botón de descarga; los tipos no
previsualizables muestran solo la descarga.

![Placeholder: modal de previsualización de archivo](docs/screenshots/03-modal-preview.svg)

### Seguridad de la pantalla

Sin concesión de ámbito o con `LevelAccess = 0` el controlador responde **HTTP 403** y no renderiza
nada; los botones de escritura y borrado desaparecen del HTML según el nivel
(`UIWidgetsFileExplorer.php:90-91,108-115,138,630-640`).

## Relación con otros módulos

| Módulo / componente | Relación | Evidencia |
|---|---|---|
| `root_plataforma` (`sistemaFuncionalidad`) | Ejecuta las acciones del explorador que consume la vista | `admin/app/utils/sistemaFuncionalidad.php:5-9` |
| `root_plataforma` (`sistemaInstalacion`) | Instala/desinstala el módulo desde la pantalla de módulos | `admin/app/utils/userAdmin.php:211-217` |
| `root_plataforma` (`sistemaTesteos`) | Descubre y ejecuta `archivosTesting` | `admin/app/utils/userAdmin.php:223-226` |
| `root_maquetacion` (`coreWidgets`) | Expone el mismo widget desde el menú de pruebas del core | `admin/app/utils/userAdmin.php:43` |

No hay dependencia de datos con otros módulos: el único estado persistido son las filas de permisos
y rutas en las tablas `core_*`.

## Navegación general

```text
Menú lateral/top (Gestión Documentación → Gestor de Archivos)
  → /gestionDocumentacion/fileManager/listado/listAll      (GET, archivosListado->listAll)
    → vista archivosListado-List.php
      → widget_fileExplorer (UIWidgetsFileExplorer)
        → GET  /core/fileExplorer/updateList/{route}/{tipos}/{path}/{scope}
        → POST /core/fileExplorer/createFolder | uploadFile | deleteFolder | deleteFile
```

La ruta no está escrita en ningún archivo de rutas del módulo: se materializa desde
`SESSION.arrPermisos` en `admin/app/utils/userData.php:34-41`, tras el alta del permiso que hace el
installer. Detalle en [Endpoints](docs/ENDPOINTS.md).

## Documentación técnica

- [Arquitectura](docs/ARQUITECTURA.md)
- [Controladores](docs/CONTROLADORES.md)
- [Modelo de datos](docs/MODELO_DATOS.md)
- [Reglas de negocio](docs/REGLAS_NEGOCIO.md)
- [Seguridad](docs/SEGURIDAD.md)
- [Flujos funcionales](docs/FLUJOS.md)
- [Widgets](docs/WIDGETS.md)
- [Instalación](docs/INSTALACION.md)
- [Testing](docs/TESTING.md)
- [Endpoints](docs/ENDPOINTS.md)
- [Dependencias](docs/DEPENDENCIAS.md)
- [Glosario](docs/GLOSARIO.md)
- [Observaciones técnicas](docs/OBSERVACIONES.md)
- [Changelog](docs/CHANGELOG.md)

> Documentación generada por análisis estático del código en su estado actual. Las capturas son
> placeholders simbólicos pendientes de reemplazo manual.
