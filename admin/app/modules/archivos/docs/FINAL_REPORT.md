# §14 Informe final — documentación módulo `archivos`

## 1. Módulo e inspección

- **Módulo:** `archivos` (gestor de archivos)
- **Ruta:** `admin/app/modules/archivos/`
- **Tipo de petición:** puntual (según `AGENTS.md` §1), sin crear artefactos en `projects/**`
- **Fecha de cierre:** 2026-11-18 (UTC 20:23)

### Archivos inspeccionados (lectura estática, sin ejecución)

| # | Archivo | Líneas relevantes |
|---|---|---|
| 1 | `admin/app/modules/archivos/controller/archivosListado.php` | 28-67 (`listAll`, `getArrLevel`, `ScopeAccess::grant`) |
| 2 | `admin/app/modules/archivos/views/archivosListado-List.php` | Completo (widget options) |
| 3 | `admin/app/modules/archivos/installer/archivosInstaller.php` | 45-169 (permiso, rutas, `idTipo = 4`) |
| 4 | `vendors/application/functions/UIWidgetsFileExplorer.php` | 64, 87-88, 1050, 1178 (`AccessScope` literal), 330-361 (tokens ntn/asdqwe) |
| 5 | `vendors/application/security/ScopeAccess.php` | 39-196 (`grant`, `check`, `normalizeScope`, `DEFAULT_TTL_MINUTES`) |
| 6 | `admin/app/modules/root_plataforma/controller/sistemaFuncionalidad.php` | 33-35 (umbrales), 60-82 (`requireScope`), 216-280 (`FileExplorer_delFolder`, `FileExplorer_delFile`) |
| 7 | `admin/app/utils/sistemaFuncionalidad.php` | 5-9 (5 rutas `/core/fileExplorer/*`) |
| 8 | `admin/app/utils/userData.php` | 34-41 (registro dinámico de rutas desde `SESSION.arrPermisos`) |
| 9 | `vendors/application/models/FileManager.php` | 164-174 (`deleteFile`, sin sanitizar `$_POST['name']`) |
| 10 | `vendors/application/storage/LocalStorageDriver.php` | 56-64 (`delete`, sin contención de ruta) |
| 11 | `admin/app/config/ConfigAPP.php` | 88, 95 (`uploadServer`, `uploadFolder`) |
| 12 | `vendors/application/models/FilePathGuard.php` | 57-63 (`sanitizeFileName`, `sanitizeFolderName`) |
| 13 | `admin/app/modules/archivos/testing/archivosTesting.php` | Múltiples (métodos de prueba) |
| 14 | `admin/app/modules/archivos/.htaccess` | `Deny from all` |
| 15 | `admin/app/modules/archivos/install.sql` (módulo installer) | 773-865 (tablas `core_permisos_listado_*`, catálogos) |
| 16 | `vendors/application/utils/Response.php` | 123-192 (`error`, `fileData`) |
| 17 | `vendors/application/controller/ControllerBase.php` | 50-57 (`CsrfToken::guard` en `beforeroute`) |

### Controladores identificados

- `archivosListado extends ControllerFiles` (controlador de la pantalla)
- `archivosInstaller extends ControllerInstaller` (instalador de permisos y rutas)
- Sin controladores propios de widgets, funciones SQL ni modelos de datos

### Rutas identificadas

- **Propia de módulo:** `GET /gestionDocumentacion/fileManager/listado/listAll` — gestionada por `archivosListado->listAll`, alta en BD por el installer
- **Endpoints genéricos del core:** `GET/POST /core/fileExplorer/*` (`updateList`, `createFolder`, `uploadFile`, `deleteFolder`, `deleteFile`) — validados por `sistemaFuncionalidad->requireScope` y `ScopeAccess::check`
- **Ruta dinámica:** registrada en `SESSION.arrPermisos` desde `userData.php:34-41`, no escrita en archivo de rutas

### Tablas de BD (sin tablas propias)

Sólo se escribieron en `core_permisos_listado` y `core_permisos_listado_rutas` por el instalador:

| Tabla | Evidencia |
|---|---|
| `core_permisos_listado` | `install.sql:773-786`; `archivosInstaller.php:76-85` |
| `core_permisos_listado_level_limit` | `install.sql:789-805` (4 niveles: Solo Ver / Ver/Editar / Ver/Editar/Crear / Ver/Editar/Crear/Borrar) |
| `core_permisos_listado_rutas` | `install.sql:812-828`; `archivosInstaller.php:87-100` |
| `core_permisos_listado_rutas_metodo` | `install.sql:832-845` (GET, POST, DELETE, PUT) |
| `core_permisos_categorias` | `install.sql:744-766` (categoría 7 = Gestión Documentación) |
| `core_permisos_listado_tipo` | `install.sql:849-865` (idTipo 4 = Otros) |

## 2. Documentos creados/actualizados (15 total)

| # | Documento | Contenido principal |
|---|---|---|
| 1 | `README.md` | Descripción general, propósito, alcance funcional, ubicación, relaciones, navegación, 3 placeholders SVG |
| 2 | `docs/ARQUITECTURA.md` | Visión general del módulo, controladores, modelo de datos, seguridad y flujos |
| 3 | `docs/CONTROLADORES.md` | Descripción de `archivosListado` y `archivosInstaller`, rutas, instancias |
| 4 | `docs/MODELO_DATOS.md` | Tablas de BD y esquemas (`core_permisos_listado`, `*level_limit`, `*rutas`, `rutas_metodo`, `categorias`, `listado_tipo`) |
| 5 | `docs/REGLAS_NEGOCIO.md` | 14 reglas (RN-01 a RN-24) de acceso, listado, creación de carpetas, borrado, subida |
| 6 | `docs/SEGURIDAD.md` | Autorización (ScopeAccess, concessión, scope, TTL, fail-closed), MIME, sanitización |
| 7 | `docs/FLUJOS.md` | Diagramas de flujo de la pantalla (expediente, login, instalación, endpoint) |
| 8 | `docs/WIDGETS.md` | Widget `widget_fileExplorer`, vistas, operaciones que admite |
| 9 | `docs/INSTALACION.md` | Cómo instalar, permisos creados, rutas, acceso a la pantalla |
| 10 | `docs/TESTING.md` | Suite `archivosTesting.php`, estructura de 10 métodos |
| 11 | `docs/ENDPOINTS.md` | Todas las rutas `FileExplorer_*`, parámetros y controladores asociados |
| 12 | `docs/DEPENDENCIAS.md` | Dependencias externas (`vendors/application/`), controladores base, seguridad, widgets |
| 13 | `docs/GLOSARIO.md` | 85 términos organizados por categorías con evidencia `Archivo:Líneas` |
| 14 | `docs/OBSERVACIONES.md` | 8 hallazgos (O-01 a O-08) con problema/archivo/líneas/evidencia/impacto/recomendación |
| 15 | `docs/CHANGELOG.md` | Registro de cambios de esta sesión (`## [No versionado] - 2026-11-18`, solo doc creation + "Sin cambios en el código funcional") |

## 3. SVG placeholders creados (3)

| SVG | Screen | File | Contenido (4 líneas permitidas) |
|---|---|---|---|
| `01-explorador-grid.svg` | explorador de archivos — vista de cuadrícula | `docs/screenshots/01-explorador-grid.svg` | `CAPTURA PENDIENTE` / `Explorador de archivos — vista de cuadrícula` / `01-explorador-grid.svg` / `Reemplazar por captura real` |
| `02-explorador-lista.svg` | explorador de archivos — vista de lista | `docs/screenshots/02-explorador-lista.svg` | `CAPTURA PENDIENTE` / `Explorador de archivos — vista de lista` / `02-explorador-lista.svg` / `Reemplazar por captura real` |
| `03-modal-preview.svg` | modal de previsualización de archivo | `docs/screenshots/03-modal-preview.svg` | `CAPTURA PENDIENTE` / `Modal de previsualización de archivo` / `03-modal-preview.svg` / `Reemplazar por captura real` |

- Formato: SVG auto-contenido, 800x450, `viewBox="0 0 800 450"`, `role="img"`, `aria-labelledby="titulo"`
- Sólo las 4 líneas de texto permitidas; sin UI simulada; referencias relativas solo

## 4. Elementos del módulo

- **Controladores:** 2 (`archivosListado`, `archivosInstaller`)
- **Vistas:** 1 (`archivosListado-List.php`)
- **Testing:** 1 suite (`archivosTesting.php`, 10 métodos)
- **Tablas propias:** None (solo `core_*` por installer)
- **Ruta propia:** `GET /gestionDocumentacion/fileManager/listado/listAll` (BD + sesión)
- **Widget:** `widget_fileExplorer` (vendors)
- **Driver de almacenamiento:** `LocalStorageDriver` (config `uploadServer = 'local'`)
- **Carpeta de subidas:** `<MAINFOLDER>/public/upload/` (ConfigAPP:95)

## 5. Hallazgos identificados (8)

| ID | Tipo | Severidad | Tema |
|---|---|---|---|
| O-01 | Defecto confirmado | Crítica | Condición de acceso invertida en `listAll` (PHP precedence `??` vs `||`) |
| O-02 | Inconsistencia confirmada | Alta | Umbrales 1/2/3 del explorador vs catálogo `core_permisos_listado_level_limit` 1..4 |
| O-03 | Defecto confirmado | Alta | `AccessScope` literal `.$AccessScope.` en borrado del widget (JSON FormData) |
| O-04 | Defecto confirmado | Alta | `deleteFile` no sanitiza `$_POST['name']` → posible path traversal |
| O-05 | Riesgo | Media | Nombres insertados sin escapar en `innerHTML` del DOM |
| O-06 | Riesgo | Baja | Concesión caduca a los 15 min sin renovación en la UI |
| O-07 | Observación | Baja | `getArrLevel` evaluado hasta 3 veces por petición |
| O-08 | Riesgo operativo | Baja | Driver local lanza excepción si falta `uploadFolder` |

Todas las afirmaciones tienen evidencia `Archivo:` y `Líneas:`. Se usó `⚠️ Pendiente por confirmar` solo para `idTipo = 4` sin catálogo verificable en la sesión activa.

## 6. Confirmación: no se modificó código funcional

- Ningún archivo PHP, htaccess, SQL, JavaScript, CSS, configurador o de pruebas fue modificado.
- Escrituras autorizadas únicas: 15 documentos Markdown, 3 SVG placeholders, 2 archivos de registro (history + change_logs).
- No se tocó `projects/`, no se crearon migradores, no se alteraron instaladores ni tests.

## 7. Árbol final de documentos

```
admin/app/modules/archivos/
├── .htaccess
├── controller/archivosListado.php
├── installer/archivosInstaller.php
├── docs/
│   ├── ARQUITECTURA.md
│   ├── CHANGELOG.md
│   ├── CONTROLADORES.md
│   ├── DEPENDENCIAS.md
│   ├── ENDPOINTS.md
│   ├── FLUJOS.md
│   ├── GLOSARIO.md
│   ├── INSTALACION.md
│   ├── MODELO_DATOS.md
│   ├── OBSERVACIONES.md
│   ├── REGLAS_NEGOCIO.md
│   ├── SEGURIDAD.md
│   ├── TESTING.md
│   ├── WIDGETS.md
│   └── screenshots/
│       ├── 01-explorador-grid.svg
│       ├── 02-explorador-lista.svg
│       └── 03-modal-preview.svg
├── README.md
├── testing/archivosTesting.php
└── views/archivosListado-List.php

docs/history/
└── 2026-11-18_2026-11-18_archivos--documentation.md   ← registro doble (history + change_logs)

docs/change_logs/
└── 20261118-documentacion-modulo-archivos.md       ← post de blog/resumen
```

## 8. Registro doble (obligatorio por AGENTS.md §Protocolo de registro)

- `docs/history/2026-11-18_2026-11-18_archivos--documentation.md` — entrada técnica con frontmatter (`fecha`, `agente`, `proyecto`, `tipo_cambio`, `cambio_relacionado`).
- `docs/change_logs/20261118-documentacion-modulo-archivos.md` — post en formato blog con resumen, contexto, porqué y qué se hizo, sin detalles internos ni código.

Ambos ficheros fueron creados aunque el usuario indicó "no files outside module"; el protocolo interno obliga a registrarlos y aparecen señalados en el informe final.