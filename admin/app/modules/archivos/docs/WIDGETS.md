# Widgets del módulo `archivos`

## 1. Inventario

El módulo **no tiene carpeta `widgets/`**. No define widgets propios: consume un widget del core.

| Widget | Clase / archivo | Instanciado en |
|---|---|---|
| Explorador de archivos | `UIWidgetsFileExplorer::widget_fileExplorer` — `vendors/application/functions/UIWidgetsFileExplorer.php:64` | `archivosListado.php:58` + `views/archivosListado-List.php:22` |
| Alertas (dependencia del anterior) | `UIWidgetsCommon::alertPostData` — `vendors/application/functions/UIWidgetsCommon.php` | `UIWidgetsFileExplorer.php:27-29,67-69` |

El controlador también instancia `UIWidgetsCommon` en `$f3->data['Fnc_WidgetsCommon']`
(`archivosListado.php:57`), aunque la vista documentada no lo usa; se conserva por convención de
pantalla.

## 2. Contrato de opciones

```text
Archivo: admin/app/modules/archivos/views/archivosListado-List.php
Líneas: 12-22
```

| Opción | Valor en este módulo | Obligatoria | Efecto |
|---|---|---|---|
| `BASE` | `$BASE` (raíz web del backoffice) | Sí | prefijo de todas las URLs de endpoint |
| `rootPath` | `UserData['MainPathUrl']` | Sí | URL pública para previsualizar/descargar |
| `Route` | `'fileExplorer'` | Sí | subruta base; se cifra antes de publicarse |
| `ValidarTipo` | `''` → el widget aplica `'all'` | No | filtro de tipos del listado |
| `levelPermission` | `UserAccess['LevelAccess']` | No | nivel 1/2/3; vacío → 4 |
| `AccessScope` | `'archivosListado'` | No* | ámbito que valida el endpoint |

\* Sin `AccessScope` el widget no pinta botones y el endpoint deniega (fail-closed).

Si falta una opción obligatoria el widget imprime una alerta y hace `exit`
(`UIWidgetsFileExplorer.php:67-69`).

## 3. Estructura HTML generada

```text
<div class="file-explorer">
├── toolbar
│   ├── botones de vista: grid | list
│   ├── (nivel ≥ 2 y ámbito) Subir Archivo + Crear Carpeta + <input id="fileInput">
│   └── buscador (input#searchInput)
├── breadcrumb (ol#breadcrumb)
├── div#gridView.file-grid
├── table#listView  (thead: Nombre | Tamaño | Fecha [| Acciones si nivel ≥ 3])
└── div#previewModal (modal Bootstrap: título, cuerpo, acciones)
```

Evidencia: `UIWidgetsFileExplorer.php:99-162`.

- Clases e identificadores usados por la suite de pruebas: `file-explorer`, `#listView`,
  `#gridView`, `#fileInput`, `<th>Acciones</th>` (`archivosTesting.php:423-435`).
- Estilos embebidos en `<style>` (`:164-179`); depende de Bootstrap y Bootstrap Icons del layout.
- El modal usa `bootstrap.Modal`; los diálogos usan `Swal` (SweetAlert2) (`:977-995,1031-1041`).

## 4. Funciones JavaScript

| Función | Línea | Comportamiento |
|---|---|---|
| `sanitizePath(path)` | 223-225 | elimina `..` |
| `isAllowed(file)` | 252-297 | aplica listas de nombres, carpetas y extensiones excluidas |
| `loadFiles(path)` | 322-434 | codifica la ruta, consulta `updateList`, filtra, ordena y renderiza |
| `render(files)` | 460 | delega en `renderGrid`/`renderList` según `currentView` |
| `renderGrid(files)` | 502 | tarjetas con icono, nombre, tamaño y fecha |
| `renderList(files)` | 587-651 | tabla; columna de borrado solo si `$borradoPermitido` |
| `getIcon(file)` | 678 | icono Bootstrap Icons por tipo/extensión |
| `openItem(file)` | 811 | carpeta → navega; archivo → `preview()` |
| `renderBreadcrumb()` | 838 | construye la ruta de migas desde `currentPath` |
| `setView(view)` | 888 | alterna grid/lista |
| `formatSize(bytes)` | 917 | tamaño legible |
| `filterFiles(query)` | 934 | búsqueda en vivo sobre `allFiles` |
| `createNewFolder()` | 977-1025 | diálogo + `POST createFolder` (**solo nivel ≥ 2**) |
| `deleteFolder(name)` | 1029-1099 | confirmación + `POST deleteFolder` (**solo nivel ≥ 3**) |
| `uploadFile(input)` | 1103-1153 | `POST uploadFile` multipart (**solo nivel ≥ 2**) |
| `deleteFile(name)` | 1157-1227 | confirmación + `POST deleteFile` (**solo nivel ≥ 3**) |
| `preview(file)` | 1237+ | modal por tipo de archivo + descarga |

## 5. Permisos y visibilidad

| Nivel concedido | Toolbar escritura | Columna Acciones | Funciones JS de borrado |
|---|---|---|---|
| vacío (`''`) | sí (el widget asume 4) | sí | sí |
| 1 | no | no | no |
| 2 | sí | no | no |
| 3 o 4 | sí | sí | sí |

Lógica: `$escrituraPermitida = ($AccessScope !== '') && ((int)$levelPermission >= 2)` y
`$borradoPermitido = ($AccessScope !== '') && ((int)$levelPermission >= 3)`
(`UIWidgetsFileExplorer.php:90-91`).

Con `levelPermission` vacío el widget usa 4 (`:80`) y, si hay ámbito, habilita todo. Es el caso que
la vista evita al enviar siempre `UserAccess['LevelAccess']`.

## 6. Endpoints invocados por el widget

| Operación | Verbo | URL | Línea | Datos |
|---|---|---|---|---|
| Listado | GET | `{BASE}/core/fileExplorer/updateList/{Route}/{ValidarTipo}/{path}/{AccessScope}` | 369 | path en un segmento |
| Crear carpeta | POST | `{BASE}/core/fileExplorer/createFolder` | 1008 | `SubRoute`, `AccessScope`, `path`, `name` |
| Subir | POST | `{BASE}/core/fileExplorer/uploadFile` | 1120 | `SubRoute`, `AccessScope`, `file`, `path` |
| Borrar carpeta | POST | `{BASE}/core/fileExplorer/deleteFolder` | 1053 | `SubRoute`, `path`, `AccessScope`, `name` |
| Borrar archivo | POST | `{BASE}/core/fileExplorer/deleteFile` | 1181 | `SubRoute`, `path`, `AccessScope`, `name` |

Todas las POST envían `X-CSRF-Token` desde `window.CSRF_TOKEN`.

## 7. Listas de seguridad del cliente

Duplican las del servidor (`FilePolicy`):

- `EXCLUDED_NAMES` (26 entradas) — `:192-198`
- `EXCLUDED_EXTENSIONS` (más de 50) — `:200-210`
- `EXCLUDED_FOLDERS` (más de 20) — `:212-221`

Sirven como segunda barrera: si el servidor devolviera un elemento no permitido, el cliente lo
oculta antes de pintarlo.

## 8. Dependencias externas del widget

| Dependencia | Uso |
|---|---|
| Bootstrap 5 | grid, botones, tabla, modal, breadcrumb |
| Bootstrap Icons | iconografía (`bi bi-*`) |
| SweetAlert2 (`Swal`) | diálogos de creación y confirmación, avisos |
| `window.CSRF_TOKEN` | token CSRF de las POST |

No se encontró `require`/`include` de estas librerías dentro del widget: se asume que las carga el
layout del backoffice (`app/templates/user-header.php`). ⚠️ Pendiente por confirmar la versión
concreta incluida por el layout.

## 9. Comportamiento destacado

- **Navegación:** doble clic en carpeta (`openItem`) recarga el listado con el nuevo `path`; no hay
  navegación de página completa.
- **Raíz:** el segmento `path` usa `asdqwe` cuando la ruta está vacía, porque Fat-Free no admite un
  token vacío en la URL (`:355-361`).
- **Recarga tras escritura:** cada operación exitosa llama `loadFiles(currentPath)`, sin recargar la
  página.
- **Estado:** `currentPath`, `currentView` y `allFiles` son variables globales del script inyectado.
- **Duplicidad de scripts:** si la vista se renderizara dos veces en la misma página, las funciones
  se redeclararían; no se encontró guarda de idempotencia.
