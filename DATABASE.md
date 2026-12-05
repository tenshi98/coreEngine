# Base de datos de coreEngine

Diagrama entidad-relación del **núcleo** (`core_*`, `usuarios_*`) y del módulo **`reservas_espacios`** (`solicitantes_*`, `espacios_*`, `recursos_*`, `reservas_*`, catálogos asociados).

> El diagrama es una fotografía del modelo del núcleo y del módulo de reservas. Los demás módulos crean sus tablas, índices y semillas desde su propio `installer/`. La verdad interna de DDL, índices y transacciones vive en `docs/architecture/data/`.

---

## Tabla de contenidos

- [Mapa de tablas](#mapa-de-tablas)
- [Diagrama ER](#diagrama-er)
- [Tablas de módulos de IA](#tablas-de-módulos-de-ia)
  - [asistenteIA](#asistenteia-13-tablas)
  - [asistenteCorreos](#asistentecorreos-22-tablas)
  - [Claves de Config_Opciones de los módulos de IA](#claves-de-config_opciones-de-los-módulos-de-ia)
  - [Notas comunes](#notas-comunes-de-las-tablas-de-ia)
- [Convenciones y reglas](#convenciones-y-reglas)
- [DDL y migraciones](#ddl-y-migraciones)
- [Documentación relacionada](#documentación-relacionada)

---

## Mapa de tablas

| Grupo | Tablas | Propósito |
|---|---|---|
| **Ubicación y configuración** | `core_ubicacion_ciudad`, `core_ubicacion_comunas`, `core_temas`, `core_config_email`, `core_config_map`, `core_sistemas` | Datos del sistema, ubicación geográfica, tema visual y motores de email/mapa. |
| **Permisos y menús** | `core_iconos_colores`, `core_permisos_categorias`, `core_permisos_listado`, `core_permisos_listado_rutas`, `core_permisos_listado_rutas_metodo`, `core_permisos_listado_tipo`, `core_permisos_listado_level_limit`, `core_posicion_menu` | Categorías, permisos, rutas, verbos y niveles de acceso. |
| **Usuarios y accesos** | `usuarios_listado`, `usuarios_accesos`, `usuarios_listado_observaciones`, `usuarios_listado_permisos`, `usuarios_checkbrute`, `core_tipos_usuario`, `core_estados`, `core_sexo` | Usuarios, accesos, permisos asignados, intentos fallidos y catálogos. |
| **Solicitantes** | `solicitantes_listado`, `solicitantes_listado_contactos`, `solicitantes_listado_observaciones` | Personas que solicitan reservas, sus contactos y observaciones. |
| **Espacios y recursos** | `espacios_categorias`, `espacios_listado`, `recursos_listado`, `core_tipos_cobro` | Espacios reservables, categorías, recursos y tipos de cobro. |
| **Reservas** | `reservas_listado`, `reservas_listado_eventos`, `reservas_listado_recursos`, `estados_listado`, `periodicidad_listado`, `unidades_listado` | Reservas, eventos, recursos solicitados, estados, periodicidad y unidades. |

---

## Diagrama ER

```mermaid
erDiagram

    %% ----------------------------------------------------
    %% CORE - UBICACIÓN Y CONFIGURACIÓN
    %% ----------------------------------------------------
    core_ubicacion_ciudad ||--o{ core_ubicacion_comunas : "tiene"
    core_ubicacion_ciudad ||--o{ core_sistemas : "Sistema_idCiudad"
    core_ubicacion_ciudad ||--o{ usuarios_listado : "idCiudad"
    core_ubicacion_ciudad ||--o{ solicitantes_listado : "idCiudad"
    core_ubicacion_ciudad ||--o{ solicitantes_listado_contactos : "idCiudad"

    core_ubicacion_comunas ||--o{ core_sistemas : "Sistema_idComuna"
    core_ubicacion_comunas ||--o{ usuarios_listado : "idComuna"
    core_ubicacion_comunas ||--o{ solicitantes_listado : "idComuna"
    core_ubicacion_comunas ||--o{ solicitantes_listado_contactos : "idComuna"

    core_temas ||--o{ core_sistemas : "Sistema_idTema"
    core_config_email ||--o{ core_sistemas : "Config_Opciones.Config_motorEmail (JSON)"
    core_config_map ||--o{ core_sistemas : "Config_Opciones.Config_motorMap (JSON)"

    %% ----------------------------------------------------
    %% CORE - PERMISOS Y MENÚS
    %% ----------------------------------------------------
    core_iconos_colores ||--o{ core_permisos_categorias : "IdIconColor"
    core_permisos_categorias ||--o{ core_permisos_listado : "idPermisosCat"
    core_estados ||--o{ core_permisos_listado : "idEstado"
    core_permisos_listado_tipo ||--o{ core_permisos_listado : "idTipo"
    core_permisos_listado_level_limit ||--o{ core_permisos_listado : "idLevelLimit"
    core_permisos_listado_level_limit ||--o{ core_permisos_listado_rutas : "idLevelLimit"
    core_permisos_listado_level_limit ||--o{ usuarios_listado_permisos : "idLevelLimit"

    core_permisos_listado ||--o{ core_permisos_listado_rutas : "idPermisos"
    core_permisos_listado ||--o{ usuarios_listado_permisos : "idPermisos"
    core_permisos_listado_rutas_metodo ||--o{ core_permisos_listado_rutas : "idMetodo"

    %% ----------------------------------------------------
    %% USUARIOS Y ACCESOS
    %% ----------------------------------------------------
    core_tipos_usuario ||--o{ usuarios_listado : "idTipoUsuario"
    core_estados ||--o{ usuarios_listado : "idEstado"
    core_posicion_menu ||--o{ usuarios_listado : "idMenuPosicion"

    usuarios_listado ||--o{ usuarios_accesos : "idUsuario"
    usuarios_listado ||--o{ usuarios_listado_observaciones : "idUsuario"
    usuarios_listado ||--o{ usuarios_listado_permisos : "idUsuario"
    usuarios_listado ||--o{ reservas_listado_eventos : "idUsuario"

    core_sistemas ||--o{ usuarios_accesos : "idSistema"
    core_estados ||--o{ usuarios_accesos : "idEstado"

    %% ----------------------------------------------------
    %% SOLICITANTES
    %% ----------------------------------------------------
    core_estados ||--o{ solicitantes_listado : "idEstado"
    core_sexo ||--o{ solicitantes_listado : "idSexo"

    solicitantes_listado ||--o{ solicitantes_listado_contactos : "idSolicitante"
    solicitantes_listado ||--o{ solicitantes_listado_observaciones : "idSolicitante"
    solicitantes_listado ||--o{ reservas_listado : "idSolicitante"

    core_tipos_contactos ||--o{ solicitantes_listado_contactos : "idTipoContacto"
    core_estados ||--o{ solicitantes_listado_contactos : "idEstado"

    %% ----------------------------------------------------
    %% ESPACIOS Y RECURSOS
    %% ----------------------------------------------------
    espacios_categorias ||--o{ espacios_listado : "idCategoria"
    core_estados ||--o{ espacios_listado : "idEstado"

    core_tipos_cobro ||--o{ recursos_listado : "idTipoCobro"
    recursos_listado ||--o{ reservas_listado_recursos : "idRecurso"

    %% ----------------------------------------------------
    %% RESERVAS
    %% ----------------------------------------------------
    estados_listado ||--o{ reservas_listado : "idEstadoReserva"
    unidades_listado ||--o{ reservas_listado : "idUnidades"
    periodicidad_listado ||--o{ reservas_listado : "idPeriodicidad"
    espacios_listado ||--o{ reservas_listado : "idEspacio"

    reservas_listado ||--o{ reservas_listado_eventos : "idReserva"
    reservas_listado ||--o{ reservas_listado_recursos : "idReserva"

    %% ----------------------------------------------------
    %% ENTIDADES Y SUS CAMPOS (DEFINICIÓN)
    %% ----------------------------------------------------
    core_config_email {
        int idConfigEmail PK
        string Nombre
    }

    core_config_map {
        int idConfigMap PK
        string Nombre
    }

    core_estados {
        int idEstado PK
        string Nombre
        string Color
    }

    core_iconos_colores {
        int idColor PK
        string Nombre
    }

    core_permisos_categorias {
        int idPermisosCat PK
        string Nombre
        string Icon
        int IdIconColor FK
        string Descripcion
        string Carpeta
    }

    core_permisos_listado {
        int idPermisos PK
        int idPermisosCat FK
        int idEstado FK
        int idTipo FK
        string Nombre
        string Descripcion
        int idLevelLimit FK
        string RutaWeb
        string RutaController
    }

    core_permisos_listado_level_limit {
        int idLevelLimit PK
        string Nombre
        string NombreCorto
        string Objetivo
    }

    core_permisos_listado_rutas {
        int idRutas PK
        int idPermisos FK
        int idMetodo FK
        string RutaWeb
        string RutaController
        string Descripcion
        int idLevelLimit FK
        string Controller
    }

    core_permisos_listado_rutas_metodo {
        int idMetodo PK
        string Nombre
    }

    core_permisos_listado_tipo {
        int idTipo PK
        string Nombre
    }

    core_posicion_menu {
        int idMenuPosicion PK
        string Nombre
    }

    core_sexo {
        int idSexo PK
        string Nombre
        string Mascota
    }

    core_sistemas {
        int idSistema PK
        string Sistema_Nombre
        string Sistema_Email
        string Sistema_Rut
        int Sistema_idCiudad FK
        int Sistema_idComuna FK
        string Sistema_Direccion
        string Sistema_IMGLogo
        int Sistema_idTema FK
        string Contacto_Nombre
        string Contacto_Fono1
        string Contacto_Fono2
        string Contacto_Fax
        string Contacto_Email
        string Contacto_Web
        string RepresentanteNombre
        string RepresentanteRut
        string RepresentanteFono
        string RepresentanteEmail
        double Latitud
        double Longitud
        string Social_X
        string Social_Facebook
        string Social_Instagram
        string Social_Linkedin
        string Config_Opciones "JSON con 65 opciones de configuracion (SystemConfigService::KEYS)"
    }

    core_temas {
        int idTema PK
        string Nombre
    }

    core_tipos_cobro {
        int idTipoCobro PK
        string Nombre
    }

    core_tipos_contactos {
        int idTipoContacto PK
        string Nombre
    }

    core_tipos_usuario {
        int idTipoUsuario PK
        string Nombre
    }

    core_ubicacion_ciudad {
        int idCiudad PK
        string Nombre
        string Wheater
    }

    core_ubicacion_comunas {
        int idComuna PK
        int idCiudad FK
        string Nombre
        string Wheater
    }

    espacios_categorias {
        int idCategoria PK
        string Nombre
    }

    espacios_listado {
        int idEspacio PK
        int idCategoria FK
        int idEstado FK
        string Nombre
        int nMaxPersonas
    }

    estados_listado {
        int idEstadoReserva PK
        string Nombre
        string Color
    }

    periodicidad_listado {
        int idPeriodicidad PK
        string Nombre
    }

    recursos_listado {
        int idRecurso PK
        string Nombre
        int idTipoCobro FK
        int Valor
    }

    reservas_listado {
        int idReserva PK
        int idEstadoReserva FK
        int idSolicitante FK
        int idUnidades FK
        date Fecha
        tinyint Fecha_Dia
        tinyint Fecha_Semana
        tinyint Fecha_Mes
        smallint Fecha_Ano
        time Hora_Inicio
        time Hora_Termino
        int idPeriodicidad FK
        smallint NAsistentes
        int idEspacio FK
        string Observaciones
        int Costo
        string CentroCosto
    }

    reservas_listado_eventos {
        int idEvento PK
        int idReserva FK
        int idUsuario FK
        string Evento
        date FechaCreacion
    }

    reservas_listado_recursos {
        int idRecursoSolicitado PK
        int idReserva FK
        int idRecurso FK
    }

    solicitantes_listado {
        int idSolicitante PK
        int idEstado FK
        int idSexo FK
        string password
        string Nombre
        string ApellidoPat
        string ApellidoMat
        string Rut
        int idCiudad FK
        int idComuna FK
        string Direccion
        string Direccion_img
        date FNacimiento
        string Email
        string Fono1
        string Fono2
        string Social_X
        string Social_Facebook
        string Social_Instagram
        string Social_Linkedin
        string IP_Client
        string Agent_Transp
        date Ultimo_acceso
    }

    solicitantes_listado_contactos {
        int idContacto PK
        int idSolicitante FK
        string Nombre
        string ApellidoPat
        string ApellidoMat
        string Email
        string Rut
        string Fono1
        string Fono2
        int idCiudad FK
        int idComuna FK
        string Direccion
        int idTipoContacto FK
        string Cargo
        int idEstado FK
    }

    solicitantes_listado_observaciones {
        int idObservaciones PK
        int idSolicitante FK
        string Observacion
        date FechaCreacion
    }

    unidades_listado {
        int idUnidades PK
        string Nombre
    }

    usuarios_accesos {
        int idAcceso PK
        int idUsuario FK
        date Fecha
        time Hora
        datetime DateTime
        string IP_Client
        string Agent_Transp
        int idSistema FK
        string token
        datetime expiration_date
        int idEstado FK
    }

    usuarios_checkbrute {
        int idAcceso PK
        date Fecha
        time Hora
        string DateTime
        string Email
        string Password
        string IP_Client
        string Agent_Transp
    }

    usuarios_listado {
        int idUsuario PK
        string password
        int idTipoUsuario FK
        int idEstado FK
        string email
        string Nombre
        string Rut
        date fNacimiento
        string Fono
        int idCiudad FK
        int idComuna FK
        string Direccion
        string Direccion_img
        date Ultimo_acceso
        string Social_X
        string Social_Facebook
        string Social_Instagram
        string Social_Linkedin
        string IP_Client
        string Agent_Transp
        int idMenuPosicion FK
    }

    usuarios_listado_observaciones {
        int idObservaciones PK
        int idUsuario FK
        string Observacion
        date FechaCreacion
    }

    usuarios_listado_permisos {
        int idPermisoUsuario PK
        int idUsuario FK
        int idPermisos FK
        int idLevelLimit FK
        date fechaCreacion
    }
```

---

## Tablas de módulos de IA

Fuente de verdad: `listTables()`, `optimizeTables()` y `seedCatalogs()` de `admin/app/modules/asistenteIA/installer/asistenteIAInstaller.php` y `admin/app/modules/asistenteCorreos/installer/asistenteCorreosInstaller.php`. Estos módulos **no tienen claves foráneas**: las relaciones de los diagramas son lógicas (columna `id*` que apunta a otra tabla) y las garantiza el controlador. Solo se listan las columnas clave; el resto está en el installer.

### asistenteIA (13 tablas)

Texto libre en `utf8mb4_unicode_ci` (conversaciones en ru/uk y otros alfabetos); códigos cortos (`Hablante`, `Idioma`, `Clave`, `Tarea`) en `latin1`. Todas llevan `PRIMARY KEY` autoincremental.

#### Conversaciones y traductor

| Tabla | Propósito | Columnas clave | Índices |
|---|---|---|---|
| `asistente_ia_conversaciones` | Conversación bilingüe (copiloto en vivo) de un usuario. | `idConversacion` (PK), `idUsuario`, `Titulo`, `IdiomaA`, `IdiomaB`, `FechaCreacion`; `Resumen`, `Acta` (mediumtext), `FechaResumen` (nulos). | `idx_..._usuario_fecha (idUsuario, FechaCreacion)`, `idx_..._titulo (Titulo)` |
| `asistente_ia_turnos` | Intervenciones de una conversación. | `idTurno` (PK), `idConversacion`, `idUsuario`, `Hablante`, `Idioma`, `Texto`, `Traduccion`, `FechaCreacion`; `InicioMs`, `FinMs`, `Sentimiento`, `Entidades` (nulos). | `idx_..._conversacion (idConversacion, idTurno)`, `idx_..._usuario (idUsuario)` |
| `asistente_ia_hablantes` | Nombre asignado a cada hablante (A..F) de una conversación. | `idHablante` (PK), `idConversacion`, `Hablante`, `Nombre`. | **UNIQUE** `uk_..._conversacion_hablante (idConversacion, Hablante)` |
| `asistente_ia_traductor_conversaciones` | Clon independiente de `conversaciones` para el Traductor (sin `Resumen`/`Acta`). | `idConversacion` (PK), `idUsuario`, `Titulo`, `IdiomaA`, `IdiomaB`, `FechaCreacion`. | `idx_..._usuario_fecha`, `idx_..._titulo` |
| `asistente_ia_traductor_turnos` | Clon de `turnos` para el Traductor (sin `Sentimiento`/`Entidades`). | `idTurno` (PK), `idConversacion`, `idUsuario`, `Hablante`, `Idioma`, `Texto`, `Traduccion`, `InicioMs`, `FinMs`. | `idx_..._conversacion`, `idx_..._usuario` |

#### Skills, transcripciones, actas, análisis y OCR

| Tabla | Propósito | Columnas clave | Índices |
|---|---|---|---|
| `asistente_ia_skills` | Skills del copiloto (prompt por caso de uso). | `idSkill` (PK), `idEstado` (1 activa / 2 inactiva, `core_estados`), `Clave` (slug), `Nombre`, `Descripcion`, `Icono` (Bootstrap Icons), `ContextTurns`, `Orden`, `Prompt`. | **UNIQUE** `uk_..._clave (Clave)`, `idx_..._estado (idEstado, Orden)` |
| `asistente_ia_transcripciones` | Transcripción de un audio. | `idTranscripcion` (PK), `idUsuario`, `Titulo`, `Idioma`, `NombreArchivo`, `DuracionSeg`, `Modelo`, `FechaCreacion`. | `idx_..._usuario_fecha (idUsuario, FechaCreacion)` |
| `asistente_ia_transcripciones_segmentos` | Segmentos con tiempos y hablante de una transcripción. | `idSegmento` (PK), `idTranscripcion`, `idUsuario`, `Hablante`, `InicioMs`, `FinMs`, `Texto`. | `idx_..._transcripcion_inicio (idTranscripcion, InicioMs)` |
| `asistente_ia_actas` | Actas y minutas generadas. | `idActa` (PK), `idUsuario`, `idConversacion` y `idTranscripcion` (opcionales), `Titulo`, `Tipo` (`acta`/`minuta`), `Contenido` (mediumtext), `idEstado`, `FechaCreacion`. | `idx_..._usuario_fecha`, `idx_..._conversacion (idConversacion)` |
| `asistente_ia_analisis` | Análisis de texto. | `idAnalisis` (PK), `idUsuario`, `Titulo`, `Tarea` (`sentimiento`/`entidades`/`resumen`), `TextoOrigen`, `Resultado` (JSON en mediumtext), `Modelo`, `FechaCreacion`. | `idx_..._usuario_fecha` |
| `asistente_ia_ocr` | Resultados de OCR. | `idOcr` (PK), `idUsuario`, `Titulo`, `Tarea` (solo `ocr`), `NombreArchivo`, `Texto` (mediumtext), `Modelo`, `FechaCreacion`. | `idx_..._usuario_fecha` |

#### Catálogo de modelos locales

| Tabla | Propósito | Columnas clave | Índices |
|---|---|---|---|
| `asistente_ia_modelos` | Catálogo de modelos descargables a `models/`. | `idModelo` (PK), `idEstado` (1 activo / 2 inactivo), `Clave` (inmutable), `Repositorio` (Hugging Face), `Revision` (SHA de commit de 40 hex, nunca `main`), `Variantes` (`q8`, `fp32`, `q4f16`), `Tarea`, `Licencia`, `EstadoDescarga` (1 pendiente, 2 descargando, 3 listo, 4 error), `TamanoBytes`, `FechaDescarga`, `Orden`. | **UNIQUE** `uk_..._clave (Clave)`, `idx_..._tarea_estado (Tarea, idEstado)` |
| `asistente_ia_modelos_archivos` | Archivos de cada modelo (tabla hija por `idModelo`). | `idArchivo` (PK), `idModelo`, `Ruta` (relativa, sin `..`), `Sha256` (nulo si el origen no lo publica), `TamanoBytes`, `Estado` (1 pendiente, 2 ok con hash de origen, 3 corrupto, 4 ok sin hash de origen: sha256 calculado en la primera descarga). | **UNIQUE** `uk_..._modelo_ruta (idModelo, Ruta)` |

**Semillas.** Las dos se insertan con `INSERT ... SELECT ... WHERE NOT EXISTS` (no `INSERT IGNORE`: la tabla no tiene una clave natural en la PK y reservaría un `AUTO_INCREMENT` por fila en cada actualización), de modo que "Actualizar Modulo" no pisa las ediciones.
- `asistente_ia_skills`: 9 skills (`ventas`, `ficha`, `facilitador`, `resumen`, `minuta`, `tareas`, `objeciones`, `soporte`, `tono`).
- `asistente_ia_modelos` + `asistente_ia_modelos_archivos`: catálogo base con revisión fija y `Sha256` de origen (Whisper tiny/base/small, pyannote-segmentation, WeSpeaker, Silero VAD, opus-mt por par de idiomas, NLLB-200, sentimiento y NER multilingües, Qwen2.5-0.5B, SmolLM2-360M, Supertonic-3 y datos de idioma de tesseract).

```mermaid
erDiagram
    usuarios_listado ||--o{ asistente_ia_conversaciones : "idUsuario"
    asistente_ia_conversaciones ||--o{ asistente_ia_turnos : "idConversacion"
    asistente_ia_conversaciones ||--o{ asistente_ia_hablantes : "idConversacion"
    asistente_ia_conversaciones |o--o{ asistente_ia_actas : "idConversacion (opcional)"
    usuarios_listado ||--o{ asistente_ia_traductor_conversaciones : "idUsuario"
    asistente_ia_traductor_conversaciones ||--o{ asistente_ia_traductor_turnos : "idConversacion"
    usuarios_listado ||--o{ asistente_ia_transcripciones : "idUsuario"
    asistente_ia_transcripciones ||--o{ asistente_ia_transcripciones_segmentos : "idTranscripcion"
    asistente_ia_transcripciones |o--o{ asistente_ia_actas : "idTranscripcion (opcional)"
    usuarios_listado ||--o{ asistente_ia_analisis : "idUsuario"
    usuarios_listado ||--o{ asistente_ia_ocr : "idUsuario"
    core_estados ||--o{ asistente_ia_skills : "idEstado"
    core_estados ||--o{ asistente_ia_actas : "idEstado"
    core_estados ||--o{ asistente_ia_modelos : "idEstado"
    asistente_ia_modelos ||--o{ asistente_ia_modelos_archivos : "idModelo"

    asistente_ia_conversaciones {
        int idConversacion PK
        int idUsuario
        string Titulo
        string IdiomaA
        string IdiomaB
        datetime FechaCreacion
        text Resumen
        mediumtext Acta
        datetime FechaResumen
    }
    asistente_ia_turnos {
        int idTurno PK
        int idConversacion
        string Hablante
        text Texto
        text Traduccion
        int InicioMs
        int FinMs
        string Sentimiento
        text Entidades
    }
    asistente_ia_skills {
        int idSkill PK
        int idEstado
        string Clave UK
        string Nombre
        text Prompt
    }
    asistente_ia_modelos {
        int idModelo PK
        int idEstado
        string Clave UK
        string Repositorio
        string Revision
        string Tarea
        tinyint EstadoDescarga
    }
    asistente_ia_modelos_archivos {
        int idArchivo PK
        int idModelo
        string Ruta
        char Sha256
        tinyint Estado
    }
    asistente_ia_actas {
        int idActa PK
        int idConversacion
        int idTranscripcion
        string Tipo
        mediumtext Contenido
    }
    asistente_ia_hablantes {
        int idHablante PK
        int idConversacion
        string Hablante
        string Nombre
    }
```

### asistenteCorreos (22 tablas)

Todas (salvo `asistente_correos_bd_esquema`, ver abajo) llevan `idAutomatizacion`: una **automatización** es un cliente/tenant con su casilla, reglas, plantillas y credenciales. Texto en `utf8mb4_unicode_ci` (las únicas tablas sin columnas `utf8mb4` son `credenciales`, `dudas_cargas` y `costos_ia`). Fechas en `datetime`; los JSON (`*_json`) son `text`/`mediumtext`.

#### Configuración por automatización

| Tabla | Propósito | Columnas clave | Índices |
|---|---|---|---|
| `asistente_correos_automatizaciones` | Cabecera y parámetros de cada automatización. | `idAutomatizacion` (PK), `name`, `timezone`, `active` (def. 0), `dry_run` (def. 1), `max_questions_run`, `max_questions_day`, `llm_model`, `ai_max_usd_day` (tope diario de IA), `link_ttl_hours`, `grace_min`, `window_hours`, `check_every_min`, `notify_every_min`, `summary_hour`, `retention_days`, `brand_name`, `brand_footer`, `smtp_last_ok`. | **UNIQUE** `uk_..._name (name)` |
| `asistente_correos_destinatarios` | Quién recibe las dudas y los avisos. | `recipient_id` (PK), `idAutomatizacion`, `email`, `name`, `role`, `user_id`, `active`. | **UNIQUE** `uk_..._auto_email_role (idAutomatizacion, email, role)`, `idx_..._auto_role_active` |
| `asistente_correos_credenciales` | Credenciales por tipo (`kind`) de la automatización. | `credential_id` (PK), `idAutomatizacion`, `kind`, `payload_enc` (**cifrado**), `updated_by`, `updated`. | **UNIQUE** `uk_..._auto_kind (idAutomatizacion, kind)` |
| `asistente_correos_reglas` | Reglas del agente (texto o JSON) editables. | `rule_id` (PK), `idAutomatizacion` (**0 = base global**), `rule_key`, `format` (`text`/`json`), `content`, `updated_by`. | **UNIQUE** `uk_..._auto_key (idAutomatizacion, rule_key)` |
| `asistente_correos_plantillas` | Plantillas de correo (HTML y texto) con su asunto. | `template_id` (PK), `idAutomatizacion`, `name`, `html_body`, `text_body`, `subject`. | **UNIQUE** `uk_..._auto_name (idAutomatizacion, name)` |
| `asistente_correos_versiones` | Historial de versiones de reglas y plantillas. | `version_id` (PK), `idAutomatizacion`, `tipo`, `clave`, `content`, `created_by`. | `idx_..._tipo_clave (tipo, idAutomatizacion, clave, version_id)` |
| `asistente_correos_equivalencias` | Alias aprendidos (texto del correo a valor canónico del sistema). | `alias_id` (PK), `idAutomatizacion`, `kind`, `scope`, `scope_value`, `key_norm`, `place_id`, `value`, `source`, `question_id`, `uses`, `contradictions`, `health`, `needs_review`, `active`. | `idx_..._lookup (idAutomatizacion, kind, key_norm(150), active)` |

#### Buzones y mensajes

| Tabla | Propósito | Columnas clave | Índices |
|---|---|---|---|
| `asistente_correos_casillas` | Buzones a leer (IMAP, Gmail API o Microsoft). | `mailbox_id` (PK), `idAutomatizacion`, `name`, `email`, `source_type`, `host`, `port`, `security`, `provider`, `auth_type`, `username`, `secret_enc` (**cifrado**), `folders`, `filter_from`, `since_date`, `max_per_run`, `last_ok`, `last_error`, `active`. | `idx_..._auto_active (idAutomatizacion, active)` |
| `asistente_correos_checkpoints` | Último UID/marca leída por casilla y carpeta (lectura incremental). | `checkpoint_id` (PK), `idAutomatizacion`, `mailbox_id`, `folder`, `uid_validity`, `last_uid`, `last_ts_ms`. | **UNIQUE** `uk_..._mailbox_folder (mailbox_id, folder)` |
| `asistente_correos_mensajes` | Correos leídos y su estado de proceso. | `message_id` (PK), `idAutomatizacion`, `mailbox_id`, `rfc_message_id`, `folder`, `received`, `sender`, `subject`, `body_text`, `status`, `discard_reason`, `tipo`, `flow`, `extract_json`, `result_json`, `tries`, `error`, `processed`, `content_purged`. | **UNIQUE** `uk_..._auto_rfc (idAutomatizacion, rfc_message_id(190))`, `idx_..._auto_status`, `idx_..._received` |
| `asistente_correos_adjuntos` | Adjuntos del correo y su validación. | `attachment_id` (PK), `idAutomatizacion`, `message_id`, `filename`, `mime`, `size_bytes`, `sha1`, `part_ref`, `read_method`, `text_extracted`, `validation_json`, `valid`, `file_path`. | `idx_..._message (message_id)` |
| `asistente_correos_cargas` | Casos (cargas) extraídos de un correo y su cruce con el sistema. | `case_id` (PK), `idAutomatizacion`, `message_id`, `item_key`, `container`, `booking`, `shipment_ref`, `flow`, `data_json`, `state`, `decided`, `order_id`, `cross_state`, `cross_json`, `cross_checked`, `cross_done`. | **UNIQUE** `uk_..._message_item (message_id, item_key)`, `idx_..._auto_state`, `idx_..._auto_cross (idAutomatizacion, state, cross_done, received)`, `idx_..._container` |

#### Dudas, avisos y envíos

| Tabla | Propósito | Columnas clave | Índices |
|---|---|---|---|
| `asistente_correos_dudas` | Preguntas al humano cuando el agente no resuelve un dato. | `question_id` (PK), `idAutomatizacion`, `token` (enlace público), `kind`, `level`, `field`, `flow`, `canon`, `text`, `context`, `message_id`, `candidates_json`, `proposal_place_id`, `proposal_conf`, `status`, `sent`, `answered`, `answered_by`, `answered_via`, `answer_json`, `link_used`, `link_used_at`. | `idx_..._auto_status`, `idx_..._auto_canon (idAutomatizacion, canon(150))` |
| `asistente_correos_dudas_cargas` | Relación duda-caso (N:M). Sin `idAutomatizacion` ni columnas de texto. | `id` (PK), `question_id`, `case_id`. | **UNIQUE** `uk_..._question_case (question_id, case_id)` |
| `asistente_correos_avisos` | Avisos de discrepancia entre correo y sistema. | `alert_id` (PK), `idAutomatizacion`, `case_id`, `kind`, `point`, `flow`, `mail_value`, `system_value`, `order_id`, `executed`, `sig` (firma sha1), `status`, `notified`, `outbox_id`, `feedback`, `feedback_by`, `feedback_at`. | **UNIQUE** `uk_..._auto_sig (idAutomatizacion, sig)`, `idx_..._auto_status (idAutomatizacion, status, created)` |
| `asistente_correos_enviados` | Bandeja de salida (correos de dudas/avisos). | `outbox_id` (PK), `idAutomatizacion`, `kind`, `question_id`, `recipient_id`, `to_email`, `subject`, `status`, `error`, `preview_path`. | `idx_..._question_status`, `idx_..._auto_created` |

#### Operación, costos y auditoría

| Tabla | Propósito | Columnas clave | Índices |
|---|---|---|---|
| `asistente_correos_corridas` | Ejecuciones de los procesos cron. | `run_id` (PK), `idAutomatizacion`, `process`, `started`, `finished`, `stats_json`, `error`. | `idx_..._started`, `idx_..._auto_started` |
| `asistente_correos_costos_ia` | Consumo de tokens y costo por llamada al modelo. | `usage_id` (PK), `idAutomatizacion`, `purpose`, `model`, `tokens_in`, `tokens_out`, `cost_usd` (`decimal(10,5)`), `message_id`. | `idx_..._auto_created` |
| `asistente_correos_log_mcp` | Registro de llamadas a herramientas MCP. | `log_id` (PK), `idAutomatizacion`, `tool`, `items`, `ok_items`, `ms`, `error`, `process`. | `idx_..._auto_created` |
| `asistente_correos_acciones` | Decisiones/acciones ya ejecutadas (idempotencia). | `action_id` (PK), `idAutomatizacion`, `decision`, `action`, `ref`, `detail_json`. | **UNIQUE** `uk_..._auto_dec_act_ref (idAutomatizacion, decision, action, ref(150))`, `idx_..._auto_created` |

#### BD externa

| Tabla | Propósito | Columnas clave | Índices |
|---|---|---|---|
| `asistente_correos_bd_esquema` | Esquema descubierto de la BD externa de la automatización. Su **PK es `idAutomatizacion`** (una fila por automatización). | `idAutomatizacion` (PK), `schema_hash`, `schema_text`, `tables_json`, `updated`. | Solo PK |
| `asistente_correos_bd_planes` | Consulta SQL planificada por herramienta, ligada a un `schema_hash`. | `plan_id` (PK), `idAutomatizacion`, `tool`, `schema_hash`, `sql_text`, `status`. | **UNIQUE** `uk_..._auto_tool (idAutomatizacion, tool)` |

**Semilla.** `seedCatalogs()` carga las **reglas base** (`idAutomatizacion = 0`) en `asistente_correos_reglas`: una fila por archivo de `admin/app/modules/asistenteCorreos/installer/files/reglas/` (`00_nomenclatura`, `01_rol`, `02_campos`, `03_decisiones`, `acciones`, `decision`, `lugares`; `.txt` = `text`, `.json` = `json`). Usa `INSERT ... SELECT ... WHERE NOT EXISTS`: reinstalar no duplica ni pisa reglas editadas.

**`mapTables()`.** Excluye del mapa de tablas que consume la IA (MCP) `adjuntos`, `bd_esquema`, `bd_planes`, `casillas`, `credenciales` y `mensajes` (secretos, estructura ajena y correos de terceros).

```mermaid
erDiagram
    asistente_correos_automatizaciones ||--o{ asistente_correos_destinatarios : "idAutomatizacion"
    asistente_correos_automatizaciones ||--o{ asistente_correos_credenciales : "idAutomatizacion"
    asistente_correos_automatizaciones ||--o{ asistente_correos_reglas : "idAutomatizacion (0 = global)"
    asistente_correos_automatizaciones ||--o{ asistente_correos_plantillas : "idAutomatizacion"
    asistente_correos_automatizaciones ||--o{ asistente_correos_versiones : "idAutomatizacion"
    asistente_correos_automatizaciones ||--o{ asistente_correos_equivalencias : "idAutomatizacion"
    asistente_correos_automatizaciones ||--o{ asistente_correos_casillas : "idAutomatizacion"
    asistente_correos_automatizaciones ||--o| asistente_correos_bd_esquema : "idAutomatizacion (PK)"
    asistente_correos_automatizaciones ||--o{ asistente_correos_bd_planes : "idAutomatizacion"
    asistente_correos_automatizaciones ||--o{ asistente_correos_corridas : "idAutomatizacion"
    asistente_correos_automatizaciones ||--o{ asistente_correos_costos_ia : "idAutomatizacion"
    asistente_correos_automatizaciones ||--o{ asistente_correos_log_mcp : "idAutomatizacion"
    asistente_correos_automatizaciones ||--o{ asistente_correos_acciones : "idAutomatizacion"

    asistente_correos_casillas ||--o{ asistente_correos_checkpoints : "mailbox_id"
    asistente_correos_casillas ||--o{ asistente_correos_mensajes : "mailbox_id"
    asistente_correos_mensajes ||--o{ asistente_correos_adjuntos : "message_id"
    asistente_correos_mensajes ||--o{ asistente_correos_cargas : "message_id"
    asistente_correos_mensajes ||--o{ asistente_correos_dudas : "message_id"
    asistente_correos_mensajes ||--o{ asistente_correos_costos_ia : "message_id"

    asistente_correos_dudas ||--o{ asistente_correos_dudas_cargas : "question_id"
    asistente_correos_cargas ||--o{ asistente_correos_dudas_cargas : "case_id"
    asistente_correos_dudas ||--o{ asistente_correos_enviados : "question_id"
    asistente_correos_dudas ||--o{ asistente_correos_equivalencias : "question_id"
    asistente_correos_destinatarios ||--o{ asistente_correos_enviados : "recipient_id"
    asistente_correos_cargas ||--o{ asistente_correos_avisos : "case_id"
    asistente_correos_avisos }o--o| asistente_correos_enviados : "outbox_id"
    usuarios_listado ||--o{ asistente_correos_destinatarios : "user_id (opcional)"

    asistente_correos_automatizaciones {
        int idAutomatizacion PK
        string name UK
        tinyint active
        tinyint dry_run
        decimal ai_max_usd_day
        smallint retention_days
    }
    asistente_correos_credenciales {
        int credential_id PK
        int idAutomatizacion
        string kind
        text payload_enc "cifrado"
    }
    asistente_correos_casillas {
        int mailbox_id PK
        int idAutomatizacion
        string source_type
        string provider
        text secret_enc "cifrado"
    }
    asistente_correos_mensajes {
        int message_id PK
        int idAutomatizacion
        int mailbox_id
        string rfc_message_id
        string status
    }
    asistente_correos_cargas {
        int case_id PK
        int message_id
        string item_key
        string state
        string cross_state
    }
    asistente_correos_dudas {
        int question_id PK
        int idAutomatizacion
        string token
        string status
    }
    asistente_correos_avisos {
        int alert_id PK
        int case_id
        char sig UK
        string status
    }
    asistente_correos_enviados {
        int outbox_id PK
        int question_id
        int recipient_id
        string status
    }
```

### Claves de Config_Opciones de los módulos de IA

Las opciones viven en el JSON `core_sistemas.Config_Opciones` (declaradas en `SystemConfigService::KEYS`, `admin/app/helpers/SystemConfigService.php`), no en columnas. Valor por defecto entre paréntesis.

| Grupo | Claves |
|---|---|
| `AsistenteIA_*` (copiloto) | `Uso` (1), `Provider` (`chat_completions`; admite `anthropic` y `generic_json`), `Endpoint` (solo `http`/`https`), `Model`, `ApiKey` (**cifrada** en el JSON; vacía al guardar = conserva la anterior; `ApiKeyBorrar` = 2 la elimina; al leer solo se expone `ApiKeyMask`), `ResponsePath`, `Timeout` (20; rango 1-120), `MaxTokens` (700; 1-8192), `Temperature` (`0.3`; 0-2), `RateMax` (30; 1-600), `Modo` (1; 1 a 3), `ModeloLocal` (`llm-qwen2.5-0.5b`). |
| `AsistenteIA_Modo` y `ModeloLocal` | Van juntos en el POST. Con `Modo` 2 o 3 la `Clave` debe existir en `asistente_ia_modelos`, activa y con `Tarea = generacion`; con `Modo` 2 además instalada (`EstadoDescarga = 3`); con `Modo` 3 se acepta un modelo no descargado (en ejecución degrada a remoto). |
| `AsistenteCorreos_*` | `TopeIAGlobalUsd` (0), `AdjuntosMaxMB` (2048), `FallosJobAlerta` (3). Las lee el motor desde la BD (no pasan por `securityPolicy.json`). |
| `Seguridad_*` | `SesionInactividadSeg` (86400), `SesionDuracionSeg` (86400), `BloqueoIntentos` (5), `BloqueoBaseSeg` (7200), `BloqueoMaxSeg` (7200), `PasswordLargoMin` (3), `RetencionAuditoriaDias` (0), `RetencionCorreosDias` (0), `RetencionRateLimitDias` (0). Rangos en `SecurityPolicyService::DEFAULTS`; las retenciones las aplica `asistenteCorreosMaintenanceCron`. |

Los valores por defecto son los de `KEYS`; la política efectiva puede imponer pisos (`PISO_*` en el cron de mantenimiento).

### Notas comunes de las tablas de IA

- **Sin claves foráneas.** Ninguna tabla declara `FOREIGN KEY`; la integridad es lógica y la mantiene el controlador o el agente.
- **Borrado en cascada en el controlador.** Al borrar una conversación, `asistenteIAListado` y `asistenteIATraductorListado` borran también sus turnos (caso 07, cascada). Las credenciales se borran sin cascada (`asistenteCorreosCredenciales`). `asistenteCorreosAutomatizaciones` no tiene operación de borrado: se desactiva con `active`.
- **Juego de caracteres.** Texto libre en `utf8mb4_unicode_ci` (distinto del `latin1` por defecto de `Base_createTable`, ver `docs/architecture/data/ddl-installer.md`); códigos y claves cortas en `latin1`. En asistenteIA los iconos de las skills son clases Bootstrap Icons (no emojis) porque la conexión usa `SET NAMES utf8` (3 bytes).
- **`idAutomatizacion = 0` es global.** En `asistente_correos_reglas` es la base que heredan todas las automatizaciones (cada una puede tener su propia versión); las plantillas siguen el mismo orden de resolución (la de la automatización, si no la global, si no el archivo base).
- **Secretos cifrados.** `asistente_correos_credenciales.payload_enc` y `asistente_correos_casillas.secret_enc` guardan el secreto cifrado; `AsistenteIA_ApiKey` va cifrada dentro de `Config_Opciones`. De `AsistenteIA_ApiKey` la lectura solo expone una máscara (`AsistenteIA_ApiKeyMask`).
- **Idempotencia.** Tablas, índices y semillas se re-ejecutan con "Actualizar Modulo" (ADR-0013): `CREATE TABLE IF NOT EXISTS`, `ADD INDEX IF NOT EXISTS` y semillas con `WHERE NOT EXISTS`. Las columnas de `listTables()` solo se crean con la tabla; el installer de asistenteIA **no** trae `ALTER ... ADD COLUMN` para bases ya creadas con una versión anterior del DDL (las columnas de v2 de `conversaciones`/`turnos` solo existen si la tabla se creó con el DDL actual).
- **Valores de columnas de estado del agente** (verificados contra `asistenteCorreosInstaller.php`, `controller/asistenteCorreosCredenciales.php` y `functions/agente/`; columnas `varchar` sin `ENUM`, así que el código puede escribir otros valores no listados):
  - `asistente_correos_credenciales.kind`: `smtp`, `mcp`, `conexion`, `external_db`, `anthropic`, `google_oauth`, `microsoft_oauth`.
  - `asistente_correos_casillas`: `auth_type` por defecto `oauth_google` (también `oauth_microsoft`); `source_type` por defecto `gmail_api`; `security` por defecto `ssl`.
  - `asistente_correos_mensajes.status` (por defecto `nuevo`): `nuevo`, `pendiente`, `listo`, `procesado`, `descartado`, `error`.
  - `asistente_correos_cargas.state` (por defecto `pendiente`): `pendiente`, `decidido`, `cruzado`, `no_verificable`, entre otros del evaluador de casos.
  - `asistente_correos_dudas`: `kind` `lugar`, `carga`, `faltante`, `dato`, `conflicto`; `level` `abierta` (por defecto) o `confirmacion`; `status` `nueva` (por defecto), `enviada`, `respondida`.
  - `asistente_correos_avisos`: `kind` `distinto`, `falta_en_sistema`, `lugar_vacio`; `status` `pendiente` (por defecto), `enviado`, `descartado_revalidado`.
  - `asistente_correos_enviados`: `kind` `duda` (por defecto) o `respuesta`; `status` `enviado`, `simulado`, `error`.
  - `asistente_correos_equivalencias`: `kind` `lugar` (por defecto); `scope` `tenant` (por defecto).
  - `asistente_correos_bd_planes.status`: `pendiente` (por defecto), `aprobado`.
  - Sin enumeración cerrada en código (no verificado): `kind` de `avisos`/`enviados` distintos de los anteriores y los demás valores de `state` de `cargas`.

---

## Convenciones y reglas

- **IDs cifrados en URLs:** los identificadores que viajan por la URL se cifran con AES-256-CBC; no se exponen IDs numéricos. Ver `docs/architecture/data/ids.md`.
- **Escrituras transaccionales:** toda escritura de controlador admin es transaccional (ADR-0001).
- **Read-modify-write:** se bloquea la fila con `lockRowsForUpdate` antes de leer y escribir (ADR-0002).
- **Índices:** cada índice debe estar justificado por una consulta real (`idx_<tabla>_<cols>`, `uk_<tabla>_<cols>`).
- **Cambios de esquema posteriores a `install.sql`:** se registran, idempotentes, en `admin/app/modules/installer/files/migrations.sql` y los aplica "Actualizar Modulo" del módulo (p. ej. `tokens_listado_permisos.idLevelLimit`, nivel 1-4 del token por módulo, ADR-0031).
- **Columnas de cuenta y PII:** el servidor MCP oculta columnas de cuenta y aplica `PII_EXEMPT` / `HIDDEN_COLUMNS` (ADR-0015 y ADR-0016).
- **Tablas de informes predictivos:** viven en tablas `<modulo>_pred_*` precalculadas (ADR-0020).

---

## DDL y migraciones

- **Esquema base:** `admin/app/modules/installer/files/install.sql`.
- **Migración incluida:** `admin/app/modules/installer/files/migracion_observaciones_creador_editor.sql`.
- **Instaladores de módulo:** cada `admin/app/modules/<modulo>/installer/<modulo>Installer.php` crea tablas, índices, semillas, permisos y rutas. `InstallModule` es idempotente y re-ejecutable ("Actualizar Módulo", ADR-0013).
- **Reglas de DDL:** `docs/architecture/data/ddl-installer.md`, `docs/architecture/transactions/installer/tables-ddl.md` y `docs/architecture/transactions/installer/indexes.md`.
- **Consulta de lectura:** `docs/architecture/data/array-query.md` y `docs/architecture/data/querybuilder-behaviour.md`.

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
