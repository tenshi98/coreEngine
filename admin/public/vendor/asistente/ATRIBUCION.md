# Atribucion y licencias de `vendor/asistente`

Archivos de terceros vendorizados sin editar (editarlos rompe el hash). Fecha de vendorizado: 2026-11-20 (proyecto `projects/asistente_ia_v2/`, TASK-002, ADR-0029).
Fuente de cada archivo: tarball del registro npm, con su `integrity` (sha512) comprobado contra `registry.npmjs.org` antes de copiar; cada archivo copiado es byte a byte identico (`cmp`) al del tarball.

## Paquetes y licencias

| Paquete | Version exacta | Publicada (npm) | Licencia | integrity del tarball (sha512, base64) |
|---|---|---|---|---|
| `@huggingface/transformers` | 3.8.1 (ultima 3.x; la hoja fija 3.x) | 2025-12-02 | Apache-2.0 | `tsTk4zVjImqdqjS8/AOZg2yNLd1z9S5v+7oUPpXaasDRwEDhB+xnglK1k5cad26lL5/ZIaeREgWWy0bs9y9pPA==` |
| `onnxruntime-web` | 1.22.0-dev.20250409-89f8206ba4 (la que declara transformers 3.8.1) | 2025-04-09 | MIT | `0uS76OPgH0hWCPrFKlL8kYVV7ckM7t/36HfbgoFw6Nd0CZVVbQC4PkrR8mBX8LtNUFZO25IQBqV2Hx2ho3FlbQ==` |
| `tesseract.js` | 7.0.0 | 2025-12-15 | Apache-2.0 | `exPBkd+z+wM1BuMkx/Bjv43OeLBxhL5kKWsz/9JY+DXcXdiBjiAch0V49QR3oAJqCaL5qURE0vx9Eo+G5YE7mA==` |
| `tesseract.js-core` | 7.0.0 | 2025-12-15 | Apache-2.0 | `WnNH518NzmbSq9zgTPeoF8c+xmilS8rFIl1YKbk/ptuuc7p6cLNELNuPAzcmsYw450ca6bLa8j3t0VAtq435Vw==` |

Nota de version: existe transformers.js 4.x (ultima 4.3.2); se fija 3.8.1 porque la spec y las hojas piden 3.x y el cambio de mayor exige re-validar `env`/`remotePathTemplate` (TASK-003.2).
Los datos de idioma de tesseract NO se vendorizan: son modelos del catalogo B6.

## Archivos y sha256

`lib/transformers/` (origen: `@huggingface/transformers` 3.8.1, `dist/`, salvo indicacion):

| Archivo | Bytes | sha256 | Origen |
|---|---|---|---|
| `transformers.min.js` | 888173 | `aa5002b70e789798da263f5f99c62bd3e8fcd0c119258a493c40c180648365fa` | transformers 3.8.1 |
| `ort-wasm-simd-threaded.jsep.wasm` | 21596019 | `c46655e8a94afc45338d4cb2b840475f88e5012d524509916e505079c00bfa39` | transformers 3.8.1 (identico al de onnxruntime-web) |
| `ort-wasm-simd-threaded.jsep.mjs` | 44484 | `08fb86ec433c78bfb032c5d84a68b8e8e5a8d81268fa39e24314179a5767a5b9` | transformers 3.8.1 (identico al de onnxruntime-web) |
| `ort-wasm-simd-threaded.wasm` | 11133407 | `f061472c6e77d6d50d079aacdc0ff9b63fee287ddd2cbf46cf62438d3891de2b` | onnxruntime-web 1.22.0-dev.20250409-89f8206ba4 (`dist/`; transformers 3.8.1 no lo incluye) |
| `ort-wasm-simd-threaded.mjs` | 20856 | `43c25054b6b9ac000f786c65545ff83a45f871e0e310e8c2f4d48a363bb66db4` | onnxruntime-web 1.22.0-dev.20250409-89f8206ba4 (`dist/`) |

`lib/tesseract/` (origen: `tesseract.js` 7.0.0 `dist/` y `tesseract.js-core` 7.0.0):

| Archivo | Bytes | sha256 | Origen |
|---|---|---|---|
| `tesseract.min.js` | 62961 | `000c27d9cd0def655f77b36c72a389c0ab13793aa31cb4d7aab56d09c0afbc7e` | tesseract.js 7.0.0 |
| `worker.min.js` | 111307 | `576b7df7e3393e137e51849357c9adb53fe7ac1bb69bfa06cf3d61520f182c6d` | tesseract.js 7.0.0 |
| `tesseract-core-lstm.wasm.js` | 3896484 | `eef5f8b2f8e20e150680b20adaec4a60babafee3adbe8a94583c81fee46e8680` | tesseract.js-core 7.0.0 |
| `tesseract-core-simd-lstm.wasm.js` | 3899472 | `c58b46a4c796c0b8afccf77591d5b875b6896b45d402bbce8caa6f5362447b38` | tesseract.js-core 7.0.0 |
| `tesseract-core-relaxedsimd-lstm.wasm.js` | 3905767 | `861a536cf9ef8e63cb644d57bab39c388f37f7d6b6f60024b741c5f6b39a59b3` | tesseract.js-core 7.0.0 |
| `tesseract-core.wasm.js` | 4687944 | `0bc6ce3e5fbbd0cd89706cf2fd70960e3372f4f01ee24265b26990808aaeb286` | tesseract.js-core 7.0.0 |
| `tesseract-core-simd.wasm.js` | 4690932 | `6b61ef4e911b5cf57e656bbfe983d6e2b3711a02dd164154ddda064566e8e09d` | tesseract.js-core 7.0.0 |
| `tesseract-core-relaxedsimd.wasm.js` | 4697227 | `843074aa5bad1cc6421b74a86201768ced9f244795e4d81435435a61a40ce535` | tesseract.js-core 7.0.0 |

El navegador carga solo las variantes `*.wasm.js` (wasm embebido) segun deteccion `simd`/`relaxedSimd` y `lstmOnly`; se vendorizan las seis para no depender de red ante cualquier combinacion. No se copian los `.wasm` sueltos ni los `.map`.
`lib/.htaccess` (propio, no de terceros): tipos MIME `application/wasm` para `.wasm` y `text/javascript` para `.mjs`/`.js` (TASK-002.8).

Comprobacion: `cd admin/public/vendor/asistente/lib && sha256sum -c` con la columna sha256 de las tablas anteriores.

## Cadenas por defecto (codigo muerto)

Los bundles oficiales contienen URLs de CDN y de huggingface.co por defecto. **No se editan** (romperia el hash) y son **codigo muerto**: `env` (transformers.js) y `workerPath`/`corePath`/`langPath` (tesseract.js) las sobreescriben con rutas locales antes de cualquier carga (TASK-003.1, TASK-036). Su ausencia de uso se verifica por comportamiento (TASK-007.2) y no por `grep` sobre `lib/`; el `grep` de `jsdelivr|huggingface\.co` con 0 lineas se exige solo sobre `admin/public/vendor/asistente/js` y las vistas del modulo.

Inventario hallado el 2026-11-20 (`grep -rnoE` sobre `lib/`):

| Archivo | Cadena |
|---|---|
| `lib/transformers/transformers.min.js` | `https://cdn.jsdelivr.net/npm/@huggingface/transformers@${s.env.version}/dist/` (ruta por defecto de `wasmPaths`) |
| `lib/transformers/transformers.min.js` | `https://huggingface.co/` (`env.remoteHost` por defecto) |
| `lib/transformers/transformers.min.js` | `https://huggingface.co/docs/transformers.js/guides/node-audio-processing` (mensaje de error, solo texto) |
| `lib/transformers/transformers.min.js` | `https://huggingface.co/docs/transformers/main/en/chat_templating` (mensaje de error, solo texto) |
| `lib/transformers/transformers.min.js` | `huggingface.co` (comprobacion de host en la carga remota) |
| `lib/tesseract/tesseract.min.js` | `https://cdn.jsdelivr.net/npm/tesseract.js@v` (`workerPath` por defecto) |
| `lib/tesseract/worker.min.js` | `https://cdn.jsdelivr.net/npm/tesseract.js-core@v` (`corePath` por defecto) |
| `lib/tesseract/worker.min.js` | `https://cdn.jsdelivr.net/npm/@tesseract.js-data/` (`langPath` por defecto) |

Sin coincidencias de `jsdelivr|huggingface.co` en los `ort-wasm-simd-threaded*.mjs` ni en los `tesseract-core*.wasm.js`.

## Codigo del modulo basado en terceros

El modulo `asistenteIA` (vistas y logica de traduccion) se basa en **Elffuss Translator** (`index.html` y `diarize.mjs`) de KikoCis, <https://github.com/KikoCis/elffuss-translator>, licencia **Apache-2.0**. El texto de la licencia esta en `admin/app/modules/asistenteIA/LICENSE-APACHE-2.0.txt`; las modificaciones se declaran en `admin/app/modules/asistenteIA/README.md`.

## Textos de licencia de los paquetes

- transformers.js: Apache-2.0 (<https://github.com/huggingface/transformers.js/blob/main/LICENSE>).
- tesseract.js y tesseract.js-core: Apache-2.0 (`tesseract.min.js`/`worker.min.js` incluyen ademas codigo MIT de `regenerator-runtime`, `buffer`, `zlib.js`, y BSD-3-Clause de `ieee754`, segun sus cabeceras `/*! ... */`).
- onnxruntime-web: MIT (<https://github.com/microsoft/onnxruntime/blob/main/LICENSE>).
