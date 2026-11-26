# Changelog — documentación del módulo `archivos`

Este fichero registra los cambios realizados en la documentación técnica del módulo,
nunca en el código funcional.

## [No versionado] — 2026-11-18

### Documentación generada

- **README.md** — descripción general, propósito, alcance funcional, ubicación, relaciones con
  otros módulos y navegación general. Incluye 3 referencias a placeholders SVG que ya no son
  `⚠️ pendientes`.
- **ARQUITECTURA.md** — visión general de la arquitectura del módulo, controladores, modelo de datos,
  seguridad y flujos funcionales.
- **CONTROLADORES.md** — descripción de cada controlador (`archivosListado`, `archivosInstaller`),
  rutas, instancias y puntos de entrada.
- **MODELO_DATOS.md** — tablas de la BD (`core_permisos_listado`, `core_permisos_listado_level_limit`,
  `core_permisos_listado_rutas`, `core_permisos_listado_rutas_metodo`, `core_permisos_categorias`,
  `core_permisos_listado_tipo`), campos clave y relaciones.
- **REGLAS_NEGOCIO.md** — 14 reglas (RN-01 a RN-24) que cubren acceso, listado, creación de carpetas,
  borrado, subida y categorías.
- **SEGURIDAD.md** — mecanismos de autorización (ScopeAccess, concessión, scope, TTL, fail-closed),
  validaciones de MIME, sanitización y políticas de borrado.
- **FLUJOS.md** — diagramas de flujo de la pantalla (expediente, login, instalación, endpoint),
  listado por acciones, creación de carpetas y borrado.
- **WIDGETS.md** — widget `widget_fileExplorer`, vistas, opciones y operaciones que admite.
- **INSTALACION.md** — cómo instalar el módulo, permisos creados, rutas y cómo acceder.
- **TESTING.md** — suite de pruebas (`archivosTesting.php`), estructura de métodos y cobertura.
- **ENDPOINTS.md** — todas las rutas de `sistemaFuncionalidad->FileExplorer_*`, rutas del módulo,
  parámetros y controladores asociados.
- **DEPENDENCIAS.md** — dependencias externas (`vendors/application/`), controladores base,
  seguridad, widgets, modelos y drivers de almacenamiento.
- **GLOSARIO.md** — 85 términos organizados por categorías (explorador, autorización, almacenamiento,
  infraestructura) con evidencia archivo:línea.
- **OBSERVACIONES.md** — 8 hallazgos (O-01 a O-08), incluyendo 1 defecto confirmado crítico, 1
  inconsistencias confirmada, 1 defecto funcional alta, 1 riesgo de seguridad alta, 1 riesgo media,
  1 observación y 1 riesgo operativo baja. Cada uno con archivo, línea, evidencia, impacto y recomendación.
- **3 SVGs de placeholders** — `01-explorador-grid.svg`, `02-explorador-lista.svg`, `03-modal-preview.svg`,
  cada uno con `CAPTURA PENDIENTE`, el nombre de la pantalla y `Reemplazar por captura real`.

### Sin cambios en el código funcional

No se modificó ningún archivo PHP, htaccess, SQL, configuración, JavaScript, CSS ni pruebas. Solo se
crearon o actualizaron documentos y recursos estáticos dentro de `admin/app/modules/archivos/`.