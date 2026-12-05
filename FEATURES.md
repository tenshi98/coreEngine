# Funcionalidades y módulos de coreEngine

Documento de funcionalidades de la plataforma: catálogo único de módulos (funcional y técnico) y dependencias entre módulos.

---

## Tabla de contenidos

- [Módulos](#módulos)
- [Asistente IA (`asistenteIA`)](#asistente-ia-asistenteia)
- [Asistente de correos (`asistenteCorreos`)](#asistente-de-correos-asistentecorreos)
- [Geografía de Chile (`geografia`)](#geografía-de-chile-geografia)
- [Dependencias entre módulos](#dependencias-entre-módulos)
- [Orden de instalación sugerido](#orden-de-instalación-sugerido)
- [Otras dependencias](#otras-dependencias)
- [Documentación relacionada](#documentación-relacionada)

---

## Módulos

Un módulo es una carpeta autocontenida en `admin/app/modules/`: aporta sus controladores, vistas, installer, pruebas y, si aplica, widgets y funciones internas.

### Mapa funcional

Qué módulo ve el usuario, en qué carpeta vive, qué resuelve y de qué depende.

**Módulos de negocio.** El nombre funcional es el que aparece en el menú; la carpeta es la que existe en el repositorio.

| Módulo funcional | Carpeta(s) | Qué resuelve | Depende de |
|---|---|---|---|
| **Gestión de usuarios** | `usuarios` | Usuarios, asignación de permisos y niveles de acceso a cada módulo. Módulo instalado por defecto. | — |
| **Gestión de proyectos** | `kanban` | Proyectos con tablero kanban: tableros, etapas y tareas, con descripciones libres o tareas predeterminadas configuradas en otra transacción. | `usuarios` |
| **Documentos mercantiles** | `facturacion` | Órdenes de compra, guías de despacho, facturas, notas de crédito y débito, y estados de pago. Integra el SII mediante Libre DTE (API externa). | `usuarios`, `entidades`, `productos`, `servicios` |
| **Bodegas y productos** | `bodegas` + `productos` | Stock, ingreso/egreso y movimiento de productos entre bodegas; catálogo de productos. | `bodegas` → `usuarios`, `productos`. `productos` → sin dependencias. |
| **Entidades** | `entidades` | Personas y empresas, contactos, cargas, documentos y observaciones. Pensado para ser usado por los demás módulos. | — |
| **Máquinas** | `maquinas` | Equipos, componentes, documentos, sensores y alarmas. | — |
| **Servicios y cotizaciones** | `servicios` + `cotizaciones` | Catálogo de servicios y cotizaciones con ítems, productos y servicios. | `cotizaciones` → `usuarios`, `entidades`, `productos`, `servicios`. `servicios` → sin dependencias. |
| **Reservas de espacios** | `reservas_espacios` | Espacios, solicitantes, recursos, disponibilidad y solapamiento. Referencia de reglas de disponibilidad. | `usuarios` (JOIN a `usuarios_listado`). |
| **Reservas de servicios** | `reservas_servicios` | Agenda, bloqueos, cobertura, tarifas, promociones y solicitudes de servicios. | `usuarios`, `entidades`, `servicios`, `cotizaciones`, `facturacion` |
| **Campañas** | `campanas` | Campañas de venta: partidas, costos, pérdidas, pagos, cobranza y análisis. | `entidades`, `productos`, `bodegas`, `facturacion`, `cotizaciones`, `reservas_servicios` |
| **Terceros** | `terceros` | Entidades terceras con máquinas, planes y usuarios. | `entidades`, `servicios`, `maquinas` |
| **Vehículos** | `vehiculos` | Flota de vehículos, documentos y observaciones. | — |
| **Geografía de Chile** | `geografia` | Catálogo geográfico CUT (región, provincia, comuna) e informes de entidades y flota por comuna, con mapas coropléticos. Detalle en [Geografía de Chile](#geografía-de-chile-geografia). | `entidades`, `vehiculos` |
| **Asistente IA** | `asistenteIA` | Transcripción, traducción, actas, análisis y OCR en el navegador con modelos locales y copiloto configurable. Detalle por funcionalidad en [Asistente IA](#asistente-ia-asistenteia). | Categoría de permisos 13 existente; `sistemaOpciones` para el copiloto |
| **Asistente de correos** | `asistenteCorreos` | Lee correos de casillas, los entiende con IA, cruza con el sistema del cliente y avisa. Detalle en [Asistente de correos](#asistente-de-correos-asistentecorreos). | `cron`; categoría de permisos 17 creada a mano (R-14) |
| **Tokens y OAuth (MCP)** | `tokens_listado` | Tokens de acceso con módulos y nivel (ver/editar/crear/borrar), clientes OAuth y accesos OAuth del servidor MCP; autónomo de `admin/MCP`. | — |

**Módulos de soporte.** No son módulos de negocio, pero forman parte del esqueleto de la aplicación.

| Módulo | Carpeta | Qué resuelve |
|---|---|---|
| **Principal y autenticación** | `main` | Login, recuperación de contraseña, pantalla principal con widgets y perfil. |
| **Archivos** | `archivos` | Explorador de archivos con widget `fileExplorer` y `ScopeAccess`; sin tablas propias. |
| **Sistema** | `sistema` | Datos y opciones de la empresa y del sistema. |
| **Inteligencia artificial** | `IA_module` | Consultas asistidas por IA sobre la base de datos y documentos. |
| **Tareas programadas** | `cron` | Motor cron (ADR-0026): jobs y ejecuciones; descubre los archivos `*Cron.php` de cada módulo. Categoría de permisos 16. |
| **Instalador** | `installer` | Instalación inicial de la plataforma (`admin/app/utils/installer.php`, scripts `files/*.sql`). |
| **Maquetación** | `root_maquetacion` | Demostraciones de UI; solo superadmin. |
| **Plataforma** | `root_plataforma` | Plantillas CRUD de referencia, permisos, instalación de módulos, runner de pruebas y opciones de plataforma; solo superadmin. |

## Asistente IA (`asistenteIA`)

Módulo de la categoría de permisos 13 (rutas bajo `asistenteIA/`). La transcripción, traducción, OCR y análisis corren **en el navegador** con modelos del catálogo local (`models/`); el servidor guarda solo texto, hablante y tiempos, nunca audio ni imágenes. Un modelo no instalado produce un error claro y no se pide a terceros. El módulo no se expone por MCP (`TokensConfig::EXCLUDED_MODULES`). Detalle técnico: `admin/app/modules/asistenteIA/README.md`. Instalación: «Actualizar Modulo» crea 13 tablas `asistente_ia_*`, 9 permisos y sus rutas. Todas las funcionalidades pendientes de verificación en navegador/BD están en [No verificado y pendiente](#no-verificado-y-pendiente).

### Conversaciones
Transcribe en vivo una conversación de dos o más hablantes (micrófono o audio subido), con hablantes A..F con nombre, traducción opcional por turno, resumen y acta. Ruta `asistenteIA/conversaciones/listado` (permiso «Asistente IA - Conversaciones»; cada usuario ve las suyas, nivel 4 todas; la sesión exige nivel 2). Depende de los modelos Whisper, Silero VAD, pyannote y wespeaker del catálogo.

### Skills
Mantenedor de los prompts del copiloto (clave inmutable, icono, turnos de contexto, orden, estado activo). Hay 9 sembradas (`ventas`, `ficha`, `facilitador`, `resumen`, `minuta`, `tareas`, `objeciones`, `soporte`, `tono`). Ruta `asistenteIA/skills/listado` (permiso «Asistente IA - Skills»). Solo las skills activas aparecen en el menú de la sesión.

### Copiloto (remoto, local y automático)
Sugiere respuestas durante la conversación en formato `advice` + `surface` (HTML saneado en servidor y mostrado en iframe sandbox). Modo `AsistenteIA_Modo`: 1 remoto (proveedor `chat_completions`, `anthropic` o `generic_json`), 2 local (LLM `llm-qwen2.5-0.5b` o `llm-smollm2-360m` en el navegador, ADR-0030) o 3 automático (cae a remoto si el modelo local no está descargado). Se configura en `sistemaOpciones` (`AsistenteIA_*`; solo responde con `AsistenteIA_Uso = 2`); la clave API se guarda cifrada y no llega al cliente. Ruta `.../sesion/copilot` (nivel 2, `RateLimiter` por usuario).

### Traductor
Traducción en tiempo real entre dos idiomas, con voz opcional. Motores: Translator API de Chrome, `opus-mt` (par directo o pivote por inglés) y `nllb-200-distilled-600M` (licencia `cc-by-nc-4.0`, solo uso interno o no comercial). Lee la traducción con voz local Supertonic-3 (`tts-local`, ADR-0032) o con la voz del sistema. Ruta `asistenteIA/traductor/listado` (permiso «Asistente IA - Traductor», tablas propias `asistente_ia_traductor_*`).

### Transcriptor de archivos
Transcribe un archivo de audio (wav, mp3, m4a, ogg, webm) con Whisper (Auto/Tiny/Base/Small), VAD y diarización de hasta 6 hablantes; el audio no se envía al servidor. Decodificación por trozos hasta 60 min solo para WAV y MP3. Ruta `asistenteIA/transcriptor/listado` (permiso «Asistente IA - Transcriptor de archivos»; sesión y guardado nivel 2).

### Actas y minutas
Almacena actas o minutas (texto plano, hasta 20000 caracteres), opcionalmente vinculadas a una conversación o transcripción del mismo dueño. CRUD Normal sin sesión ni exportación. Ruta `asistenteIA/actas/listado` (permiso «Asistente IA - Actas y minutas»).

### Análisis de texto
Aplica sentimiento, entidades (NER) o resumen a un texto troceado (hasta 40 trozos), en el navegador, y guarda el resultado en JSON. El resumen usa el LLM de `AsistenteIA_ModeloLocal`. Ruta `asistenteIA/analisis/listado` (permiso «Asistente IA - Análisis de texto»). Depende de `sentimiento-multilingue`, `ner-multilingue` y el LLM local.

### OCR
Reconoce texto de imágenes PNG, JPEG, WebP o BMP (hasta 10 MB) con tesseract.js vendorizado y el modelo `ocr-motor` (`spa+eng`); el servidor guarda solo el texto. Ruta `asistenteIA/ocr/listado` (permiso «Asistente IA - OCR»).

### Modelos locales
Catálogo de 27 modelos sembrados (Whisper, Silero, pyannote, wespeaker, opus-mt, sentimiento, NER, LLM, NLLB, voz, OCR): sincronizar archivos desde Hugging Face, descargar (uno por petición, tope de 6 GB, sha256) y verificar integridad. Ruta `asistenteIA/modelos/listado` (permiso «Asistente IA - Modelos locales»; lectura nivel 1, administración nivel 4). Todo rol que use el asistente necesita este permiso en nivel 1: de él cuelga la ruta autenticada que entrega los pesos al navegador (`.../archivo/@modelo/<Revision>/<Ruta>`). Requiere la carpeta `models/` fuera del docroot.

### Exportar TXT, SRT y VTT
Exporta el texto de una conversación, transcripción o sesión del traductor, con tiempos por turno y la traducción en segunda línea si existe. Rutas `.../view/@id/exportar` de Conversaciones, Transcriptor y Traductor (nivel 1, `RateLimiter`, nombre con fecha, auditoría sin contenido).

### Informe de uso
Totales de conversaciones, turnos, transcripciones, análisis y OCR, filtrables por fechas, tipo y usuario. Ruta `asistenteIA/informe/uso` (permiso «Asistente IA - Informe de uso», nivel 1). Cada usuario ve lo suyo; ver a todos requiere nivel 4 en Conversaciones. Sin tablas propias.

### Widgets (uso y modelos)
Dos widgets en la pantalla principal bajo «Asistente IA»: «Uso del asistente» (`/principal/asistenteIaUso`, conversaciones y turnos del usuario en 30 días, exige el permiso Conversaciones) y «Modelos locales listos» (`/principal/asistenteIaModelos`, modelos activos por tarea, exige el permiso Modelos locales).

## Asistente de correos (`asistenteCorreos`)

Módulo de la categoría de permisos 17. Lee correos de las casillas de una automatización, los entiende con IA, cruza la carga con el sistema del cliente (MCP o BD externa de solo lectura) y avisa por correo. Motor propio `Agente\` en `functions/agente/` y librerías en `vendors/libs/asistente-correos/` (PHP ≥ 8.3, `ext-sodium`, `ext-intl`). Instalación: «Actualizar Modulo» crea 22 tablas `asistente_correos_*` y 10 permisos; **no crea** la categoría 17 (R-14) y exige el módulo `cron`. No se expone por MCP. Detalle técnico: `admin/app/modules/asistenteCorreos/README.md`; decisión: ADR-0033.

### Automatizaciones
Ficha con pestañas de cada automatización (datos generales, operación, casillas, destinatarios, equivalencias, reglas, plantillas, panel). Ruta `asistenteCorreos/automatizaciones` (permiso «Asistente - Automatizaciones», CRUD Resumen; alta nivel 3, edición nivel 2; sin borrado). Los sub-controladores de pestaña usan este mismo permiso.

### Casillas
Casillas de la automatización (Gmail API, IMAP con contraseña e IMAP de Microsoft por OAuth), con prueba de conexión, listado de carpetas y enlace OAuth. Ruta `asistenteCorreos/automatizaciones/casillas` (permiso de Automatizaciones, nivel 2). Todo host contactado pasa por `NetworkGuard`.

### Destinatarios
Personas que reciben dudas y resúmenes por rol y estado activo. Ruta `asistenteCorreos/automatizaciones/destinatarios` (nivel 2, permiso de Automatizaciones).

### Equivalencias
Tabla de equivalencias de nombres para resolver lugares o entidades mencionadas en los correos; admite importar una semilla. Ruta `asistenteCorreos/automatizaciones/equivalencias` (nivel 2).

### Operación
Parámetros de operación de la automatización: modo prueba (`dry_run`, los envíos se simulan y se ven en el informe Correos enviados), topes de IA y envío real, que exige una prueba SMTP correcta reciente y confirmación. Ruta `asistenteCorreos/automatizaciones/operacion/update` (nivel 2).

### Panel
Resumen operativo por automatización: listados por tipo, vista previa de correos y acción «Reabrir vencidas» (reenvía dudas vencidas con enlace nuevo). Rutas `asistenteCorreos/automatizaciones/panel/*` (nivel 2).

### Reglas
Reglas globales base (`idAutomatizacion = 0`) y reglas propias por automatización, con historial y restauración de versiones. Rutas `asistenteCorreos/reglas` (permiso «Configuración - Reglas», CRUD Normal sin alta ni borrado, nivel máximo 2) y `asistenteCorreos/automatizaciones/reglas` (pestaña). Semillas en `installer/files/reglas/`.

### Plantillas
Plantillas de correo globales y por automatización, con vista previa, historial y restauración. Rutas `asistenteCorreos/plantillas` (permiso «Configuración - Plantillas», nivel máximo 2) y `asistenteCorreos/automatizaciones/plantillas` (pestaña).

### Credenciales
Secretos cifrados de cada automatización (SMTP, MCP, BD externa, IA, OAuth) con AEAD `sodium_crypto_secretbox` (clave derivada de `ENCODE_KEY_3`); la ficha solo muestra el estado y permite probar. Ruta `asistenteCorreos/credenciales` (permiso «Asistente - Credenciales»; edición nivel 2, alta y baja nivel 3). Sin este permiso no se ve ni el estado.

### BD externa
Conexión directa de solo lectura a la BD del cliente: descubrir el esquema, ver los planes de consulta y aprobarlos. El SQL generado por IA pasa por `SqlGuard` al guardar y al aprobar. Rutas `asistenteCorreos/credenciales/bdexterna/*` (permiso de Credenciales; consulta nivel 1, descubrir y aprobar nivel 2). Soporte opcional de `ext-pdo_pgsql` y `ext-pdo_sqlsrv`.

### Dudas públicas
Página sin sesión (`GET/POST /duda`, `admin/app/utils/userGuest.php`) donde un destinatario responde una duda mediante enlace firmado, de vencimiento acotado y uso único (aplicado en BD). `RateLimiter` por IP, CSP estricta y sin JavaScript. Controlador `asistenteCorreosDudaPublica`.

### Avisos públicos
Página sin sesión (`GET/POST /aviso`) para votar un aviso generado por el cruce con el sistema, con las mismas protecciones que las dudas. Controlador `asistenteCorreosAvisoPublico`.

### OAuth Gmail y Microsoft
Retorno del flujo OAuth2 de las casillas: `GET /oauth/gmail` y `GET /oauth/microsoft` (controlador `asistenteCorreosOauthPublico`). Los tokens se guardan en Credenciales, cifrados.

### Informe de Dudas
Dudas enviadas y sus respuestas. Ruta `asistenteCorreos/informes/dudas` (permiso «Informe Dudas», nivel 1; filtro, detalle y `exportExcel`).

### Informe de Avisos
Avisos generados por el cruce con el sistema. Ruta `asistenteCorreos/informes/avisos` (permiso «Informe Avisos», nivel 1; detalle y `exportExcel`).

### Informe de Correos enviados
Correos enviados o simulados (modo prueba). Ruta `asistenteCorreos/informes/enviados` (permiso «Informe Correos enviados», nivel 1; detalle y `exportExcel`).

### Informe de Costos IA
Consumo y costo de las llamadas a la IA, base de los topes diario y global. Ruta `asistenteCorreos/informes/costosIA` (permiso «Informe Costos IA», nivel 1; `exportExcel`).

### Informe de Log MCP
Consultas hechas al sistema externo (MCP). Ruta `asistenteCorreos/informes/logMCP` (permiso «Informe Log MCP», nivel 1; `exportExcel`).

### Informe de Corridas
Corridas de los procesos del asistente. Ruta `asistenteCorreos/informes/corridas` (permiso «Informe Corridas», nivel 1; detalle y `exportExcel`).

### Widgets del asistente
Cuatro widgets de la pantalla principal, todos con el permiso «Asistente - Automatizaciones»: Actividad (`/principal/asistenteActividad`), Costos IA (`/principal/asistenteCostosIA`), Infraestructura (`/principal/asistenteInfra`) y Por automatización (`/principal/asistentePorAutomatizacion`).

### Crons
Cinco jobs del motor cron (ADR-0026), inactivos al instalar (activar con `Sincronizar` y `Toggle` del módulo `cron`; requiere el crontab por minuto de `admin/app/modules/cron/README.md`):

- `asistenteCorreosIngestCron` (`*/10 * * * *`, 900 s): lee casillas, entiende con IA y envía dudas.
- `asistenteCorreosCheckCron` (`*/15 * * * *`, 600 s): cruza cada carga con el sistema del cliente y crea avisos (sin IA).
- `asistenteCorreosMaintenanceCron` (`*/30 * * * *`, 600 s): reabre dudas vencidas, aplica retención y alertas por fallos de job.
- `asistenteCorreosNotifyCron` (`0 * * * *`, 600 s): revalida avisos y envía el resumen por hora.
- `asistenteCorreosSummaryCron` (`5 * * * *`, 300 s): resumen diario a la hora local de cada automatización.

### No verificado y pendiente
- **Pendiente (diferido):** ciclo real de ingesta en modo prueba con casilla, MCP y clave Anthropic reales (TASK-032.3, V-24) y retirada del origen del módulo (TASK-032.8). Ambas están bloqueadas en `projects/asistente-correos/`.
- **No verificado por el agent:** Asistente IA en navegador (micrófono, WebGPU, descarga y carga de modelos, voz local en Chrome/Edge, Google Fonts bajo `require-corp`), «Actualizar Modulo» contra una BD real para las tablas de la Fase 2 y 3, y totales del Informe de uso contra MySQL. El usuario declaró correctas las pruebas manuales de las fases 1 a 3 sin detalle por paso.
- **No verificado:** envío real de correos y proveedores reales (Gmail, Microsoft, Anthropic) de `asistenteCorreos`.

## Geografía de Chile (`geografia`)

Módulo propietario de los informes geográficos de Chile (categoría de permisos 14 «Geografía Chile», rutas bajo `geografiaChile/`). Solo lee (`SELECT`) tablas de `entidades` y `vehiculos`; el DDL de apoyo (`CodCUT`, `CodISO`, `core_ubicacion_provincias`) viene de `migracion.sql` (ADR-0025) y no se revierte al desinstalar. Detalle técnico: `admin/app/modules/geografia/README.md`.

### Informe Catálogo Geográfico
Consulta el catálogo CUT de región, provincia y comuna. Ruta `geografiaChile/informe/catalogo` (informe, nivel 1). Controlador `informeGeografia`.

### Informe Entidades por Comuna
Cuenta y localiza las entidades por comuna con mapa coroplético. Ruta `geografiaChile/informe/entidadesGeografico` (informe, nivel 1). Depende de `entidades`.

### Informe Cobertura de Flota
Muestra la cobertura de la flota de vehículos por comuna. Ruta `geografiaChile/informe/vehiculosCobertura` (informe, nivel 1). Depende de `vehiculos`.

### Widget Clientes por región
Widget de la pantalla principal con los clientes agrupados por región (`geografiaWidgets`).

## Dependencias entre módulos

Cada installer declara sus dependencias en `ListDataModule()`. El instalador las verifica antes de instalar y `InstallModule` es idempotente (ADR-0013): se puede re-ejecutar como "Actualizar Módulo" sin perder datos.

### Dependencias declaradas

| Módulo | Depende de |
|---|---|
| `bodegas` | `usuarios`, `productos` |
| `asistenteCorreos` | `cron` (declarada en `ListDataModule()`) |
| `geografia` | `entidades`, `vehiculos` (declaradas en `ListDataModule()`) |
| `campanas` | `entidades`, `productos`, `bodegas`, `facturacion`, `cotizaciones`, `reservas_servicios` |
| `cotizaciones` | `usuarios`, `entidades`, `productos`, `servicios` |
| `facturacion` | `usuarios`, `entidades`, `productos`, `servicios` |
| `kanban` | `usuarios` |
| `reservas_servicios` | `usuarios`, `entidades`, `servicios`, `cotizaciones`, `facturacion` |
| `terceros` | `entidades`, `servicios`, `maquinas` |

```mermaid
flowchart LR
    usuarios --> bodegas
    productos --> bodegas
    usuarios --> cotizaciones
    entidades --> cotizaciones
    productos --> cotizaciones
    servicios --> cotizaciones
    usuarios --> facturacion
    entidades --> facturacion
    productos --> facturacion
    servicios --> facturacion
    usuarios --> kanban
    usuarios --> reservas_servicios
    entidades --> reservas_servicios
    servicios --> reservas_servicios
    cotizaciones --> reservas_servicios
    facturacion --> reservas_servicios
    entidades --> campanas
    productos --> campanas
    bodegas --> campanas
    facturacion --> campanas
    cotizaciones --> campanas
    reservas_servicios --> campanas
    entidades --> terceros
    servicios --> terceros
    maquinas --> terceros
    cron --> asistenteCorreos
```

`asistenteIA` no declara dependencias en el installer; en la práctica requiere la categoría de permisos 13 y, para el copiloto, `sistemaOpciones` (`root_plataforma`).

### Orden de instalación sugerido

Derivado de la tabla anterior; sirve para no dejar dependencias sin resolver al instalar o actualizar.

1. **Sin dependencias declaradas:** `usuarios`, `productos`, `servicios`, `entidades`, `maquinas`, `vehiculos`, `tokens_listado`, `sistema`, `archivos`, `main`, `root_maquetacion`, `root_plataforma`, `IA_module`, `installer`, `cron`.
2. **Sobre esa base:** `bodegas`, `cotizaciones`, `facturacion`, `kanban`, `terceros`, `reservas_espacios` (solo requiere `usuarios`), `asistenteCorreos` (requiere `cron`).
3. **Después:** `reservas_servicios`.
4. **Al final:** `campanas`.

`asistenteIA` y `asistenteCorreos` también dependen de datos previos que el installer no crea: las categorías de permisos 13 (Asistente IA) y 17 (Asistente Correos, riesgo R-14) deben existir en `core_permisos_categorias` antes de «Actualizar Modulo». Tras instalar `asistenteIA`, concederle a cada rol el permiso «Asistente IA - Modelos locales» en nivel 1 y descargar los modelos necesarios. Tras instalar `asistenteCorreos`, activar sus crons en el módulo `cron` y cargar credenciales por automatización.

### Otras dependencias

- `reservas_espacios` → `usuarios` (JOIN contra `usuarios_listado`).
- `campanas` enruta controladores de `facturacion` (`gestionDocumentos->View_1/View_2`, `gestionDocumentosPagos->*`) y de `bodegas` (`bodegasMovimiento->View_2`).
- `reservas_servicios` → `vendors/application/functions_commons/FunctionsReservaServicios.php` (ADR-0010, que sustituye a ADR-0005).
- `asistenteIA` y `asistenteCorreos` → opciones `AsistenteIA_*` y `AsistenteCorreos_*` de `core_sistemas.Config_Opciones` (edición en `sistemaOpciones`) y claves `Seguridad_*` de sesión (`asistenteCorreos`).
- `asistenteCorreos` → `cron` (motor de jobs), `ENCODE_KEY_3` (cifrado de secretos), binarios `tesseract` y `pdftoppm` para OCR de adjuntos.
- `asistenteIA` → carpeta `models/` fuera del docroot y librerías vendorizadas en `admin/public/vendor/asistente/`.
- Todos los módulos → tablas `core_*` (`core_estados`, `core_ubicacion_*`, `core_permisos_*`, `core_sistemas`).

---

## Documentación relacionada

- [README.md](README.md) — visión general, demo, SDD y reglas.
- [AGENTES.md](AGENTES.md) — agents, skills, specs y tasks.
- [ARCHITECTURE.md](ARCHITECTURE.md) — arquitectura, componentes de seguridad y capa de datos.
- [DATABASE.md](DATABASE.md) — modelo de datos y diagrama ER.
- [FEATURES.md](FEATURES.md) — funcionalidades y módulos con capturas.
- [INSTALLATION.md](INSTALLATION.md) — requisitos, instalación y configuración.
- [OPERATIONS.md](OPERATIONS.md) — escalabilidad, cambios, backups y DRP.
- [SECURITY.md](SECURITY.md) — modelo de seguridad, permisos y niveles de acceso.
