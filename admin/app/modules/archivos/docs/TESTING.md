# Testing — módulo `archivos`

## 1. Estructura encontrada

```text
Archivo: admin/app/modules/archivos/testing/archivosTesting.php
Líneas: 1-1144
```

- **Clase:** `archivosTesting extends ControllerBase` (`:25`).
- **Alcance declarado:** pruebas **no destructivas**; excluye `InstallModule()`/`UninstallModule()` y
  la subida real con `move_uploaded_file` (`:18-24`).
- **Convención del runner:** todo método público terminado en `Test` se descubre; cada uno devuelve
  `[caso => 'OK'|'FALLO: motivo']`; si declara parámetros, el runner inyecta `$f3` (`:10-17`).
- **Descubrimiento:** `sistemaTesteos::discoverTests()` escanea
  `admin/app/modules/<carpeta>/testing/*Testing.php`
  (`admin/app/modules/root_plataforma/controller/sistemaTesteos.php:416-441`).
- **Ejecución:** `POST /Core/plataforma/testeos/executeTest` y `POST /Core/plataforma/testeos/executeAllTests`
  (`admin/app/utils/userAdmin.php:225-226`).

> Los métodos `*Test` **no se ejecutaron** durante la generación de esta documentación.

## 2. Suite y casos

### 2.1 `estructuraModuloTest()` — `:145-202`

| Caso | Verifica |
|---|---|
| `archivo_controlador`, `archivo_vista`, `archivo_testing`, `archivo_readme` | existencia de los 4 archivos obligatorios |
| `htaccess_raiz`, `htaccess_controller`, `htaccess_testing`, `htaccess_views` | `.htaccess` presente y con `deny from all` |
| `clase_controlador_cargada`, `clase_testing_cargada` | convención clase = nombre de archivo |
| `herencia_controlador` | `archivosListado` extiende `ControllerFiles` |
| `herencia_testing` | `archivosTesting` extiende `ControllerBase` |

### 2.2 `controladorListadoTest()` — `:214-270`

| Caso | Verifica |
|---|---|
| `metodo_listall` | existe `listAll()` |
| `listall_publico` | es público |
| `listall_recibe_f3` | exactamente 1 parámetro |
| `sin_acciones_de_datos` | no existen `Insert`, `Update`, `Delete`, `DelFiles` |
| `prepara_datos_pagina` | el código asigna `'PageTitle'` |
| `titulo_explorador` | el título es `Explorador Archivos` |
| `obtiene_datos_usuario` | usa `getUserData($f3)` |
| `obtiene_nivel_acceso` | usa `getArrLevel($f3` |
| `renderiza_pagina_completa` | usa `showVista(1,` |
| `resuelve_ruta_vista` | usa `returnRutaVista(` |
| `instancia_widget_fileexplorer` | instancia `UIWidgetsFileExplorer` |
| `concede_scope_acceso` | invoca `ScopeAccess::grant` |
| `deniega_sin_autorizacion` | invoca `error(403` |
| `constructor_sin_dependencia_bd` | el constructor no recibe conexión de BD |

Los casos que solo leen texto buscan cadenas en el archivo fuente (`file_get_contents`,
`:246`); no ejecutan la lógica.

### 2.3 `permisosSesionTest($f3)` — `:278-354`

| Caso | Verifica |
|---|---|
| `sesion_usuario_presente` | `SESSION.DataInfo` es arreglo no vacío |
| `get_user_data_arreglo`, `get_arr_level_arreglo` | los métodos heredados devuelven arreglo con la sesión real |
| `nivel_en_rango` | `LevelAccess` en 1..4 (o ausente) |
| `ruta_de_acceso_coincide` | `RouteAccess = gestionDocumentacion/fileManager/listado` |
| `permisos_de_ruta_presentes` | `SESSION.arrPermisos` existe |
| `ruta_registrada` | la ruta `.../listAll` está en los permisos del usuario |
| `ruta_metodo_get` | el permiso se registró como `GET` |
| `ruta_controlador_asignado` | apunta a `archivosListado->listAll` |
| `ruta_en_router` | `ROUTES['/gestionDocumentacion/fileManager/listado/listAll'][0]['GET'][0]` coincide |

Depende de una sesión real: es la única prueba que **requiere** estar autenticado con el módulo
instalado.

### 2.4 `vistaWidgetTest($f3)` — `:367-471`

Contrato de la vista (lectura de código): `vista_invoca_widget`, `vista_opcion_base`,
`vista_opcion_rootpath`, `vista_opcion_route`, `vista_opcion_tipo`, `vista_opcion_nivel`,
`vista_rootpath_desde_usuario`, `vista_nivel_desde_acceso`, `vista_route_no_vacia`,
`vista_route_valor_fileexplorer`, `vista_opcion_accessscope`, `vista_invocacion_widget_fileexplorer`.

Render real (incluye la vista en un buffer con datos sintéticos, `:476-496`) para niveles 1, 2, 3 y
vacío:

| Caso por nivel | Verifica |
|---|---|
| `nivel_N_estructura` | el HTML contiene `file-explorer`, `#listView` y `#gridView` |
| `nivel_N_botones` | `#fileInput`/`createNewFolder` presentes solo si nivel ≥ 2 o vacío |
| `nivel_N_acciones` | `<th>Acciones</th>` solo si nivel ≥ 3 o vacío |

Salida del widget:

| Caso | Verifica |
|---|---|
| `endpoint_listado_correcto` | la URL usada es `/core/fileExplorer/updateList/…` |
| `ruta_no_expuesta_en_claro` | no aparece `updateList/fileExplorer/` (ruta cifrada) |
| `ruta_cifrada_concreta` | hay un segmento cifrado de ≥ 20 caracteres |
| `endpoint_createFolder`, `endpoint_uploadFile`, `endpoint_deleteFolder`, `endpoint_deleteFile` | el endpoint aparece invocado con `method: "POST"` |

Los casos `endpoint_*` usan una expresión regular sobre el HTML generado (`:459-465`).

### 2.5 `seguridadRutasTest()` — `:506-563`

| Caso | Entrada | Esperado |
|---|---|---|
| `sin_retroceso_*` | `../../etc/passwd`, `%2e%2e%2f%2e%2e%2fetc`, `..././secret`, `carpeta con espacios/archivo` | sin `..` |
| `solo_permitidos_*` | las mismas | solo `[A-Za-z0-9/-_]` |
| `ruta_legitima_conservada` | `documentos/2026/reporte` | sin cambios |
| `nombre_carpeta_sin_slash` | `carpeta/hija` | sin `/` |
| `nombre_carpeta_sin_espacios` | `mi carpeta` | sin espacio |
| `nombre_carpeta_sin_puntos` | `../../` | sin `.` |

### 2.6 `validacionSubidaTest()` — `:574-675`

Configuración replicada del endpoint: `ValidarTipo` de 9 categorías, `ValidarPeso = 10`,
`Base64 = false` (`:592-601`). Fixtures en archivos temporales del sistema (`:103-117`).

| Caso | Verifica |
|---|---|
| `sin_reglas_aprueba` | sin reglas → `success = true` |
| `bloquea_extension_ejecutable` | `malicioso.php` |
| `bloquea_archivo_htaccess` | `.htaccess` |
| `bloquea_archivo_env` | `.env` |
| `bloquea_archivo_oculto` | `.secreto.txt` |
| `bloquea_configuracion_app` | `config.php` |
| `mensaje_*` | el mensaje contiene «seguridad» |
| `bloquea_mime_no_permitido` | PDF con contenido binario aleatorio (omitido si no hay `finfo`) |
| `bloquea_peso_excedido` | 11 MB |
| `bloquea_corte_subida` | `UPLOAD_ERR_INI_SIZE` |
| `acepta_txt_valido` | texto plano aceptado |
| `limpia_temporales` | no quedan fixtures en `/tmp` |

### 2.7 `exploradorCarpetasTest()` — `:689-783`

Crea una carpeta `tmp_pruebas_archivos_<uniqid>` bajo `fileExplorer` y la elimina siempre en
`finally` (`:766-777`).

| Caso | Verifica |
|---|---|
| `crear_sin_nombre_rechazado` | mensaje exacto `Nombre no definido` |
| `borrar_sin_nombre_rechazado` | mensaje exacto `Nombre de carpeta no definido` |
| `protege_raiz_puntos`, `protege_raiz_puntos_oscuros`, `protege_raiz_simbolos` | `..`, `...`, `!!!` bloqueados con `No se permite eliminar la carpeta raíz` |
| `crea_carpeta` | el directorio existe en disco |
| `rechaza_carpeta_duplicada` | `La carpeta ya existe` |
| `explorador_devuelve_arreglo` | `fileExplorer()` devuelve arreglo |
| `explorador_muestra_carpeta` | la carpeta creada aparece en el listado |
| `explorador_ruta_invalida` | ruta cifrada inválida no rompe el listado |
| `limpia_carpeta_prueba` | la carpeta temporal ya no existe |

### 2.8 `autorizacionScopeTest()` — `:798-908`

Usa un doble de F3 con `get`/`set` (`:805-810`), sin BD.

| Bloque | Casos |
|---|---|
| Normalización | `scope_valido_se_normaliza`, `scope_con_basura_se_normaliza`, `scope_vacio_rechazado`, `scope_array_rechazado` |
| Fail-closed | `sin_concesion_se_deniega` |
| Umbrales | `nivel2_puede_ver`, `nivel2_puede_crear`, `nivel2_no_puede_borrar`, `nivel3_puede_borrar` |
| Aislamiento | `ambito_ajeno_se_deniega`, `ambito_con_sufijo_se_deniega` |
| Nivel 0 | `nivel0_se_deniega` |
| Usuario | `concesion_otro_usuario_se_deniega` |
| Caducidad | `concesion_vencida_se_deniega` |
| Revocación | `concesion_revocada_se_deniega` |

### 2.9 `borradoSubrutaInesperadoTest()` — `:924-1054`

Regresión del borrado con nombre que se sanitiza a vacío sobre una subruta controlada. Prepara
`tmp_pruebas_archivos_<uniqid>/hoja` con un archivo marcador (`:942-957`).

| Caso | Verifica |
|---|---|
| `prepara_subruta` | la subruta de prueba existe |
| `rechaza_borrado_puntos`, `_punto`, `_puntos_oscuros`, `_simbolos`, `_mixto`, `_barra`, `_codificado`, `_no_latin` | 8 variantes rechazadas y subruta intacta |
| `mensaje_nombre_invalido` | mensaje exacto `Nombre de carpeta inválido` |
| `conserva_contenido_subruta`, `conserva_archivo_marcador` | nada se borró |
| `crear_rechaza_*` (8 variantes) | `createFolder` también rechaza el nombre vacío |
| `driver_bloquea_ruta_vacia` | `LocalStorageDriver::deleteDirectory('')` → `No se permite eliminar la carpeta raíz` |
| `conserva_carpeta_base_upload` | la raíz de subidas sigue existiendo |
| `limpia_subruta_prueba` | limpieza en `finally` |

### 2.10 `autorizacionListadoTest()` — `:1068-1142`

| Caso | Verifica |
|---|---|
| `listall_deniega_sin_nivel` | con `SESSION.arrLevel = []` → `listAll` llama `error(403, …)` |
| `listall_pasa_gate_con_nivel` | con `LevelAccess = 4` no hay 403; tolera el fallo de render de plantillas fuera del arnés (`:1129-1136`) |

## 3. Datos y efectos secundarios de la suite

| Recurso | Uso | Limpieza |
|---|---|---|
| `upload/fileExplorer/tmp_pruebas_archivos_*` | carpetas de prueba | `finally` en cada método |
| Archivos en el directorio temporal del sistema | fixtures de subida | `limpiarTemporales()` |
| `SESSION` / `ROUTES` | solo lectura | — |
| BD | solo la lectura indirecta de `permisosSesionTest` | — |

## 4. Cobertura observable

| Área del código | Cubierta | Notas |
|---|---|---|
| Estructura y herencias del módulo | Sí | `estructuraModuloTest` |
| `archivosListado::listAll` | Sí (gate 403) | `autorizacionListadoTest` |
| Contrato de la vista y del widget | Sí | `vistaWidgetTest` |
| `ScopeAccess` (grant/check/revoke) | Sí | `autorizacionScopeTest` |
| `FilePathGuard` | Sí | `seguridadRutasTest` |
| `FileUploader::validateFiles` | Sí | `validacionSubidaTest` |
| `FileExplorer` (carpetas y listado) | Sí | `exploradorCarpetasTest`, `borradoSubrutaInesperadoTest` |
| Endpoints `sistemaFuncionalidad->FileExplorer_*` | Parcial: solo se verifica que existen y usan POST | no se ejecutan |
| `InstallModule`/`UninstallModule` | No (excluido por diseño) | `:18-24` |
| `FileUploader::uploadFile` real | No (requiere POST autenticado) | `:19-21` |
| Bug del `AccessScope` literal en borrado | **No** | ver [Observaciones](OBSERVACIONES.md) §O-03 |

## 5. Cómo se ejecutaría (referencia, no ejecutado)

1. Entrar al backoffice con un usuario que tenga el permiso «Gestor de Archivos».
2. `GET /Core/plataforma/testeos/resumen` y localizar el módulo `archivos`.
3. `POST /Core/plataforma/testeos/executeAllTests` con el módulo seleccionado.

No se ejecutó ninguno de estos pasos: la documentación es de solo lectura.
